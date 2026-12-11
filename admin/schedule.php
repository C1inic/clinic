<?php
session_start();

$searchRoots = [
    __DIR__ . "/../../connection.php",
    __DIR__ . "/../connection.php",
    __DIR__ . "/connection.php",
];
$loadedConn = null;
foreach ($searchRoots as $candidate) {
    if (is_file($candidate)) {
        include_once($candidate);
        $loadedConn = $candidate;
        break;
    }
}
if (!$loadedConn || !isset($database) || !($database instanceof mysqli)) {
    die("Database connection file not found.");
}

if (!isset($_SESSION["user"]) || $_SESSION["user"] == "" || $_SESSION['usertype'] != 'a') {
    $loginTarget = is_file(__DIR__ . "/../../login.php") ? "../../login.php" : "../login.php";
    header("location: " . $loginTarget);
    exit();
}

date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

$searchKeyword = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["search"])) {
    $searchKeyword = trim($_POST["search"]);
}

$allCountRes = $database->query("SELECT COUNT(*) AS total FROM schedule");
$totalSessions = ($allCountRes && ($r = $allCountRes->fetch_assoc())) ? (int)$r["total"] : 0;

if ($searchKeyword !== "") {
    $like = "%" . $searchKeyword . "%";
    $stmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, schedule.docid, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         WHERE schedule.title LIKE ? OR doctor.docname LIKE ? OR schedule.scheduledate LIKE ?
         ORDER BY schedule.scheduledate DESC, schedule.scheduletime ASC"
    );
    $stmt->bind_param("sss", $like, $like, $like);
} else {
    $stmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, schedule.docid, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         ORDER BY schedule.scheduledate DESC, schedule.scheduletime ASC"
    );
}
$stmt->execute();
$result = $stmt->get_result();

$doctorsList = [];
$docListRes = $database->query("SELECT docid, docname FROM doctor ORDER BY docname ASC");
if ($docListRes) {
    while ($dRow = $docListRes->fetch_assoc()) {
        $doctorsList[] = $dRow;
    }
}

$action = $_GET["action"] ?? "";
$targetId = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$editSession = null;
$viewSession = null;
$viewSessionPatients = [];
$dropSession = null;

if ($action === "edit" && $targetId > 0) {
    $eStmt = $database->prepare("SELECT scheduleid, docid, title, scheduledate, scheduletime, nop FROM schedule WHERE scheduleid = ? LIMIT 1");
    $eStmt->bind_param("i", $targetId);
    $eStmt->execute();
    $editSession = $eStmt->get_result()->fetch_assoc();
    $eStmt->close();
} elseif ($action === "view" && $targetId > 0) {
    $vStmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         WHERE schedule.scheduleid = ? LIMIT 1"
    );
    $vStmt->bind_param("i", $targetId);
    $vStmt->execute();
    $viewSession = $vStmt->get_result()->fetch_assoc();
    $vStmt->close();

    if ($viewSession) {
        $pStmt = $database->prepare(
            "SELECT appointment.apponum, patient.pid, patient.pname, patient.ptel
             FROM appointment
             INNER JOIN patient ON patient.pid = appointment.pid
             WHERE appointment.scheduleid = ?
             ORDER BY appointment.apponum ASC"
        );
        $pStmt->bind_param("i", $targetId);
        $pStmt->execute();
        $pRes = $pStmt->get_result();
        while ($pRow = $pRes->fetch_assoc()) {
            $viewSessionPatients[] = $pRow;
        }
        $pStmt->close();
    }
} elseif ($action === "drop" && $targetId > 0) {
    $dStmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         WHERE schedule.scheduleid = ? LIMIT 1"
    );
    $dStmt->bind_param("i", $targetId);
    $dStmt->execute();
    $dropSession = $dStmt->get_result()->fetch_assoc();
    $dStmt->close();
}

$statusNotice = "";
if ($action === "session-added" && isset($_GET["title"])) {
    $statusNotice = 'Session "' . trim($_GET["title"]) . '" has been scheduled.';
} elseif ($action === "session-updated" && isset($_GET["title"])) {
    $statusNotice = 'Session "' . trim($_GET["title"]) . '" has been updated.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule | Mother FaCare</title>
    <style>
        :root {
            --bg-page: #f3f7f6; --bg-card: #ffffff; --bg-muted: #f8fafc;
            --text-main: #0b192c; --text-body: #425466; --text-subtle: #64748b;
            --teal: #0d9488; --teal-dark: #0f766e; --teal-soft: rgba(13, 148, 136, 0.11);
            --danger-soft: rgba(220, 38, 38, 0.10); --danger-text: #b91c1c;
            --border-line: rgba(11, 25, 44, 0.09); --shadow-soft: 0 16px 36px -22px rgba(11, 25, 44, 0.16);
            --ease-smooth: cubic-bezier(0.22, 1, 0.36, 1);
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: var(--bg-page); color: var(--text-main); font-family: "Plus Jakarta Sans", "Inter", system-ui, sans-serif; }
        body { opacity: 0; transform: translateY(8px); transition: opacity 0.32s var(--ease-smooth), transform 0.32s var(--ease-smooth); }
        body.is-ready { opacity: 1; transform: translateY(0); }
        body.is-leaving { opacity: 0; transform: translateY(-6px); transition: opacity 0.2s var(--ease-smooth), transform 0.2s var(--ease-smooth); }
        .admin-shell { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 268px; flex-shrink: 0; background: var(--bg-card); border-right: 1px solid var(--border-line); padding: 24px 16px; display: flex; flex-direction: column; gap: 18px; position: sticky; top: 0; height: 100vh; }
        .brand-row { display: flex; align-items: center; gap: 12px; padding: 0 8px; text-decoration: none; }
        .brand-badge { width: 38px; height: 38px; border-radius: 12px; background: linear-gradient(135deg, #0d9488, #0284c7); color: #fff; display: grid; place-items: center; }
        .brand-title { font-size: 15.5px; font-weight: 800; color: var(--text-main); }
        .brand-sub { font-size: 11.5px; color: var(--text-subtle); font-weight: 600; }
        .admin-profile-card { background: linear-gradient(135deg, #f8fafc, #f0fdfa); border: 1px solid var(--border-line); border-radius: 18px; padding: 18px 16px; text-align: center; }
        .admin-monogram { width: 54px; height: 54px; border-radius: 50%; margin: 0 auto 10px; background: linear-gradient(135deg, #0d9488, #0284c7); color: #fff; font-weight: 800; font-size: 18px; display: grid; place-items: center; }
        .admin-name { margin: 0; font-size: 16px; font-weight: 800; }
        .admin-role { margin: 2px 0 12px; font-size: 12px; color: var(--text-subtle); font-weight: 600; }
        .btn-logout { display: inline-flex; justify-content: center; width: 100%; padding: 9px 14px; border-radius: 12px; border: 1px solid var(--border-line); background: #fff; color: var(--text-body); font-size: 13px; font-weight: 700; text-decoration: none; transition: all 0.2s var(--ease-smooth); }
        .btn-logout:hover { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
        .side-nav { display: flex; flex-direction: column; gap: 5px; }
        .side-nav a { padding: 11px 14px; border-radius: 12px; text-decoration: none; font-size: 13.5px; font-weight: 600; color: var(--text-body); transition: background-color 0.22s var(--ease-smooth), color 0.22s var(--ease-smooth), transform 0.22s var(--ease-smooth); }
        .side-nav a:hover { background: #f1f5f9; color: var(--text-main); transform: translateX(3px); }
        .side-nav a.active { background: var(--teal-soft); color: var(--teal-dark); font-weight: 700; }
        .admin-main { flex: 1; padding: 26px 34px 48px; max-width: 1440px; margin: 0 auto; min-width: 0; }
        .top-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
        .search-form { display: flex; gap: 10px; flex: 1; max-width: 580px; background: #fff; border: 1px solid var(--border-line); border-radius: 14px; padding: 6px 6px 6px 14px; }
        .search-input { flex: 1; border: none; background: transparent; font-size: 13.5px; outline: none; min-width: 0; }
        .btn-teal { background: linear-gradient(135deg, #0d9488, #0f766e); color: #fff; border: none; border-radius: 10px; padding: 10px 18px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: transform 0.2s var(--ease-smooth), filter 0.2s var(--ease-smooth); }
        .btn-teal:hover { transform: translateY(-1px); filter: brightness(1.05); }
        .btn-soft { background: var(--teal-soft); color: var(--teal-dark); border: none; border-radius: 9px; padding: 7px 12px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
        .btn-soft:hover { background: rgba(13, 148, 136, 0.18); }
        .btn-danger { background: var(--danger-soft); color: var(--danger-text); border: none; border-radius: 9px; padding: 7px 12px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
        .btn-danger:hover { background: rgba(220, 38, 38, 0.16); }
        .action-group { display: flex; gap: 8px; flex-wrap: wrap; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .panel-card { background: #fff; border: 1px solid var(--border-line); border-radius: 22px; padding: 22px; box-shadow: var(--shadow-soft); }
        .notice-banner { background: #f0fdfa; border: 1px solid rgba(13, 148, 136, 0.28); color: var(--teal-dark); border-radius: 12px; padding: 11px 14px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
        .error-banner { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 12px; padding: 11px 14px; font-size: 13px; font-weight: 700; margin-bottom: 14px; }
        table.data-tbl { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        table.data-tbl th { background: var(--bg-muted); color: var(--text-subtle); font-size: 11px; font-weight: 800; text-transform: uppercase; padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border-line); }
        table.data-tbl td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; }
        table.data-tbl tr:last-child td { border-bottom: none; }

        .overlay { position: fixed; inset: 0; background: rgba(11, 25, 44, 0.45); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; padding: 20px; z-index: 50; }
        .modal-card { position: relative; width: 100%; max-width: 520px; background: #fff; border-radius: 22px; padding: 26px; box-shadow: var(--shadow-soft); max-height: 90vh; overflow-y: auto; }
        .modal-card.wide { max-width: 680px; }
        .close-btn { position: absolute; right: 18px; top: 14px; font-size: 22px; text-decoration: none; color: var(--text-subtle); font-weight: 700; }
        .form-field { margin-bottom: 14px; }
        .form-field label { display: block; font-size: 12.5px; font-weight: 700; margin-bottom: 6px; color: var(--text-main); }
        .form-field input, .form-field select { width: 100%; padding: 10px 12px; border-radius: 10px; border: 1px solid var(--border-line); font-size: 13.5px; background: #fff; color: var(--text-main); }
        .meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
        .meta-box { background: var(--bg-muted); border: 1px solid var(--border-line); border-radius: 12px; padding: 10px 14px; }
        .meta-label { font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--text-subtle); }
        .meta-val { margin-top: 2px; font-size: 14px; font-weight: 700; color: var(--text-main); }

        @media (max-width: 860px) { .admin-shell { flex-direction: column; } .admin-sidebar { width: 100%; height: auto; position: static; } .side-nav { flex-direction: row; flex-wrap: wrap; } .admin-main { padding: 20px 16px 36px; } }
        @media (max-width: 540px) { .meta-grid { grid-template-columns: 1fr; } }
    
        /* Updated clinic logo */
        .brand-badge,
        .brand-row .brand-badge {
            background: transparent !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            object-fit: contain;
        }
        .brand-mark {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .brand-badge img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
</style>
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="index.php" class="brand-row">
                <div class="brand-badge"><img src="../img/site-logo.webp" alt="Mother FaCare logo" class="brand-mark"></div>
                <div><div class="brand-title">Mother FaCare</div><div class="brand-sub">Admin Console</div></div>
            </a>
            <div class="admin-profile-card">
                <div class="admin-monogram" aria-hidden="true">AD</div>
                <p class="admin-name">Admin</p>
                <p class="admin-role">Administrator</p>
                <?php
                $logoutUrl = "../../logout.php";
                if (is_file(__DIR__ . "/../logout.php")) {
                    $logoutUrl = "../logout.php";
                } elseif (is_file(__DIR__ . "/logout.php")) {
                    $logoutUrl = "logout.php";
                }
                ?>
                <a href="<?php echo htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-logout">Log out</a>
            </div>
            <nav class="side-nav">
                <a href="index.php">Dashboard</a>
                <a href="doctors.php">Doctors</a>
                <a href="schedule.php" class="active">Schedule</a>
                <a href="appointment.php">Appointment</a>
                <a href="patient.php">Patients</a>
            </nav>
        </aside>
        <main class="admin-main">
            <div class="top-bar">
                <form action="" method="post" class="search-form">
                    <input type="search" name="search" class="search-input" placeholder="Search Session Title, Doctor, or Date" value="<?php echo htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="btn-teal">Search</button>
                </form>
                <div style="text-align:right;">
                    <div style="font-size:12px;color:var(--text-subtle);font-weight:600;">Today's Date</div>
                    <div style="font-size:15px;font-weight:800;"><?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-header">
                    <h2 style="margin:0;font-size:18px;font-weight:800;">Scheduled Sessions (<?php echo $totalSessions; ?>)</h2>
                    <div class="action-group">
                        <?php if ($searchKeyword !== ""): ?>
                            <a href="schedule.php" class="btn-soft">Reset</a>
                        <?php endif; ?>
                        <a href="?action=add" class="btn-teal">+ Add Session</a>
                    </div>
                </div>

                <?php if ($statusNotice !== ""): ?>
                    <div class="notice-banner"><?php echo htmlspecialchars($statusNotice, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <div style="overflow-x:auto;">
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Session Title</th>
                                <th>Doctor</th>
                                <th>Scheduled Date</th>
                                <th>Start Time</th>
                                <th>Max Bookings</th>
                                <th>Events</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result->num_rows == 0) {
                                echo '<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-subtle);">No sessions found.</td></tr>';
                            } else {
                                while ($row = $result->fetch_assoc()) {
                                    $sid = (int)$row["scheduleid"];
                                    echo '<tr>
                                        <td style="font-weight:700;">' . htmlspecialchars($row["title"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["docname"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["scheduledate"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars(substr($row["scheduletime"], 0, 5), ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars((string)$row["nop"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>
                                            <div class="action-group">
                                                <a href="?action=edit&id=' . $sid . '" class="btn-soft">Edit</a>
                                                <a href="?action=view&id=' . $sid . '" class="btn-soft">View</a>
                                                <a href="?action=drop&id=' . $sid . '" class="btn-danger">Remove</a>
                                            </div>
                                        </td>
                                    </tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($action === 'add'): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="schedule.php" class="close-btn">&times;</a>
                        <h3 style="margin:0 0 16px;font-size:20px;font-weight:800;">Add New Session</h3>
                        <form action="add-session.php" method="POST">
                            <div class="form-field">
                                <label for="add-title">Session Title</label>
                                <input id="add-title" type="text" name="title" required placeholder="e.g. Morning Consultation">
                            </div>
                            <div class="form-field">
                                <label for="add-doc">Doctor</label>
                                <select id="add-doc" name="docid" required>
                                    <?php foreach ($doctorsList as $doc): ?>
                                        <option value="<?php echo (int)$doc["docid"]; ?>"><?php echo htmlspecialchars($doc["docname"], ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="add-date">Scheduled Date</label>
                                <input id="add-date" type="date" name="date" min="<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="form-field">
                                <label for="add-time">Start Time</label>
                                <input id="add-time" type="time" name="time" required>
                            </div>
                            <div class="form-field">
                                <label for="add-nop">Max Bookings</label>
                                <input id="add-nop" type="number" name="nop" min="1" required placeholder="e.g. 20">
                            </div>
                            <button type="submit" class="btn-teal" style="width:100%;">Save Session</button>
                        </form>
                    </div>
                </div>
            <?php elseif ($action === 'edit' && $editSession): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="schedule.php" class="close-btn">&times;</a>
                        <h3 style="margin:0 0 16px;font-size:20px;font-weight:800;">Edit Scheduled Session</h3>
                        <?php if (!empty($_GET["error"])): ?>
                            <div class="error-banner">Please check all session fields and try again.</div>
                        <?php endif; ?>
                        <form action="edit-session.php" method="POST">
                            <input type="hidden" name="scheduleid" value="<?php echo (int)$editSession["scheduleid"]; ?>">
                            <div class="form-field">
                                <label for="edit-title">Session Title</label>
                                <input id="edit-title" type="text" name="title" value="<?php echo htmlspecialchars($editSession["title"] ?? "", ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="form-field">
                                <label for="edit-doc">Doctor</label>
                                <select id="edit-doc" name="docid" required>
                                    <?php foreach ($doctorsList as $doc): ?>
                                        <?php $sel = ((int)$doc["docid"] === (int)$editSession["docid"]) ? " selected" : ""; ?>
                                        <option value="<?php echo (int)$doc["docid"]; ?>"<?php echo $sel; ?>><?php echo htmlspecialchars($doc["docname"], ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="edit-date">Scheduled Date</label>
                                <input id="edit-date" type="date" name="date" value="<?php echo htmlspecialchars(substr($editSession["scheduledate"] ?? "", 0, 10), ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="form-field">
                                <label for="edit-time">Start Time</label>
                                <input id="edit-time" type="time" name="time" value="<?php echo htmlspecialchars(substr($editSession["scheduletime"] ?? "", 0, 5), ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="form-field">
                                <label for="edit-nop">Max Bookings</label>
                                <input id="edit-nop" type="number" name="nop" min="1" value="<?php echo (int)($editSession["nop"] ?? 1); ?>" required>
                            </div>
                            <div class="action-group" style="justify-content:flex-end;">
                                <a href="schedule.php" class="btn-soft" style="padding:10px 16px;">Cancel</a>
                                <button type="submit" class="btn-teal">Update Session</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php elseif ($action === 'view' && $viewSession): ?>
                <div class="overlay">
                    <div class="modal-card wide">
                        <a href="schedule.php" class="close-btn">&times;</a>
                        <h3 style="margin:0 0 14px;font-size:20px;font-weight:800;">Session Details</h3>
                        <div class="meta-grid">
                            <div class="meta-box">
                                <div class="meta-label">Session Title</div>
                                <div class="meta-val"><?php echo htmlspecialchars($viewSession["title"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="meta-box">
                                <div class="meta-label">Doctor</div>
                                <div class="meta-val"><?php echo htmlspecialchars($viewSession["docname"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="meta-box">
                                <div class="meta-label">Scheduled Date</div>
                                <div class="meta-val"><?php echo htmlspecialchars(substr($viewSession["scheduledate"] ?? "", 0, 10), ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="meta-box">
                                <div class="meta-label">Start Time &amp; Capacity</div>
                                <div class="meta-val"><?php echo htmlspecialchars(substr($viewSession["scheduletime"] ?? "", 0, 5) . " (" . count($viewSessionPatients) . "/" . (int)($viewSession["nop"] ?? 0) . ")", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>
                        <p style="margin:0 0 10px;font-size:13.5px;font-weight:800;">Registered Patients</p>
                        <div style="overflow-x:auto;border:1px solid var(--border-line);border-radius:12px;margin-bottom:16px;">
                            <table class="data-tbl">
                                <thead>
                                    <tr><th>Queue No.</th><th>Patient ID</th><th>Patient Name</th><th>Telephone</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (count($viewSessionPatients) === 0): ?>
                                        <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--text-subtle);">No patients registered yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($viewSessionPatients as $p): ?>
                                            <tr>
                                                <td style="font-weight:800;color:var(--teal-dark);">#<?php echo htmlspecialchars((string)$p["apponum"], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td>P-<?php echo (int)$p["pid"]; ?></td>
                                                <td style="font-weight:700;"><?php echo htmlspecialchars($p["pname"], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><?php echo htmlspecialchars($p["ptel"], ENT_QUOTES, 'UTF-8'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <a href="schedule.php" class="btn-teal" style="width:100%;">OK</a>
                    </div>
                </div>
            <?php elseif ($action === 'drop' && $dropSession): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="schedule.php" class="close-btn">&times;</a>
                        <h3 style="margin:0 0 12px;font-size:20px;font-weight:800;">Remove Session</h3>
                        <p style="color:var(--text-body);margin-bottom:20px;line-height:1.6;">
                            Are you sure you want to remove <strong><?php echo htmlspecialchars($dropSession["title"] ?? "", ENT_QUOTES, 'UTF-8'); ?></strong> with <strong><?php echo htmlspecialchars($dropSession["docname"] ?? "", ENT_QUOTES, 'UTF-8'); ?></strong> on <strong><?php echo htmlspecialchars(substr($dropSession["scheduledate"] ?? "", 0, 10) . " " . substr($dropSession["scheduletime"] ?? "", 0, 5), ENT_QUOTES, 'UTF-8'); ?></strong>?
                        </p>
                        <div class="action-group">
                            <a href="delete-session.php?id=<?php echo (int)$dropSession["scheduleid"]; ?>" class="btn-danger" style="padding:10px 18px;">Yes, Delete</a>
                            <a href="schedule.php" class="btn-soft" style="padding:10px 18px;">Cancel</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <script>
        (function () {
            function showPage() { document.body.classList.remove("is-leaving"); requestAnimationFrame(() => document.body.classList.add("is-ready")); }
            showPage();
            window.addEventListener("pageshow", showPage);
            document.querySelectorAll("a[href]").forEach((link) => {
                link.addEventListener("click", (e) => {
                    const href = link.getAttribute("href");
                    if (!href || href.startsWith("#") || href.startsWith("javascript:") || link.target === "_blank" || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    e.preventDefault();
                    document.body.classList.add("is-leaving");
                    setTimeout(() => { window.location.href = href; }, 180);
                });
            });
        })();
    </script>
</body>
</html>
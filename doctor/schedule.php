<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["user"] === "" || ($_SESSION["usertype"] ?? "") !== 'd') {
    header("location: ../login.php");
    exit();
}

$usern = $_SESSION["user"];

include("../connection.php");

$userStmt = $database->prepare("SELECT * FROM doctor WHERE docusern = ? LIMIT 1");
$userStmt->bind_param("s", $usern);
$userStmt->execute();
$userfetch = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$userfetch) {
    session_destroy();
    header("location: ../login.php");
    exit();
}

$userid = (int)$userfetch["docid"];
$username = $userfetch["docname"] ?? "Doctor";
$useremail = $userfetch["docemail"] ?? "";
$docpic = $userfetch["docpic"] ?? null;

date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');

$filterDate = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST["sheduledate"])) {
    $filterDate = trim($_POST["sheduledate"]);
} elseif (isset($_GET["date"]) && trim($_GET["date"]) !== "") {
    $filterDate = trim($_GET["date"]);
}

$countStmt = $database->prepare("SELECT COUNT(*) AS total FROM schedule WHERE docid = ?");
$countStmt->bind_param("i", $userid);
$countStmt->execute();
$totalSessions = (int)$countStmt->get_result()->fetch_assoc()["total"];
$countStmt->close();

if ($filterDate !== "") {
    $stmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         WHERE doctor.docid = ? AND schedule.scheduledate = ?
         ORDER BY schedule.scheduledate DESC, schedule.scheduletime ASC"
    );
    $stmt->bind_param("is", $userid, $filterDate);
} else {
    $stmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         WHERE doctor.docid = ?
         ORDER BY schedule.scheduledate DESC, schedule.scheduletime ASC"
    );
    $stmt->bind_param("i", $userid);
}
$stmt->execute();
$result = $stmt->get_result();

$dropSession = null;
$viewSession = null;
$viewSessionPatients = [];

$action = $_GET["action"] ?? "";
$targetId = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($action === "drop" && $targetId > 0) {
    $dStmt = $database->prepare("SELECT scheduleid, title, scheduledate, scheduletime FROM schedule WHERE scheduleid = ? AND docid = ? LIMIT 1");
    $dStmt->bind_param("ii", $targetId, $userid);
    $dStmt->execute();
    $dropSession = $dStmt->get_result()->fetch_assoc();
    $dStmt->close();
} elseif ($action === "view" && $targetId > 0) {
    $vStmt = $database->prepare(
        "SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop
         FROM schedule
         INNER JOIN doctor ON schedule.docid = doctor.docid
         WHERE schedule.scheduleid = ? AND schedule.docid = ? LIMIT 1"
    );
    $vStmt->bind_param("ii", $targetId, $userid);
    $vStmt->execute();
    $viewSession = $vStmt->get_result()->fetch_assoc();
    $vStmt->close();

    if ($viewSession) {
        $pStmt = $database->prepare(
            "SELECT appointment.apponum, patient.pid, patient.pname, patient.ptel
             FROM appointment
             INNER JOIN patient ON patient.pid = appointment.pid
             INNER JOIN schedule ON schedule.scheduleid = appointment.scheduleid
             WHERE schedule.scheduleid = ? AND schedule.docid = ?
             ORDER BY appointment.apponum ASC"
        );
        $pStmt->bind_param("ii", $targetId, $userid);
        $pStmt->execute();
        $pRes = $pStmt->get_result();
        while ($pRow = $pRes->fetch_assoc()) {
            $viewSessionPatients[] = $pRow;
        }
        $pStmt->close();
    }
}

$initials = "";
foreach (preg_split('/\s+/', trim($username)) as $part) {
    if ($part !== "") {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
if ($initials === "") {
    $initials = "DR";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Sessions | Mother FaCare</title>
    <style>
        :root {
            --bg-page: #f3f7f6;
            --bg-card: #ffffff;
            --bg-muted: #f8fafc;
            --text-main: #0b192c;
            --text-body: #425466;
            --text-subtle: #64748b;
            --teal: #0d9488;
            --teal-dark: #0f766e;
            --teal-soft: rgba(13, 148, 136, 0.11);
            --danger-soft: rgba(220, 38, 38, 0.10);
            --danger-text: #b91c1c;
            --border-line: rgba(11, 25, 44, 0.09);
            --shadow-soft: 0 16px 36px -22px rgba(11, 25, 44, 0.16);
            --ease-smooth: cubic-bezier(0.22, 1, 0.36, 1);
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: var(--bg-page);
            color: var(--text-main);
            font-family: "Plus Jakarta Sans", "Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            overflow-x: hidden;
        }

        body {
            opacity: 0;
            transform: translateY(8px);
            transition: opacity 0.32s var(--ease-smooth), transform 0.32s var(--ease-smooth);
        }

        body.is-ready { opacity: 1; transform: translateY(0); }
        body.is-leaving {
            opacity: 0;
            transform: translateY(-6px);
            transition: opacity 0.2s var(--ease-smooth), transform 0.2s var(--ease-smooth);
        }

        .portal-shell { display: flex; min-height: 100vh; width: 100%; }

        .portal-sidebar {
            width: 268px;
            flex-shrink: 0;
            background: var(--bg-card);
            border-right: 1px solid var(--border-line);
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            gap: 18px;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .brand-row { display: flex; align-items: center; gap: 12px; padding: 0 8px; text-decoration: none; }
        .brand-badge {
            width: 38px; height: 38px; border-radius: 12px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff; display: grid; place-items: center;
            box-shadow: 0 10px 20px -8px rgba(13, 148, 136, 0.65);
        }
        .brand-title { font-size: 15.5px; font-weight: 800; color: var(--text-main); letter-spacing: -0.02em; }
        .brand-sub { font-size: 11.5px; color: var(--text-subtle); font-weight: 600; }

        .profile-card {
            background: linear-gradient(135deg, #f8fafc, #f0fdfa);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 18px 16px;
            text-align: center;
        }
        .avatar-ring {
            width: 56px; height: 56px; border-radius: 50%; margin: 0 auto 10px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff; font-weight: 800; font-size: 17px;
            display: grid; place-items: center; overflow: hidden;
            box-shadow: 0 8px 18px -6px rgba(13, 148, 136, 0.5);
        }
        .avatar-ring img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .profile-name { margin: 0; font-size: 15.5px; font-weight: 800; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-email { margin: 3px 0 12px; font-size: 12px; color: var(--text-subtle); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .btn-logout {
            display: inline-flex; align-items: center; justify-content: center; width: 100%;
            padding: 9px 14px; border-radius: 12px; border: 1px solid var(--border-line);
            background: var(--bg-card); color: var(--text-body); font-size: 13px;
            font-weight: 700; text-decoration: none; transition: all 0.2s var(--ease-smooth);
        }
        .btn-logout:hover { background: #fef2f2; border-color: #fecaca; color: #dc2626; }

        .side-nav { display: flex; flex-direction: column; gap: 5px; }
        .side-nav a {
            display: flex; align-items: center; gap: 11px; padding: 11px 14px;
            border-radius: 12px; text-decoration: none; font-size: 13.5px;
            font-weight: 600; color: var(--text-body);
            transition: background-color 0.22s var(--ease-smooth), color 0.22s var(--ease-smooth), transform 0.22s var(--ease-smooth);
        }
        .side-nav a:hover { background: #f1f5f9; color: var(--text-main); transform: translateX(3px); }
        .side-nav a.active { background: var(--teal-soft); color: var(--teal-dark); font-weight: 700; }

        .portal-main { flex: 1; min-width: 0; padding: 26px 34px 48px; max-width: 1440px; margin: 0 auto; }

        .top-header {
            display: flex; align-items: center; justify-content: space-between;
            gap: 18px; margin-bottom: 24px; flex-wrap: wrap;
        }
        .header-left { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .btn-back {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 11px;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 13px; font-weight: 700; text-decoration: none;
            transition: background-color 0.2s var(--ease-smooth), transform 0.18s var(--ease-smooth);
        }
        .btn-back:hover { background: rgba(13, 148, 136, 0.18); transform: translateX(-2px); }
        .page-heading { margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; color: var(--text-main); }

        .date-cluster { display: flex; align-items: center; gap: 12px; }
        .date-meta { text-align: right; }
        .date-label { margin: 0; font-size: 12px; color: var(--text-subtle); font-weight: 600; }
        .date-val { margin: 2px 0 0; font-size: 15px; font-weight: 800; color: var(--text-main); }
        .cal-box {
            width: 42px; height: 42px; border-radius: 12px;
            background: var(--bg-card); border: 1px solid var(--border-line);
            display: grid; place-items: center; color: var(--teal-dark);
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 22px;
            padding: 24px;
            box-shadow: var(--shadow-soft);
        }
        .panel-top {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; margin-bottom: 18px; flex-wrap: wrap;
        }
        .panel-title { margin: 0; font-size: 18px; font-weight: 800; color: var(--text-main); }

        .filter-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .date-filter-input {
            padding: 8px 12px; border-radius: 10px; border: 1px solid var(--border-line);
            background: var(--bg-muted); font-size: 13px; color: var(--text-main); outline: none;
        }
        .date-filter-input:focus {
            background: #ffffff; border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }
        .btn-soft {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 8px 14px; border-radius: 10px; border: none; cursor: pointer;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 12.5px; font-weight: 700; text-decoration: none;
            transition: background-color 0.18s var(--ease-smooth);
        }
        .btn-soft:hover { background: rgba(13, 148, 136, 0.18); }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--border-line);
            border-radius: 14px;
        }
        table.data-tbl { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        table.data-tbl th {
            background: var(--bg-muted); color: var(--text-subtle);
            font-size: 11px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.04em; padding: 12px 14px; text-align: left;
            border-bottom: 1px solid var(--border-line);
        }
        table.data-tbl td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; color: var(--text-main); }
        table.data-tbl tr:last-child td { border-bottom: none; }

        .action-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .btn-cancel {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 8px 14px; border-radius: 10px;
            background: var(--danger-soft); color: var(--danger-text);
            font-size: 12.5px; font-weight: 700; text-decoration: none;
            transition: background-color 0.18s var(--ease-smooth);
        }
        .btn-cancel:hover { background: rgba(220, 38, 38, 0.16); }

        .queue-chip {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 36px; height: 30px; padding: 0 9px; border-radius: 9px;
            background: var(--teal-soft); color: var(--teal-dark);
            font-weight: 800; font-size: 13px;
        }

        .empty-cell { text-align: center; padding: 36px 16px; }
        .empty-cell p { margin: 0 0 14px; font-size: 13.5px; font-weight: 600; color: var(--text-subtle); }

        .overlay {
            position: fixed; inset: 0; background: rgba(11, 25, 44, 0.45);
            backdrop-filter: blur(4px); display: flex; align-items: center;
            justify-content: center; padding: 20px; z-index: 50;
        }
        .modal-card {
            position: relative; width: 100%; max-width: 440px;
            background: #ffffff; border-radius: 22px; padding: 26px;
            box-shadow: var(--shadow-soft); text-align: center;
        }
        .modal-card.wide {
            max-width: 680px; text-align: left; max-height: 88vh; overflow-y: auto;
        }
        .close-btn {
            position: absolute; right: 18px; top: 14px;
            font-size: 22px; text-decoration: none; color: var(--text-subtle); font-weight: 700;
        }
        .modal-title { margin: 0 0 10px; font-size: 20px; font-weight: 800; }
        .modal-copy { margin: 0 0 20px; font-size: 13.5px; color: var(--text-body); line-height: 1.6; }
        .modal-actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .btn-danger-solid {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 18px; border-radius: 10px;
            background: #dc2626; color: #ffffff;
            font-size: 13px; font-weight: 700; text-decoration: none;
        }
        .btn-primary-solid {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 11px 20px; border-radius: 11px;
            background: linear-gradient(135deg, #0d9488, #0f766e);
            color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;
        }

        .meta-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px; margin-bottom: 18px;
        }
        .meta-box {
            background: var(--bg-muted); border: 1px solid var(--border-line);
            border-radius: 12px; padding: 10px 14px;
        }
        .meta-label { font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--text-subtle); }
        .meta-val { margin-top: 2px; font-size: 14px; font-weight: 700; color: var(--text-main); }

        @media (max-width: 860px) {
            .portal-shell { flex-direction: column; }
            .portal-sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border-line); }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .portal-main { padding: 20px 16px 36px; }
        }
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
    <div class="portal-shell">
        <aside class="portal-sidebar">
            <div style="display:flex;flex-direction:column;gap:18px;">
                <a href="index.php" class="brand-row">
                    <div class="brand-badge" aria-hidden="true">
                        <img src="../img/site-logo.webp" alt="Mother FaCare logo" class="brand-mark">
                    </div>
                    <div>
                        <div class="brand-title">Mother FaCare</div>
                        <div class="brand-sub">Doctor Portal</div>
                    </div>
                </a>

                <div class="profile-card">
                    <div class="avatar-ring" aria-hidden="true">
                        <?php if (!empty($docpic)): ?>
                            <img src="data:image/jpeg;base64,<?php echo base64_encode($docpic); ?>" alt="">
                        <?php else: ?>
                            <?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?>
                        <?php endif; ?>
                    </div>
                    <p class="profile-name"><?php echo htmlspecialchars(substr($username, 0, 22), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="profile-email"><?php echo htmlspecialchars(substr($useremail, 0, 26), ENT_QUOTES, 'UTF-8'); ?></p>
                    <a href="../logout.php" class="btn-logout">Log out</a>
                </div>

                <nav class="side-nav" aria-label="Doctor Navigation">
                    <a href="index.php">Dashboard</a>
                    <a href="appointment.php">My Appointments</a>
                    <a href="schedule.php" class="active">My Sessions</a>
                    <a href="patient.php">My Patients</a>
                    <a href="settings.php">Settings</a>
                </nav>
            </div>
        </aside>

        <main class="portal-main">
            <header class="top-header">
                <div class="header-left">
                    <a href="index.php" class="btn-back">&larr; Back</a>
                    <h1 class="page-heading">My Sessions</h1>
                </div>

                <div class="date-cluster">
                    <div class="date-meta">
                        <p class="date-label">Today's Date</p>
                        <p class="date-val"><?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="cal-box" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                    </div>
                </div>
            </header>

            <section class="panel-card">
                <div class="panel-top">
                    <h2 class="panel-title">My Sessions (<?php echo $totalSessions; ?>)</h2>
                    <form action="schedule.php" method="post" class="filter-row">
                        <label for="date" style="font-size:12.5px;font-weight:700;color:var(--text-subtle);">Date:</label>
                        <input type="date" name="sheduledate" id="date" class="date-filter-input" value="<?php echo htmlspecialchars($filterDate, ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" name="filter" class="btn-soft">Filter</button>
                        <?php if ($filterDate !== ""): ?>
                            <a href="schedule.php" class="btn-soft">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-wrap">
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Session Title</th>
                                <th>Scheduled Date &amp; Time</th>
                                <th>Max Bookings</th>
                                <th>Events</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows === 0): ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-cell">
                                            <p>No sessions found for the selected filter.</p>
                                            <a href="schedule.php" class="btn-soft">Show All Sessions</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $scheduleid = (int)$row["scheduleid"];
                                    $title = $row["title"] ?? "Session";
                                    $scheduledate = substr($row["scheduledate"] ?? "", 0, 10);
                                    $scheduletime = substr($row["scheduletime"] ?? "", 0, 5);
                                    $nop = (int)($row["nop"] ?? 0);
                                    ?>
                                    <tr>
                                        <td style="font-weight:700;"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($scheduledate . " " . $scheduletime, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo $nop; ?></td>
                                        <td>
                                            <div class="action-group">
                                                <a href="?action=view&amp;id=<?php echo $scheduleid; ?>" class="btn-soft">View</a>
                                                <a href="?action=drop&amp;id=<?php echo $scheduleid; ?>" class="btn-cancel">Cancel Session</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if ($dropSession): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="schedule.php" class="close-btn">&times;</a>
                        <h3 class="modal-title">Cancel Session?</h3>
                        <p class="modal-copy">
                            Are you sure you want to delete this scheduled session?<br>
                            <strong>Session:</strong> <?php echo htmlspecialchars($dropSession["title"] ?? "", ENT_QUOTES, 'UTF-8'); ?><br>
                            <strong>Date &amp; Time:</strong> <?php echo htmlspecialchars(substr($dropSession["scheduledate"] ?? "", 0, 10) . " " . substr($dropSession["scheduletime"] ?? "", 0, 5), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <div class="modal-actions">
                            <a href="delete-session.php?id=<?php echo (int)$dropSession["scheduleid"]; ?>" class="btn-danger-solid">Yes, Delete</a>
                            <a href="schedule.php" class="btn-soft" style="padding:10px 18px;">Keep Session</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($viewSession): ?>
                <div class="overlay">
                    <div class="modal-card wide">
                        <a href="schedule.php" class="close-btn">&times;</a>
                        <h3 class="modal-title">Session Details</h3>
                        <p class="modal-copy" style="margin-bottom:14px;">Registered patients for this session</p>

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
                                <div class="meta-label">Scheduled Time</div>
                                <div class="meta-val"><?php echo htmlspecialchars(substr($viewSession["scheduletime"] ?? "", 0, 5), ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>

                        <p style="margin:0 0 10px;font-size:13.5px;font-weight:800;color:var(--text-main);">
                            Registered Patients (<?php echo count($viewSessionPatients); ?> / <?php echo (int)($viewSession["nop"] ?? 0); ?>)
                        </p>

                        <div class="table-wrap" style="margin-bottom:18px;">
                            <table class="data-tbl">
                                <thead>
                                    <tr>
                                        <th>Patient ID</th>
                                        <th>Patient Name</th>
                                        <th>Queue No.</th>
                                        <th>Telephone</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($viewSessionPatients) === 0): ?>
                                        <tr>
                                            <td colspan="4">
                                                <div class="empty-cell" style="padding:24px 12px;">
                                                    <p style="margin:0;">No patients registered for this session yet.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($viewSessionPatients as $pRow): ?>
                                            <tr>
                                                <td>P-<?php echo (int)$pRow["pid"]; ?></td>
                                                <td style="font-weight:700;"><?php echo htmlspecialchars($pRow["pname"] ?? "", ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td><span class="queue-chip">#<?php echo htmlspecialchars((string)($pRow["apponum"] ?? ""), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                                <td><?php echo htmlspecialchars($pRow["ptel"] ?? "", ENT_QUOTES, 'UTF-8'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <a href="schedule.php" class="btn-primary-solid" style="width:100%;">OK</a>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        (function () {
            function showPage() {
                document.body.classList.remove("is-leaving");
                requestAnimationFrame(() => document.body.classList.add("is-ready"));
            }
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
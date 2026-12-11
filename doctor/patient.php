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

$mode = "my";
$searchKeyword = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST["search"])) {
        $mode = "search";
        $searchKeyword = trim($_POST["search12"] ?? "");
    } elseif (isset($_POST["filter"])) {
        $mode = (($_POST["showonly"] ?? "my") === "all") ? "all" : "my";
    }
}

$myListStmt = $database->prepare(
    "SELECT DISTINCT patient.pid, patient.pname, patient.pemail, patient.pusern, patient.pdob, patient.ptel, patient.paddress
     FROM appointment
     INNER JOIN patient ON patient.pid = appointment.pid
     INNER JOIN schedule ON schedule.scheduleid = appointment.scheduleid
     WHERE schedule.docid = ?
     ORDER BY patient.pname ASC"
);
$myListStmt->bind_param("i", $userid);
$myListStmt->execute();
$myListRes = $myListStmt->get_result();
$myPatients = [];
while ($mRow = $myListRes->fetch_assoc()) {
    $myPatients[] = $mRow;
}
$myListStmt->close();

$allPatients = [];
$allListRes = $database->query(
    "SELECT pid, pname, pemail, pusern, pdob, ptel, paddress FROM patient ORDER BY pname ASC"
);
if ($allListRes) {
    while ($aRow = $allListRes->fetch_assoc()) {
        $allPatients[] = $aRow;
    }
}

if ($mode === "all") {
    $displayTitle = "All Patients (" . count($allPatients) . ")";
    $currentFilterLabel = "All Patients";
    $stmt = $database->prepare(
        "SELECT pid, pname, pemail, pusern, pdob, ptel, paddress FROM patient ORDER BY pname ASC"
    );
} elseif ($mode === "search") {
    $displayTitle = "Search Results";
    $currentFilterLabel = "My Patients Only";
    $like = "%" . $searchKeyword . "%";
    $stmt = $database->prepare(
        "SELECT DISTINCT patient.pid, patient.pname, patient.pemail, patient.pusern, patient.pdob, patient.ptel, patient.paddress
         FROM appointment
         INNER JOIN patient ON patient.pid = appointment.pid
         INNER JOIN schedule ON schedule.scheduleid = appointment.scheduleid
         WHERE schedule.docid = ?
           AND (patient.pemail = ? OR patient.pname = ? OR patient.pusern = ? OR patient.pname LIKE ? OR patient.pemail LIKE ?)
         ORDER BY patient.pname ASC"
    );
    $stmt->bind_param("isssss", $userid, $searchKeyword, $searchKeyword, $searchKeyword, $like, $like);
} else {
    $displayTitle = "My Patients (" . count($myPatients) . ")";
    $currentFilterLabel = "My Patients Only";
    $stmt = $database->prepare(
        "SELECT DISTINCT patient.pid, patient.pname, patient.pemail, patient.pusern, patient.pdob, patient.ptel, patient.paddress
         FROM appointment
         INNER JOIN patient ON patient.pid = appointment.pid
         INNER JOIN schedule ON schedule.scheduleid = appointment.scheduleid
         WHERE schedule.docid = ?
         ORDER BY patient.pname ASC"
    );
    $stmt->bind_param("i", $userid);
}
$stmt->execute();
$result = $stmt->get_result();

$viewPatient = null;
if (($_GET["action"] ?? "") === "view" && isset($_GET["id"])) {
    $viewPid = (int)$_GET["id"];
    if ($viewPid > 0) {
        $vStmt = $database->prepare(
            "SELECT pid, pname, pemail, pusern, pdob, ptel, paddress FROM patient WHERE pid = ? LIMIT 1"
        );
        $vStmt->bind_param("i", $viewPid);
        $vStmt->execute();
        $viewPatient = $vStmt->get_result()->fetch_assoc();
        $vStmt->close();
    }
}

$datalistSource = ($mode === "all") ? $allPatients : $myPatients;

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
    <title>My Patients | Mother FaCare</title>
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
        .header-left { display: flex; align-items: center; gap: 14px; flex: 1; min-width: 260px; flex-wrap: wrap; }
        .btn-back {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 11px;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 13px; font-weight: 700; text-decoration: none;
            transition: background-color 0.2s var(--ease-smooth), transform 0.18s var(--ease-smooth);
        }
        .btn-back:hover { background: rgba(13, 148, 136, 0.18); transform: translateX(-2px); }

        .search-form { display: flex; align-items: center; gap: 10px; flex: 1; max-width: 520px; }
        .search-input {
            flex: 1; min-width: 180px; padding: 10px 14px; border-radius: 12px;
            border: 1px solid var(--border-line); background: var(--bg-card);
            font-size: 13.5px; color: var(--text-main); outline: none;
        }
        .search-input:focus {
            border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }
        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 18px; border-radius: 12px; border: none; cursor: pointer;
            background: linear-gradient(135deg, #0d9488, #0f766e);
            color: #ffffff; font-size: 13px; font-weight: 700; text-decoration: none;
        }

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
            gap: 14px; margin-bottom: 18px; flex-wrap: wrap;
        }
        .panel-title { margin: 0; font-size: 18px; font-weight: 800; color: var(--text-main); }

        .filter-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .filter-select {
            padding: 8px 12px; border-radius: 10px; border: 1px solid var(--border-line);
            background: var(--bg-muted); font-size: 13px; font-weight: 600;
            color: var(--text-main); outline: none;
        }
        .filter-select:focus {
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

        .empty-cell { text-align: center; padding: 36px 16px; }
        .empty-cell p { margin: 0 0 14px; font-size: 13.5px; font-weight: 600; color: var(--text-subtle); }

        .overlay {
            position: fixed; inset: 0; background: rgba(11, 25, 44, 0.45);
            backdrop-filter: blur(4px); display: flex; align-items: center;
            justify-content: center; padding: 20px; z-index: 50;
        }
        .modal-card {
            position: relative; width: 100%; max-width: 480px;
            background: #ffffff; border-radius: 22px; padding: 26px;
            box-shadow: var(--shadow-soft);
        }
        .close-btn {
            position: absolute; right: 18px; top: 14px;
            font-size: 22px; text-decoration: none; color: var(--text-subtle); font-weight: 700;
        }
        .modal-title { margin: 0 0 4px; font-size: 20px; font-weight: 800; }
        .modal-sub { margin: 0 0 18px; font-size: 12.5px; color: var(--text-subtle); }
        .detail-list { display: grid; gap: 10px; margin-bottom: 20px; }
        .detail-item { background: var(--bg-muted); border: 1px solid var(--border-line); border-radius: 12px; padding: 10px 14px; }
        .detail-label { font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--text-subtle); }
        .detail-val { margin-top: 2px; font-size: 14px; font-weight: 700; color: var(--text-main); }

        @media (max-width: 860px) {
            .portal-shell { flex-direction: column; }
            .portal-sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border-line); }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .portal-main { padding: 20px 16px 36px; }
        }
    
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
                    <a href="schedule.php">My Sessions</a>
                    <a href="patient.php" class="active">My Patients</a>
                    <a href="settings.php">Settings</a>
                </nav>
            </div>
        </aside>

        <main class="portal-main">
            <header class="top-header">
                <div class="header-left">
                    <a href="index.php" class="btn-back">&larr; Back</a>
                    <form action="patient.php" method="post" class="search-form">
                        <input
                            type="search"
                            name="search12"
                            class="search-input"
                            placeholder="Search patient name, username, or email"
                            list="patient"
                            value="<?php echo htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                        <datalist id="patient">
                            <?php foreach ($datalistSource as $pRow): ?>
                                <option value="<?php echo htmlspecialchars($pRow["pname"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"></option>
                                <option value="<?php echo htmlspecialchars($pRow["pemail"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <button type="submit" name="search" class="btn-primary">Search</button>
                    </form>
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
                    <h1 class="panel-title"><?php echo htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <form action="patient.php" method="post" class="filter-row">
                        <label for="showonly" style="font-size:12.5px;font-weight:700;color:var(--text-subtle);">Show Details About:</label>
                        <select name="showonly" id="showonly" class="filter-select">
                            <option value="my" <?php echo ($currentFilterLabel === "My Patients Only") ? "selected" : ""; ?>>My Patients Only</option>
                            <option value="all" <?php echo ($currentFilterLabel === "All Patients") ? "selected" : ""; ?>>All Patients</option>
                        </select>
                        <button type="submit" name="filter" class="btn-soft">Filter</button>
                        <?php if ($mode === "search"): ?>
                            <a href="patient.php" class="btn-soft">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-wrap">
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Telephone</th>
                                <th>Email</th>
                                <th>Date of Birth</th>
                                <th>Events</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows === 0): ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-cell">
                                            <p>No patient records matched your keywords or filter.</p>
                                            <a href="patient.php" class="btn-soft">Show My Patients</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $pid = (int)$row["pid"];
                                    $pname = $row["pname"] ?? "Patient";
                                    $pusern = $row["pusern"] ?? "";
                                    $ptel = $row["ptel"] ?? "";
                                    $pemail = $row["pemail"] ?? "";
                                    $pdob = $row["pdob"] ?? "";
                                    ?>
                                    <tr>
                                        <td style="font-weight:700;"><?php echo htmlspecialchars($pname, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($pusern, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($ptel, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($pemail, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($pdob, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <a href="?action=view&amp;id=<?php echo $pid; ?>" class="btn-soft">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if ($viewPatient): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="patient.php" class="close-btn">&times;</a>
                        <h2 class="modal-title">Patient Details</h2>
                        <p class="modal-sub">Mother FaCare Patient Record</p>
                        <div class="detail-list">
                            <div class="detail-item">
                                <div class="detail-label">Patient ID</div>
                                <div class="detail-val">P-<?php echo (int)$viewPatient["pid"]; ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Name</div>
                                <div class="detail-val"><?php echo htmlspecialchars($viewPatient["pname"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Email</div>
                                <div class="detail-val"><?php echo htmlspecialchars($viewPatient["pemail"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Username</div>
                                <div class="detail-val"><?php echo htmlspecialchars($viewPatient["pusern"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Telephone</div>
                                <div class="detail-val"><?php echo htmlspecialchars($viewPatient["ptel"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Address</div>
                                <div class="detail-val"><?php echo htmlspecialchars($viewPatient["paddress"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Date of Birth</div>
                                <div class="detail-val"><?php echo htmlspecialchars($viewPatient["pdob"] ?? "", ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>
                        <a href="patient.php" class="btn-primary" style="width:100%;">OK</a>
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
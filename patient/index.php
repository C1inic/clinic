<?php
session_start();

$searchRoots = [
    __DIR__ . "/../connection.php",
    __DIR__ . "/../../connection.php",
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

if (!$loadedConn) {
    $parentDir = realpath(__DIR__ . "/..");
    if ($parentDir && is_dir($parentDir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($parentDir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isFile() && strtolower($fileInfo->getFilename()) === 'connection.php') {
                include_once($fileInfo->getPathname());
                $loadedConn = $fileInfo->getPathname();
                break;
            }
        }
    }
}

if (!$loadedConn || !isset($database) || !($database instanceof mysqli)) {
    http_response_code(500);
    echo "<h2>Database connection file not found</h2>";
    echo "<p>Current file: <code>" . htmlspecialchars(__FILE__, ENT_QUOTES, 'UTF-8') . "</code></p>";
    exit();
}

if (isset($_SESSION["user"])) {
    if (($_SESSION["user"]) == "" or $_SESSION['usertype'] != 'p') {
        $loginTarget = is_file(__DIR__ . "/../login.php") ? "../login.php" : "../../login.php";
        header("location: " . $loginTarget);
        exit();
    } else {
        $usern = $_SESSION["user"];
    }
} else {
    $loginTarget = is_file(__DIR__ . "/../login.php") ? "../login.php" : "../../login.php";
    header("location: " . $loginTarget);
    exit();
}

$sqlmain = "select * from patient where pusern=?";
$stmt = $database->prepare($sqlmain);
$stmt->bind_param("s", $usern);
$stmt->execute();
$userrow = $stmt->get_result();
$userfetch = $userrow->fetch_assoc();

if (!$userfetch) {
    session_destroy();
    $loginTarget = is_file(__DIR__ . "/../login.php") ? "../login.php" : "../../login.php";
    header("location: " . $loginTarget);
    exit();
}

$userid = (int)$userfetch["pid"];
$username = $userfetch["pname"] ?? "Patient";
$useremail = $userfetch["pemail"] ?? "";

$logoutUrl = "../logout.php";
if (is_file(__DIR__ . "/../../logout.php") && !is_file(__DIR__ . "/../logout.php")) {
    $logoutUrl = "../../logout.php";
} elseif (is_file(__DIR__ . "/logout.php")) {
    $logoutUrl = "logout.php";
}

date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

$patientrow = $database->query("select * from patient;");
$doctorrow = $database->query("select * from doctor;");
$appointmentrow = $database->query("select * from appointment where appodate>='$today';");
$schedulerow = $database->query("select * from schedule where scheduledate='$today';");

$upcomingSql = "select * from schedule inner join appointment on schedule.scheduleid=appointment.scheduleid inner join patient on patient.pid=appointment.pid inner join doctor on schedule.docid=doctor.docid where patient.pid=? and schedule.scheduledate>=? order by schedule.scheduledate asc";
$upcomingStmt = $database->prepare($upcomingSql);
$upcomingStmt->bind_param("is", $userid, $today);
$upcomingStmt->execute();
$upcomingResult = $upcomingStmt->get_result();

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
    $initials = "PT";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard | Mother FaCare</title>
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
            --sky-soft: rgba(2, 132, 199, 0.11);
            --mint-soft: rgba(16, 185, 129, 0.12);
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

        body.is-ready {
            opacity: 1;
            transform: translateY(0);
        }

        body.is-leaving {
            opacity: 0;
            transform: translateY(-6px);
            transition: opacity 0.2s var(--ease-smooth), transform 0.2s var(--ease-smooth);
        }

        .patient-shell {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .patient-sidebar {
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

        .brand-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 8px;
            text-decoration: none;
        }

        .brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff;
            display: grid;
            place-items: center;
            box-shadow: 0 10px 20px -8px rgba(13, 148, 136, 0.65);
        }

        .brand-title {
            font-size: 15.5px;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.02em;
        }

        .brand-sub {
            font-size: 11.5px;
            color: var(--text-subtle);
            font-weight: 600;
        }

        .patient-profile-card {
            background: linear-gradient(135deg, #f8fafc, #f0fdfa);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 18px 16px;
            text-align: center;
        }

        .patient-monogram {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            margin: 0 auto 10px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff;
            font-weight: 800;
            font-size: 17px;
            display: grid;
            place-items: center;
            box-shadow: 0 8px 18px -6px rgba(13, 148, 136, 0.5);
        }

        .patient-name {
            margin: 0;
            font-size: 15.5px;
            font-weight: 800;
            color: var(--text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .patient-email {
            margin: 3px 0 12px;
            font-size: 12px;
            color: var(--text-subtle);
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .btn-logout {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 9px 14px;
            border-radius: 12px;
            border: 1px solid var(--border-line);
            background: var(--bg-card);
            color: var(--text-body);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s var(--ease-smooth);
        }

        .btn-logout:hover {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
        }

        .side-nav {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .side-nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 14px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-body);
            transition: background-color 0.22s var(--ease-smooth), color 0.22s var(--ease-smooth), transform 0.22s var(--ease-smooth);
        }

        .side-nav a:hover {
            background: #f1f5f9;
            color: var(--text-main);
            transform: translateX(3px);
        }

        .side-nav a.active {
            background: var(--teal-soft);
            color: var(--teal-dark);
            font-weight: 700;
        }

        .patient-main {
            flex: 1;
            min-width: 0;
            padding: 26px 34px 48px;
            max-width: 1440px;
            margin: 0 auto;
        }

        .top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .page-heading {
            margin: 0;
            font-size: 23px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .page-sub {
            margin: 3px 0 0;
            font-size: 13px;
            color: var(--text-subtle);
        }

        .date-cluster {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .date-meta {
            text-align: right;
        }

        .date-label {
            margin: 0;
            font-size: 12px;
            color: var(--text-subtle);
            font-weight: 600;
        }

        .date-val {
            margin: 2px 0 0;
            font-size: 15px;
            font-weight: 800;
            color: var(--text-main);
        }

        .cal-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            display: grid;
            place-items: center;
            color: var(--teal-dark);
        }

        .hero-banner {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 22px;
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 24px;
            padding: 24px;
            box-shadow: var(--shadow-soft);
            margin-bottom: 24px;
            align-items: stretch;
        }

        .banner-copy {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 6px 8px;
        }

        .banner-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            width: fit-content;
            padding: 5px 12px;
            border-radius: 999px;
            background: var(--teal-soft);
            color: var(--teal-dark);
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 12px;
        }

        .banner-title {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.025em;
            line-height: 1.15;
        }

        .banner-title span {
            background: linear-gradient(120deg, #0d9488, #0284c7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .banner-desc {
            margin: 0 0 18px;
            font-size: 14px;
            line-height: 1.6;
            color: var(--text-body);
        }

        .banner-desc a {
            color: var(--teal-dark);
            font-weight: 700;
            text-decoration: none;
            border-bottom: 1.5px solid rgba(13, 148, 136, 0.35);
        }

        .search-form {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--bg-muted);
            border: 1px solid var(--border-line);
            border-radius: 14px;
            padding: 6px 6px 6px 14px;
            transition: border-color 0.2s var(--ease-smooth), box-shadow 0.2s var(--ease-smooth);
        }

        .search-form:focus-within {
            background: #ffffff;
            border-color: var(--teal);
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12);
        }

        .search-input {
            flex: 1;
            min-width: 0;
            border: none;
            background: transparent;
            font-size: 13.5px;
            color: var(--text-main);
            outline: none;
        }

        .btn-search {
            background: var(--teal);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s var(--ease-smooth), transform 0.18s var(--ease-smooth);
        }

        .btn-search:hover {
            background: var(--teal-dark);
            transform: translateY(-1px);
        }

        .loop-frame {
            position: relative;
            min-height: 225px;
            border-radius: 18px;
            overflow: hidden;
            background: linear-gradient(135deg, #071928 0%, #0d5c63 55%, #0284c7 100%);
            display: flex;
            align-items: flex-end;
            padding: 18px;
            color: #ffffff;
        }

        .loop-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .loop-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7, 25, 40, 0.08) 0%, rgba(7, 25, 40, 0.78) 100%);
            z-index: 1;
            pointer-events: none;
        }

        .loop-content {
            position: relative;
            z-index: 2;
        }

        .loop-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #34d399;
            animation: pulseDot 1.8s infinite ease-in-out;
        }

        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.35); opacity: 0.65; }
        }

        .loop-heading {
            margin: 0 0 3px;
            font-size: 16px;
            font-weight: 800;
        }

        .loop-sub {
            margin: 0;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.86);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 10px 24px -20px rgba(11, 25, 44, 0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: transform 0.22s var(--ease-smooth), box-shadow 0.22s var(--ease-smooth);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 30px -20px rgba(11, 25, 44, 0.22);
        }

        .stat-num {
            font-size: 30px;
            font-weight: 800;
            color: var(--teal-dark);
            line-height: 1.05;
        }

        .stat-title {
            margin-top: 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-body);
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .stat-icon.teal { background: var(--teal-soft); color: var(--teal-dark); }
        .stat-icon.sky { background: var(--sky-soft); color: #0284c7; }
        .stat-icon.mint { background: var(--mint-soft); color: #059669; }

        .panel-box {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 22px;
            padding: 22px;
            box-shadow: var(--shadow-soft);
        }

        .panel-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .panel-title {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--text-main);
        }

        .panel-link {
            font-size: 13px;
            font-weight: 700;
            color: var(--teal-dark);
            text-decoration: none;
        }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--border-line);
            border-radius: 14px;
        }

        table.data-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        table.data-tbl th {
            background: var(--bg-muted);
            color: var(--text-subtle);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid var(--border-line);
        }

        table.data-tbl td {
            padding: 13px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-main);
        }

        table.data-tbl tr:last-child td {
            border-bottom: none;
        }

        .queue-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            height: 36px;
            padding: 0 10px;
            border-radius: 10px;
            background: var(--teal-soft);
            color: var(--teal-dark);
            font-weight: 800;
            font-size: 14px;
        }

        .empty-cell {
            text-align: center;
            padding: 34px 16px;
        }

        .empty-cell p {
            margin: 0 0 14px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-subtle);
        }

        .btn-soft {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 16px;
            border-radius: 10px;
            background: var(--teal-soft);
            color: var(--teal-dark);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        @media (max-width: 1150px) {
            .hero-banner { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 860px) {
            .patient-shell { flex-direction: column; }
            .patient-sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border-line); }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .patient-main { padding: 20px 16px 36px; }
        }

        @media (max-width: 540px) {
            .stats-grid { grid-template-columns: 1fr; }
            .search-form { flex-direction: column; align-items: stretch; padding: 10px; }
            .btn-search { width: 100%; }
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
    <div class="patient-shell">
        <aside class="patient-sidebar">
            <div style="display:flex;flex-direction:column;gap:18px;">
                <a href="index.php" class="brand-row">
                    <div class="brand-badge" aria-hidden="true">
                        <img src="../img/site-logo.webp" alt="Mother FaCare logo" class="brand-mark">
                    </div>
                    <div>
                        <div class="brand-title">Mother FaCare</div>
                        <div class="brand-sub">Patient Portal</div>
                    </div>
                </a>

                <div class="patient-profile-card">
                    <div class="patient-monogram" aria-hidden="true"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div>
                    <p class="patient-name"><?php echo htmlspecialchars(substr($username, 0, 22), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="patient-email"><?php echo htmlspecialchars(substr($useremail, 0, 26), ENT_QUOTES, 'UTF-8'); ?></p>
                    <a href="<?php echo htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-logout">Log out</a>
                </div>

                <nav class="side-nav" aria-label="Patient Navigation">
                    <a href="index.php" class="active">Home</a>
                    <a href="doctors.php">All Doctors</a>
                    <a href="schedule.php">Scheduled Sessions</a>
                    <a href="appointment.php">My Bookings</a>
                    <a href="settings.php">Settings</a>
                </nav>
            </div>
        </aside>

        <main class="patient-main">
            <header class="top-header">
                <div>
                    <h1 class="page-heading">Home</h1>
                    <p class="page-sub">Find doctors, check available sessions, and view your upcoming bookings</p>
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

            <section class="hero-banner">
                <div class="banner-copy">
                    <div>
                        <div class="banner-pill">
                            <span class="live-dot" aria-hidden="true"></span>
                            <span>Patient Care</span>
                        </div>
                        <h2 class="banner-title">Welcome, <span><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>.</span></h2>
                        <p class="banner-desc">
                            Haven't any idea about doctors? No problem—let's jump to
                            <a href="doctors.php">"All Doctors"</a> or
                            <a href="schedule.php">"Sessions"</a>. Track your past and future appointments history and find available consultation times.
                        </p>
                    </div>

                    <form action="schedule.php" method="post" class="search-form">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="search" name="search" class="search-input" placeholder="Search Doctor and We will Find The Session Available" list="doctors">
                        <?php
                        echo '<datalist id="doctors">';
                        $list11 = $database->query("select docname,docemail from doctor;");
                        if ($list11) {
                            for ($y = 0; $y < $list11->num_rows; $y++) {
                                $row00 = $list11->fetch_assoc();
                                $d = htmlspecialchars($row00["docname"], ENT_QUOTES, 'UTF-8');
                                echo "<option value='$d'>";
                            }
                        }
                        echo '</datalist>';
                        ?>
                        <button type="submit" class="btn-search">Search</button>
                    </form>
                </div>

                <div class="loop-frame" aria-label="Gentle Ambient Waves Loop">
                    <canvas id="patientLoopCanvas" class="loop-canvas"></canvas>
                    <div class="loop-scrim"></div>
                    <div class="loop-content">
                        <div class="loop-badge">
                            <span class="live-dot" aria-hidden="true"></span>
                            <span>Calm Care Space</span>
                        </div>
                        <p class="loop-heading">Your Health, At Your Pace</p>
                        <p class="loop-sub">Review upcoming sessions, doctor availability, and visit history anytime.</p>
                    </div>
                </div>
            </section>

            <section class="stats-grid" aria-label="Status Counts">
                <div class="stat-card">
                    <div>
                        <div class="stat-num"><?php echo (int)$doctorrow->num_rows; ?></div>
                        <div class="stat-title">All Doctors</div>
                    </div>
                    <div class="stat-icon teal">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <div class="stat-num"><?php echo (int)$patientrow->num_rows; ?></div>
                        <div class="stat-title">All Patients</div>
                    </div>
                    <div class="stat-icon sky">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <div class="stat-num"><?php echo (int)$appointmentrow->num_rows; ?></div>
                        <div class="stat-title">New Booking</div>
                    </div>
                    <div class="stat-icon mint">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <div class="stat-num"><?php echo (int)$schedulerow->num_rows; ?></div>
                        <div class="stat-title">Today Sessions</div>
                    </div>
                    <div class="stat-icon sky">
                        <img src="../img/site-logo.webp" alt="Mother FaCare logo" class="brand-mark">
                    </div>
                </div>
            </section>

            <section class="panel-box" aria-label="Your Upcoming Booking">
                <div class="panel-top">
                    <h2 class="panel-title">Your Upcoming Booking</h2>
                    <a href="appointment.php" class="panel-link">All bookings &rarr;</a>
                </div>

                <div class="table-wrap">
                    <table class="data-tbl">
                        <thead>
                            <tr>
                                <th>Appoint. Number</th>
                                <th>Session Title</th>
                                <th>Doctor</th>
                                <th>Scheduled Date &amp; Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($upcomingResult->num_rows == 0) {
                                echo '<tr><td colspan="4"><div class="empty-cell"><p>Nothing to show here!</p><a href="schedule.php" class="btn-soft">Channel a Doctor</a></div></td></tr>';
                            } else {
                                while ($row = $upcomingResult->fetch_assoc()) {
                                    echo '<tr>
                                        <td><span class="queue-chip">' . htmlspecialchars((string)$row["apponum"], ENT_QUOTES, 'UTF-8') . '</span></td>
                                        <td style="font-weight:700;">' . htmlspecialchars(substr($row["title"], 0, 32), ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars(substr($row["docname"], 0, 24), ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars(substr($row["scheduledate"], 0, 10) . ' ' . substr($row["scheduletime"], 0, 5), ENT_QUOTES, 'UTF-8') . '</td>
                                    </tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </section>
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

            const canvas = document.getElementById("patientLoopCanvas");
            if (canvas) {
                const ctx = canvas.getContext("2d");
                let t = 0;

                function resize() {
                    const rect = canvas.getBoundingClientRect();
                    canvas.width = Math.max(1, Math.floor(rect.width * window.devicePixelRatio));
                    canvas.height = Math.max(1, Math.floor(rect.height * window.devicePixelRatio));
                }
                resize();
                window.addEventListener("resize", resize);

                function drawLoop() {
                    const w = canvas.width;
                    const h = canvas.height;
                    ctx.clearRect(0, 0, w, h);

                    const grad = ctx.createLinearGradient(0, 0, w, h);
                    grad.addColorStop(0, "#071928");
                    grad.addColorStop(0.55, "#0d5c63");
                    grad.addColorStop(1, "#0284c7");
                    ctx.fillStyle = grad;
                    ctx.fillRect(0, 0, w, h);

                    for (let wave = 0; wave < 2; wave++) {
                        ctx.beginPath();
                        const amp = (9 + wave * 5) * window.devicePixelRatio;
                        const freq = 0.009 - wave * 0.002;
                        const speed = t * (0.014 + wave * 0.005);
                        const baseY = h * (0.36 + wave * 0.16);

                        for (let x = 0; x <= w; x += 6) {
                            const y = baseY + Math.sin(x * freq + speed + wave * 1.4) * amp;
                            if (x === 0) ctx.moveTo(x, y);
                            else ctx.lineTo(x, y);
                        }
                        ctx.strokeStyle = `rgba(255, 255, 255, ${0.18 - wave * 0.05})`;
                        ctx.lineWidth = 2 * window.devicePixelRatio;
                        ctx.stroke();
                    }

                    t += 1;
                    requestAnimationFrame(drawLoop);
                }
                drawLoop();
            }
        })();
    </script>
</body>
</html>
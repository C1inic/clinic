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
$nextweek = date("Y-m-d", strtotime("+1 week"));

$patientCount = (int)$database->query("SELECT COUNT(*) AS total FROM patient")->fetch_assoc()["total"];
$doctorCount = (int)$database->query("SELECT COUNT(*) AS total FROM doctor")->fetch_assoc()["total"];

$apptStmt = $database->prepare("SELECT COUNT(*) AS total FROM appointment INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid WHERE schedule.docid = ? AND appointment.appodate >= ?");
$apptStmt->bind_param("is", $userid, $today);
$apptStmt->execute();
$newBookingCount = (int)$apptStmt->get_result()->fetch_assoc()["total"];
$apptStmt->close();

$todaySchedStmt = $database->prepare("SELECT COUNT(*) AS total FROM schedule WHERE docid = ? AND scheduledate = ?");
$todaySchedStmt->bind_param("is", $userid, $today);
$todaySchedStmt->execute();
$todaySessionsCount = (int)$todaySchedStmt->get_result()->fetch_assoc()["total"];
$todaySchedStmt->close();

$upcomingStmt = $database->prepare("SELECT schedule.scheduleid, schedule.title, doctor.docname, schedule.scheduledate, schedule.scheduletime, schedule.nop FROM schedule INNER JOIN doctor ON schedule.docid = doctor.docid WHERE schedule.docid = ? AND schedule.scheduledate >= ? AND schedule.scheduledate <= ? ORDER BY schedule.scheduledate ASC, schedule.scheduletime ASC");
$upcomingStmt->bind_param("iss", $userid, $today, $nextweek);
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
    $initials = "DR";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | Mother FaCare</title>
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
        .page-heading { margin: 0; font-size: 23px; font-weight: 800; letter-spacing: -0.02em; }
        .page-sub { margin: 3px 0 0; font-size: 13px; color: var(--text-subtle); }

        .date-cluster { display: flex; align-items: center; gap: 12px; }
        .date-meta { text-align: right; }
        .date-label { margin: 0; font-size: 12px; color: var(--text-subtle); font-weight: 600; }
        .date-val { margin: 2px 0 0; font-size: 15px; font-weight: 800; color: var(--text-main); }
        .cal-box {
            width: 42px; height: 42px; border-radius: 12px;
            background: var(--bg-card); border: 1px solid var(--border-line);
            display: grid; place-items: center; color: var(--teal-dark);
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
        .hero-pill {
            display: inline-flex; align-items: center; gap: 7px; width: fit-content;
            padding: 5px 12px; border-radius: 999px;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 11.5px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.04em; margin-bottom: 12px;
        }
        .hero-title { margin: 0 0 8px; font-size: 28px; font-weight: 800; letter-spacing: -0.025em; line-height: 1.15; }
        .hero-title span {
            background: linear-gradient(120deg, #0d9488, #0284c7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-desc { margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: var(--text-body); }

        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center; width: fit-content;
            padding: 12px 20px; border-radius: 12px;
            background: linear-gradient(135deg, #0d9488, #0f766e);
            color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;
            box-shadow: 0 10px 20px -10px rgba(13, 148, 136, 0.6);
            transition: filter 0.2s var(--ease-smooth), transform 0.2s var(--ease-smooth);
        }
        .btn-primary:hover { filter: brightness(1.05); transform: translateY(-1px); }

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
        .loop-video {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0;
            z-index: 1;
            transition: opacity 0.35s var(--ease-smooth);
        }
        .loop-video.ready { opacity: 1; }
        .loop-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7, 25, 40, 0.08) 0%, rgba(7, 25, 40, 0.78) 100%);
            z-index: 2;
            pointer-events: none;
        }
        .loop-content {
            position: relative;
            z-index: 3;
        }
        .loop-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: 999px;
            background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(8px);
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            margin-bottom: 6px;
        }
        .live-dot {
            width: 7px; height: 7px; border-radius: 50%; background: #34d399;
            animation: pulseDot 1.8s infinite ease-in-out;
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.35); opacity: 0.65; }
        }
        .loop-heading { margin: 0 0 3px; font-size: 16px; font-weight: 800; }
        .loop-sub { margin: 0; font-size: 12px; color: rgba(255, 255, 255, 0.86); }

        .dashboard-split {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 22px;
            align-items: start;
        }

        .panel-box {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 22px;
            padding: 22px;
            box-shadow: var(--shadow-soft);
        }
        .panel-top {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; margin-bottom: 16px;
        }
        .panel-title { margin: 0; font-size: 18px; font-weight: 800; color: var(--text-main); }
        .panel-link { font-size: 13px; font-weight: 700; color: var(--teal-dark); text-decoration: none; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .stat-card {
            background: var(--bg-muted);
            border: 1px solid var(--border-line);
            border-radius: 16px;
            padding: 18px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .stat-num { font-size: 28px; font-weight: 800; color: var(--teal-dark); line-height: 1.05; }
        .stat-label { margin-top: 6px; font-size: 13px; font-weight: 600; color: var(--text-body); }
        .stat-icon {
            width: 42px; height: 42px; border-radius: 12px;
            display: grid; place-items: center; flex-shrink: 0;
        }
        .stat-icon.teal { background: var(--teal-soft); color: var(--teal-dark); }
        .stat-icon.sky { background: var(--sky-soft); color: #0284c7; }
        .stat-icon.mint { background: var(--mint-soft); color: #059669; }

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

        .empty-cell { text-align: center; padding: 32px 16px; }
        .empty-cell p { margin: 0 0 14px; font-size: 13.5px; font-weight: 600; color: var(--text-subtle); }
        .btn-soft {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 9px 16px; border-radius: 10px;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 13px; font-weight: 700; text-decoration: none;
        }

        @media (max-width: 1150px) { .hero-banner { grid-template-columns: 1fr; } }
        @media (max-width: 1050px) { .dashboard-split { grid-template-columns: 1fr; } }
        @media (max-width: 860px) {
            .portal-shell { flex-direction: column; }
            .portal-sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border-line); }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .portal-main { padding: 20px 16px 36px; }
        }
        @media (max-width: 540px) { .stats-grid { grid-template-columns: 1fr; } }
    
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
                    <a href="index.php" class="active">Dashboard</a>
                    <a href="appointment.php">My Appointments</a>
                    <a href="schedule.php">My Sessions</a>
                    <a href="patient.php">My Patients</a>
                    <a href="settings.php">Settings</a>
                </nav>
            </div>
        </aside>

        <main class="portal-main">
            <header class="top-header">
                <div>
                    <h1 class="page-heading">Dashboard</h1>
                    <p class="page-sub">Overview of your clinic sessions, appointments, and status</p>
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
                        <div class="hero-pill">Doctor Workspace</div>
                        <h2 class="hero-title">Welcome, <span><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>.</span></h2>
                        <p class="hero-desc">
                            Thanks for joining with us. View your daily schedule, manage patient appointments, and review upcoming sessions for the week ahead.
                        </p>
                    </div>
                    <a href="appointment.php" class="btn-primary">View My Appointments</a>
                </div>

                <div class="loop-frame" aria-label="Gentle Ambient Waves Loop">
                    <canvas id="doctorLoopCanvas" class="loop-canvas"></canvas>
                    <video
                        id="doctorLoopVideo"
                        class="loop-video"
                        src="../video/healthcare-loop.mp4"
                        autoplay
                        muted
                        loop
                        playsinline
                    ></video>
                    <div class="loop-scrim"></div>
                    <div class="loop-content">
                        <div class="loop-badge">
                            <span class="live-dot" aria-hidden="true"></span>
                            <span>Clinic Schedule Loop</span>
                        </div>
                        <p class="loop-heading">Steady Care, Clear Schedules</p>
                        <p class="loop-sub">Monitor daily consultations and upcoming patient visits smoothly.</p>
                    </div>
                </div>
            </section>

            <div class="dashboard-split">
                <section class="panel-box" aria-label="Status Summary">
                    <div class="panel-top">
                        <h2 class="panel-title">Status</h2>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div>
                                <div class="stat-num"><?php echo $doctorCount; ?></div>
                                <div class="stat-label">All Doctors</div>
                            </div>
                            <div class="stat-icon teal" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div>
                                <div class="stat-num"><?php echo $patientCount; ?></div>
                                <div class="stat-label">All Patients</div>
                            </div>
                            <div class="stat-icon sky" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div>
                                <div class="stat-num"><?php echo $newBookingCount; ?></div>
                                <div class="stat-label">New Bookings</div>
                            </div>
                            <div class="stat-icon mint" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div>
                                <div class="stat-num"><?php echo $todaySessionsCount; ?></div>
                                <div class="stat-label">Today Sessions</div>
                            </div>
                            <div class="stat-icon sky" aria-hidden="true">
                                <img src="../img/site-logo.webp" alt="Mother FaCare logo" class="brand-mark">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="panel-box" aria-label="Upcoming Sessions">
                    <div class="panel-top">
                        <h2 class="panel-title">Your Upcoming Sessions (Next 7 Days)</h2>
                        <a href="schedule.php" class="panel-link">All sessions &rarr;</a>
                    </div>

                    <div class="table-wrap">
                        <table class="data-tbl">
                            <thead>
                                <tr>
                                    <th>Session Title</th>
                                    <th>Scheduled Date</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($upcomingResult->num_rows === 0): ?>
                                    <tr>
                                        <td colspan="3">
                                            <div class="empty-cell">
                                                <p>No upcoming sessions scheduled for the next week.</p>
                                                <a href="schedule.php" class="btn-soft">View All Sessions</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php while ($row = $upcomingResult->fetch_assoc()): ?>
                                        <tr>
                                            <td style="font-weight:700;"><?php echo htmlspecialchars(substr($row["title"] ?? "", 0, 32), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(substr($row["scheduledate"] ?? "", 0, 10), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(substr($row["scheduletime"] ?? "", 0, 5), ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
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

            const loopVideo = document.getElementById("doctorLoopVideo");
            if (loopVideo) {
                loopVideo.addEventListener("canplay", () => {
                    loopVideo.classList.add("ready");
                    loopVideo.play().catch(() => {});
                });
                loopVideo.addEventListener("error", () => {
                    loopVideo.classList.remove("ready");
                });
            }

            const canvas = document.getElementById("doctorLoopCanvas");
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
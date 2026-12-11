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

$userStmt = $database->prepare("select * from patient where pusern=?");
$userStmt->bind_param("s", $usern);
$userStmt->execute();
$userfetch = $userStmt->get_result()->fetch_assoc();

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

$scheduleid = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($scheduleid <= 0) {
    header("location: schedule.php");
    exit();
}

$schedStmt = $database->prepare("select * from schedule inner join doctor on schedule.docid=doctor.docid where schedule.scheduleid=?");
$schedStmt->bind_param("i", $scheduleid);
$schedStmt->execute();
$schedRow = $schedStmt->get_result()->fetch_assoc();

if (!$schedRow) {
    header("location: schedule.php");
    exit();
}

$docid = (int)$schedRow["docid"];
$docname = $schedRow["docname"] ?? "Doctor";
$docemail = $schedRow["docemail"] ?? "";
$title = $schedRow["title"] ?? "Consultation Session";
$scheduledate = substr($schedRow["scheduledate"] ?? "", 0, 10);
$scheduletime = substr($schedRow["scheduletime"] ?? "", 0, 5);
$nop = (int)($schedRow["nop"] ?? 0);

$spe = $schedRow["specialties"] ?? "";
$spName = "General";
if ($spe !== "") {
    $spStmt = $database->prepare("select sname from specialties where id=?");
    $spStmt->bind_param("s", $spe);
    $spStmt->execute();
    $spRow = $spStmt->get_result()->fetch_assoc();
    if ($spRow && !empty($spRow["sname"])) {
        $spName = $spRow["sname"];
    }
}

$countStmt = $database->prepare("select * from appointment where scheduleid=?");
$countStmt->bind_param("i", $scheduleid);
$countStmt->execute();
$bookedCount = $countStmt->get_result()->num_rows;
$apponum = $bookedCount + 1;

$alreadyStmt = $database->prepare("select appoid, apponum from appointment where pid=? and scheduleid=?");
$alreadyStmt->bind_param("ii", $userid, $scheduleid);
$alreadyStmt->execute();
$existingBooking = $alreadyStmt->get_result()->fetch_assoc();

$isFull = ($nop > 0 && $bookedCount >= $nop);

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
    <title>Book Session | Mother FaCare</title>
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

        .patient-shell { display: flex; min-height: 100vh; width: 100%; }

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

        .brand-row { display: flex; align-items: center; gap: 12px; padding: 0 8px; text-decoration: none; }
        .brand-badge {
            width: 38px; height: 38px; border-radius: 12px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff; display: grid; place-items: center;
            box-shadow: 0 10px 20px -8px rgba(13, 148, 136, 0.65);
        }
        .brand-title { font-size: 15.5px; font-weight: 800; color: var(--text-main); letter-spacing: -0.02em; }
        .brand-sub { font-size: 11.5px; color: var(--text-subtle); font-weight: 600; }

        .patient-profile-card {
            background: linear-gradient(135deg, #f8fafc, #f0fdfa);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 18px 16px;
            text-align: center;
        }
        .patient-monogram {
            width: 54px; height: 54px; border-radius: 50%; margin: 0 auto 10px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff; font-weight: 800; font-size: 17px;
            display: grid; place-items: center;
            box-shadow: 0 8px 18px -6px rgba(13, 148, 136, 0.5);
        }
        .patient-name { margin: 0; font-size: 15.5px; font-weight: 800; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .patient-email { margin: 3px 0 12px; font-size: 12px; color: var(--text-subtle); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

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

        .patient-main { flex: 1; min-width: 0; padding: 26px 34px 48px; max-width: 1440px; margin: 0 auto; }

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

        .booking-grid {
            display: grid;
            grid-template-columns: 1.35fr 0.85fr;
            gap: 20px;
            align-items: start;
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 22px;
            padding: 24px;
            box-shadow: var(--shadow-soft);
        }

        .doc-header-box {
            display: flex; align-items: center; gap: 16px;
            background: var(--bg-muted); border: 1px solid var(--border-line);
            border-radius: 18px; padding: 18px; margin-bottom: 20px;
        }
        .no-profile-avatar {
            width: 60px; height: 60px; border-radius: 16px;
            background: var(--teal-soft); color: var(--teal-dark);
            border: 1px solid rgba(13, 148, 136, 0.22);
            display: grid; place-items: center; flex-shrink: 0;
        }
        .doc-name { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: var(--text-main); }
        .doc-spec {
            display: inline-block; padding: 3px 10px; border-radius: 999px;
            background: #ffffff; border: 1px solid var(--border-line);
            color: var(--teal-dark); font-size: 11.5px; font-weight: 700; margin-bottom: 4px;
        }
        .doc-email { margin: 0; font-size: 12.5px; color: var(--text-subtle); }

        .detail-list {
            display: flex; flex-direction: column; gap: 12px;
            margin-bottom: 20px;
        }
        .detail-row {
            display: flex; justify-content: space-between; align-items: center;
            gap: 12px; padding: 12px 14px; border-radius: 12px;
            background: var(--bg-muted); border: 1px solid var(--border-line);
            font-size: 13.5px;
        }
        .detail-label { color: var(--text-subtle); font-weight: 600; }
        .detail-val { color: var(--text-main); font-weight: 800; text-align: right; }

        .queue-card {
            text-align: center;
            background: linear-gradient(135deg, #f8fafc, #f0fdfa);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 24px 20px;
            margin-bottom: 18px;
        }
        .queue-caption { margin: 0 0 8px; font-size: 12.5px; font-weight: 700; color: var(--text-subtle); text-transform: uppercase; letter-spacing: 0.04em; }
        .queue-big {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 84px; height: 74px; padding: 0 20px; border-radius: 18px;
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff; font-size: 34px; font-weight: 800;
            box-shadow: 0 12px 24px -10px rgba(13, 148, 136, 0.55);
            margin-bottom: 10px;
        }
        .queue-note { margin: 0; font-size: 12.5px; color: var(--text-body); }

        .btn-confirm {
            width: 100%; padding: 12px 18px; border: none; border-radius: 12px;
            background: linear-gradient(135deg, #0d9488, #0f766e);
            color: #ffffff; font-size: 14px; font-weight: 700; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center; justify-content: center;
            transition: filter 0.2s var(--ease-smooth), transform 0.2s var(--ease-smooth);
        }
        .btn-confirm:hover { filter: brightness(1.05); transform: translateY(-1px); }

        .btn-soft {
            width: 100%; padding: 11px 18px; border-radius: 12px;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 13.5px; font-weight: 700; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center;
            margin-top: 10px;
        }

        .status-alert {
            padding: 12px 14px; border-radius: 12px; font-size: 13px; font-weight: 700;
            margin-bottom: 14px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
        }
        .status-info {
            padding: 12px 14px; border-radius: 12px; font-size: 13px; font-weight: 700;
            margin-bottom: 14px; background: var(--teal-soft); color: var(--teal-dark);
        }

        @media (max-width: 960px) { .booking-grid { grid-template-columns: 1fr; } }
        @media (max-width: 860px) {
            .patient-shell { flex-direction: column; }
            .patient-sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border-line); }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .patient-main { padding: 20px 16px 36px; }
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
                    <a href="index.php">Home</a>
                    <a href="doctors.php">All Doctors</a>
                    <a href="schedule.php" class="active">Scheduled Sessions</a>
                    <a href="appointment.php">My Bookings</a>
                    <a href="settings.php">Settings</a>
                </nav>
            </div>
        </aside>

        <main class="patient-main">
            <header class="top-header">
                <div>
                    <h1 class="page-heading">Session Booking</h1>
                    <p class="page-sub">Review session details and confirm your appointment queue number</p>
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

            <div class="booking-grid">
                <section class="panel-card">
                    <div class="doc-header-box">
                        <div class="no-profile-avatar" aria-label="No profile picture">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="doc-name"><?php echo htmlspecialchars($docname, ENT_QUOTES, 'UTF-8'); ?></h2>
                            <span class="doc-spec"><?php echo htmlspecialchars($spName, ENT_QUOTES, 'UTF-8'); ?></span>
                            <p class="doc-email"><?php echo htmlspecialchars($docemail, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>

                    <div class="detail-list">
                        <div class="detail-row">
                            <span class="detail-label">Session Title</span>
                            <span class="detail-val"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Scheduled Date</span>
                            <span class="detail-val"><?php echo htmlspecialchars($scheduledate, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Scheduled Time</span>
                            <span class="detail-val"><?php echo htmlspecialchars($scheduletime, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Booked Slots</span>
                            <span class="detail-val"><?php echo (int)$bookedCount; ?><?php echo ($nop > 0) ? ' / ' . (int)$nop : ''; ?></span>
                        </div>
                    </div>
                </section>

                <section class="panel-card">
                    <div class="queue-card">
                        <p class="queue-caption">Your Appointment Number</p>
                        <div class="queue-big">#<?php echo (int)($existingBooking["apponum"] ?? $apponum); ?></div>
                        <p class="queue-note">Booking as <strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong></p>
                    </div>

                    <?php if ($existingBooking): ?>
                        <div class="status-info">You already have a booking for this session (Number #<?php echo (int)$existingBooking["apponum"]; ?>).</div>
                        <a href="appointment.php" class="btn-confirm">View My Bookings</a>
                        <a href="schedule.php" class="btn-soft">Back to Sessions</a>
                    <?php elseif ($isFull): ?>
                        <div class="status-alert">This session has reached its maximum booking limit.</div>
                        <a href="schedule.php" class="btn-soft">Choose Another Session</a>
                    <?php else: ?>
                        <form action="booking-complete.php" method="POST">
                            <input type="hidden" name="scheduleid" value="<?php echo $scheduleid; ?>">
                            <input type="hidden" name="apponum" value="<?php echo $apponum; ?>">
                            <input type="hidden" name="date" value="<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" name="booknow" class="btn-confirm">Confirm Booking</button>
                        </form>
                        <a href="schedule.php" class="btn-soft">Back to Sessions</a>
                    <?php endif; ?>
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
        })();
    </script>
</body>
</html>
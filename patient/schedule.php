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

$searchKeyword = "";
if ($_POST && !empty($_POST["search"])) {
    $searchKeyword = trim($_POST["search"]);
} elseif (isset($_GET["search"]) && trim($_GET["search"]) !== "") {
    $searchKeyword = trim($_GET["search"]);
}

$filterDate = "";
if ($_POST && !empty($_POST["sheduledate"])) {
    $filterDate = trim($_POST["sheduledate"]);
} elseif (isset($_GET["date"]) && trim($_GET["date"]) !== "") {
    $filterDate = trim($_GET["date"]);
}

if ($searchKeyword !== "" && $filterDate !== "") {
    $like = "%" . $searchKeyword . "%";
    $stmt = $database->prepare("select * from schedule inner join doctor on schedule.docid=doctor.docid where schedule.scheduledate>=? and schedule.scheduledate=? and (doctor.docname like ? or schedule.title like ?) order by schedule.scheduledate asc, schedule.scheduletime asc");
    $stmt->bind_param("ssss", $today, $filterDate, $like, $like);
} elseif ($searchKeyword !== "") {
    $like = "%" . $searchKeyword . "%";
    $stmt = $database->prepare("select * from schedule inner join doctor on schedule.docid=doctor.docid where schedule.scheduledate>=? and (doctor.docname like ? or schedule.title like ?) order by schedule.scheduledate asc, schedule.scheduletime asc");
    $stmt->bind_param("sss", $today, $like, $like);
} elseif ($filterDate !== "") {
    $stmt = $database->prepare("select * from schedule inner join doctor on schedule.docid=doctor.docid where schedule.scheduledate>=? and schedule.scheduledate=? order by schedule.scheduledate asc, schedule.scheduletime asc");
    $stmt->bind_param("ss", $today, $filterDate);
} else {
    $stmt = $database->prepare("select * from schedule inner join doctor on schedule.docid=doctor.docid where schedule.scheduledate>=? order by schedule.scheduledate asc, schedule.scheduletime asc");
    $stmt->bind_param("s", $today);
}
$stmt->execute();
$result = $stmt->get_result();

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
    <title>Scheduled Sessions | Mother FaCare</title>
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
        .search-form {
            display: flex; align-items: center; gap: 10px; flex: 1; max-width: 650px;
            background: var(--bg-card); border: 1px solid var(--border-line);
            border-radius: 14px; padding: 6px 6px 6px 14px;
            box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
            transition: border-color 0.2s var(--ease-smooth), box-shadow 0.2s var(--ease-smooth);
        }
        .search-form:focus-within { border-color: var(--teal); box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12); }
        .search-input { flex: 1; min-width: 0; border: none; background: transparent; font-size: 13.5px; color: var(--text-main); outline: none; }
        .btn-search {
            background: var(--teal); color: #ffffff; border: none; border-radius: 10px;
            padding: 10px 20px; font-size: 13px; font-weight: 700; cursor: pointer;
            transition: background-color 0.2s var(--ease-smooth), transform 0.18s var(--ease-smooth);
        }
        .btn-search:hover { background: var(--teal-dark); transform: translateY(-1px); }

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
            background: var(--bg-muted); font-size: 13px; color: var(--text-main);
        }
        .btn-soft {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 8px 14px; border-radius: 10px; border: none; cursor: pointer;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 12.5px; font-weight: 700; text-decoration: none;
            transition: background-color 0.18s var(--ease-smooth);
        }
        .btn-soft:hover { background: rgba(13, 148, 136, 0.18); }

        .sessions-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .session-box {
            background: var(--bg-muted);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
            transition: transform 0.2s var(--ease-smooth), background-color 0.2s var(--ease-smooth), box-shadow 0.2s var(--ease-smooth), border-color 0.2s var(--ease-smooth);
        }
        .session-box:hover {
            transform: translateY(-2px);
            background: #ffffff;
            border-color: rgba(13, 148, 136, 0.3);
            box-shadow: 0 12px 24px -18px rgba(11, 25, 44, 0.2);
        }
        .session-title { margin: 0 0 6px; font-size: 16.5px; font-weight: 800; color: var(--text-main); }
        .session-doc { margin: 0 0 10px; font-size: 13.5px; font-weight: 700; color: var(--teal-dark); }
        .session-time-row {
            display: flex; flex-wrap: wrap; gap: 8px;
            font-size: 12.5px; color: var(--text-body); font-weight: 600;
        }
        .time-pill {
            background: #ffffff; border: 1px solid var(--border-line);
            padding: 5px 10px; border-radius: 9px;
        }
        .btn-book {
            display: inline-flex; align-items: center; justify-content: center;
            width: 100%; padding: 10px 16px; border-radius: 11px;
            background: linear-gradient(135deg, #0d9488, #0f766e); color: #ffffff;
            font-size: 13.5px; font-weight: 700; text-decoration: none;
            transition: filter 0.18s var(--ease-smooth), transform 0.18s var(--ease-smooth);
        }
        .btn-book:hover { filter: brightness(1.05); transform: translateY(-1px); }

        .empty-box {
            grid-column: 1 / -1;
            text-align: center;
            padding: 36px 20px;
            color: var(--text-subtle);
            font-weight: 600;
        }

        @media (max-width: 900px) { .sessions-grid { grid-template-columns: 1fr; } }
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
                <form action="schedule.php" method="post" class="search-form">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="search" class="search-input" value="<?php echo htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search Doctor name, Session or Email" list="doctors">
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
                    <h1 class="panel-title">Scheduled Sessions (<?php echo (int)$result->num_rows; ?>)</h1>
                    <form action="schedule.php" method="post" class="filter-row">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchKeyword, ENT_QUOTES, 'UTF-8'); ?>">
                        <label for="sheduledate" style="font-size:12.5px;font-weight:700;color:var(--text-subtle);">Date:</label>
                        <input type="date" id="sheduledate" name="sheduledate" class="date-filter-input" value="<?php echo htmlspecialchars($filterDate, ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn-soft">Filter</button>
                        <?php if ($searchKeyword !== "" || $filterDate !== ""): ?>
                            <a href="schedule.php" class="btn-soft">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="sessions-grid">
                    <?php
                    if ($result->num_rows == 0) {
                        echo '<div class="empty-box">No scheduled sessions match your search or date filter.</div>';
                    } else {
                        while ($row = $result->fetch_assoc()) {
                            $scheduleid = (int)$row["scheduleid"];
                            $title = htmlspecialchars($row["title"], ENT_QUOTES, 'UTF-8');
                            $docname = htmlspecialchars($row["docname"], ENT_QUOTES, 'UTF-8');
                            $scheduledate = htmlspecialchars(substr($row["scheduledate"], 0, 10), ENT_QUOTES, 'UTF-8');
                            $scheduletime = htmlspecialchars(substr($row["scheduletime"], 0, 5), ENT_QUOTES, 'UTF-8');

                            echo '<div class="session-box">
                                <div>
                                    <h2 class="session-title">' . $title . '</h2>
                                    <p class="session-doc">' . $docname . '</p>
                                    <div class="session-time-row">
                                        <span class="time-pill">Date: ' . $scheduledate . '</span>
                                        <span class="time-pill">Time: ' . $scheduletime . '</span>
                                    </div>
                                </div>
                                <a href="booking.php?id=' . $scheduleid . '" class="btn-book">Book Now</a>
                            </div>';
                        }
                    }
                    ?>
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
        })();
    </script>
</body>
</html>
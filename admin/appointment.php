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

$sqlmain = "select appointment.appoid,schedule.scheduleid,schedule.title,doctor.docname,patient.pname,schedule.scheduledate,schedule.scheduletime,appointment.apponum,appointment.appodate from schedule inner join appointment on schedule.scheduleid=appointment.scheduleid inner join patient on patient.pid=appointment.pid inner join doctor on schedule.docid=doctor.docid";
if ($_POST && !empty($_POST["sheduledate"])) {
    $d = $database->real_escape_string($_POST["sheduledate"]);
    $sqlmain .= " where schedule.scheduledate='$d'";
}
$sqlmain .= " order by appointment.appodate desc";
$result = $database->query($sqlmain);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments | Mother FaCare</title>
    <style>
        :root {
            --bg-page: #f3f7f6; --bg-card: #ffffff; --bg-muted: #f8fafc;
            --text-main: #0b192c; --text-body: #425466; --text-subtle: #64748b;
            --teal: #0d9488; --teal-dark: #0f766e; --teal-soft: rgba(13, 148, 136, 0.11);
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
        .admin-main { flex: 1; padding: 26px 34px 48px; max-width: 1440px; margin: 0 auto; }
        .top-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
        .filter-form { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid var(--border-line); border-radius: 14px; padding: 8px 14px; }
        .btn-teal { background: linear-gradient(135deg, #0d9488, #0f766e); color: #fff; border: none; border-radius: 10px; padding: 9px 16px; font-size: 13px; font-weight: 700; cursor: pointer; transition: transform 0.2s var(--ease-smooth), filter 0.2s var(--ease-smooth); }
        .btn-teal:hover { transform: translateY(-1px); filter: brightness(1.05); }
        .panel-card { background: #fff; border: 1px solid var(--border-line); border-radius: 22px; padding: 22px; box-shadow: var(--shadow-soft); }
        table.data-tbl { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        table.data-tbl th { background: var(--bg-muted); color: var(--text-subtle); font-size: 11px; font-weight: 800; text-transform: uppercase; padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border-line); }
        table.data-tbl td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; }
        @media (max-width: 860px) { .admin-shell { flex-direction: column; } .admin-sidebar { width: 100%; height: auto; position: static; } .side-nav { flex-direction: row; flex-wrap: wrap; } .admin-main { padding: 20px 16px 36px; } }
    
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
                <a href="schedule.php">Schedule</a>
                <a href="appointment.php" class="active">Appointment</a>
                <a href="patient.php">Patients</a>
            </nav>
        </aside>
        <main class="admin-main">
            <div class="top-bar">
                <form action="" method="post" class="filter-form">
                    <label for="sheduledate" style="font-size:13px;font-weight:700;">Session Date:</label>
                    <input type="date" id="sheduledate" name="sheduledate" style="border:1px solid var(--border-line);border-radius:8px;padding:7px 10px;">
                    <button type="submit" class="btn-teal">Filter</button>
                </form>
                <div style="text-align:right;">
                    <div style="font-size:12px;color:var(--text-subtle);font-weight:600;">Today's Date</div>
                    <div style="font-size:15px;font-weight:800;"><?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>

            <div class="panel-card">
                <h2 style="margin:0 0 16px;font-size:18px;font-weight:800;">Appointments (<?php echo (int)$result->num_rows; ?>)</h2>
                <div style="overflow-x:auto;">
                    <table class="data-tbl">
                        <thead>
                            <tr><th>Appt. No.</th><th>Patient</th><th>Doctor</th><th>Session</th><th>Scheduled Date &amp; Time</th><th>Booked On</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result->num_rows == 0) {
                                echo '<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-subtle);">No appointments found.</td></tr>';
                            } else {
                                while ($row = $result->fetch_assoc()) {
                                    echo '<tr>
                                        <td style="font-weight:800;color:var(--teal-dark);">' . htmlspecialchars((string)$row["apponum"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td style="font-weight:700;">' . htmlspecialchars($row["pname"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["docname"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["title"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["scheduledate"] . ' ' . substr($row["scheduletime"], 0, 5), ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["appodate"], ENT_QUOTES, 'UTF-8') . '</td>
                                    </tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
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
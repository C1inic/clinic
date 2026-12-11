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

$allDoctorsCount = $database->query("select docid from doctor;")->num_rows;
if ($_POST && !empty($_POST["search"])) {
    $keyword = $database->real_escape_string($_POST["search"]);
    $sqlmain = "select * from doctor where docemail='$keyword' or docname='$keyword' or docname like '$keyword%' or docname like '%$keyword' or docname like '%$keyword%'";
} else {
    $sqlmain = "select * from doctor order by docid desc";
}
$result = $database->query($sqlmain);
$specialtiesList = $database->query("select * from specialties order by sname asc;");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors | Mother FaCare</title>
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
        .admin-main { flex: 1; padding: 26px 34px 48px; max-width: 1440px; margin: 0 auto; }
        .top-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
        .search-form { display: flex; gap: 10px; flex: 1; max-width: 580px; background: #fff; border: 1px solid var(--border-line); border-radius: 14px; padding: 6px 6px 6px 14px; }
        .search-input { flex: 1; border: none; background: transparent; font-size: 13.5px; outline: none; }
        .btn-teal { background: linear-gradient(135deg, #0d9488, #0f766e); color: #fff; border: none; border-radius: 10px; padding: 10px 18px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: transform 0.2s var(--ease-smooth), filter 0.2s var(--ease-smooth); }
        .btn-teal:hover { transform: translateY(-1px); filter: brightness(1.05); }
        .btn-soft { background: var(--teal-soft); color: var(--teal-dark); border: none; border-radius: 9px; padding: 7px 12px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; }
        .btn-danger { background: var(--danger-soft); color: var(--danger-text); border: none; border-radius: 9px; padding: 7px 12px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; }
        .action-group { display: flex; gap: 8px; flex-wrap: wrap; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
        .panel-card { background: #fff; border: 1px solid var(--border-line); border-radius: 22px; padding: 24px; box-shadow: var(--shadow-soft); }

        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .doctor-box {
            background: var(--bg-muted);
            border: 1px solid var(--border-line);
            border-radius: 18px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s var(--ease-smooth), box-shadow 0.2s var(--ease-smooth), border-color 0.2s var(--ease-smooth);
        }
        .doctor-box:hover {
            transform: translateY(-2px);
            background: #ffffff;
            border-color: rgba(13, 148, 136, 0.3);
            box-shadow: 0 12px 24px -18px rgba(11, 25, 44, 0.2);
        }
        .no-profile-avatar {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: var(--teal-soft);
            color: var(--teal-dark);
            border: 1px solid rgba(13, 148, 136, 0.22);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .doctor-meta {
            min-width: 0;
            flex: 1;
        }
        .doctor-name {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 800;
            color: var(--text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .doctor-spec {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            background: #ffffff;
            border: 1px solid var(--border-line);
            color: var(--teal-dark);
            font-size: 11.5px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .doctor-email {
            margin: 0 0 12px;
            font-size: 13px;
            color: var(--text-subtle);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .empty-box {
            grid-column: 1 / -1;
            text-align: center;
            padding: 36px 20px;
            color: var(--text-subtle);
            font-weight: 600;
        }

        .overlay { position: fixed; inset: 0; background: rgba(11, 25, 44, 0.45); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; padding: 20px; z-index: 50; }
        .modal-card { position: relative; width: 100%; max-width: 500px; background: #fff; border-radius: 22px; padding: 26px; box-shadow: var(--shadow-soft); max-height: 90vh; overflow-y: auto; }
        .close-btn { position: absolute; right: 18px; top: 14px; font-size: 22px; text-decoration: none; color: var(--text-subtle); font-weight: 700; }
        .form-field { margin-bottom: 14px; }
        .form-field label { display: block; font-size: 12.5px; font-weight: 700; margin-bottom: 6px; color: var(--text-main); }
        .form-field input, .form-field select { width: 100%; padding: 10px 12px; border-radius: 10px; border: 1px solid var(--border-line); font-size: 13.5px; background: #fff; }
        .error-banner { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 10px; padding: 10px 12px; font-size: 13px; font-weight: 700; margin-bottom: 14px; }

        @media (max-width: 900px) {
            .doctors-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 860px) {
            .admin-shell { flex-direction: column; }
            .admin-sidebar { width: 100%; height: auto; position: static; }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .admin-main { padding: 20px 16px 36px; }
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
                <a href="doctors.php" class="active">Doctors</a>
                <a href="schedule.php">Schedule</a>
                <a href="appointment.php">Appointment</a>
                <a href="patient.php">Patients</a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="top-bar">
                <form action="" method="post" class="search-form">
                    <input type="search" name="search" class="search-input" placeholder="Search Doctor name or Email">
                    <button type="submit" class="btn-teal">Search</button>
                </form>
                <div style="text-align:right;">
                    <div style="font-size:12px;color:var(--text-subtle);font-weight:600;">Today's Date</div>
                    <div style="font-size:15px;font-weight:800;"><?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-header">
                    <h2 style="margin:0;font-size:18px;font-weight:800;">All Doctors (<?php echo (int)$allDoctorsCount; ?>)</h2>
                    <a href="?action=add" class="btn-teal">+ Add New Doctor</a>
                </div>

                <div class="doctors-grid">
                    <?php
                    if ($result->num_rows == 0) {
                        echo '<div class="empty-box">No doctors found.</div>';
                    } else {
                        while ($row = $result->fetch_assoc()) {
                            $docid = (int)$row["docid"];
                            $spe = $row["specialties"];
                            $spRes = $database->query("select sname from specialties where id='$spe'");
                            $spName = ($spRes && $spRes->num_rows > 0) ? $spRes->fetch_assoc()["sname"] : "General";

                            echo '<div class="doctor-box">
                                <div class="no-profile-avatar" aria-label="No profile picture">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                </div>
                                <div class="doctor-meta">
                                    <h3 class="doctor-name">' . htmlspecialchars($row["docname"], ENT_QUOTES, 'UTF-8') . '</h3>
                                    <span class="doctor-spec">' . htmlspecialchars($spName, ENT_QUOTES, 'UTF-8') . '</span>
                                    <p class="doctor-email">' . htmlspecialchars($row["docemail"], ENT_QUOTES, 'UTF-8') . '</p>
                                    <div class="action-group">
                                        <a href="?action=edit&id=' . $docid . '" class="btn-soft">Edit</a>
                                        <a href="?action=view&id=' . $docid . '" class="btn-soft">View</a>
                                        <a href="?action=drop&id=' . $docid . '&name=' . urlencode($row["docname"]) . '" class="btn-danger">Remove</a>
                                    </div>
                                </div>
                            </div>';
                        }
                    }
                    ?>
                </div>
            </div>

            <?php
            $action = $_GET["action"] ?? '';
            $error = $_GET["error"] ?? '';

            if ($action === 'add' && $error === '4') {
                echo '<div class="overlay"><div class="modal-card" style="text-align:center;">
                    <a href="doctors.php" class="close-btn">&times;</a>
                    <h3 style="margin:0 0 10px;font-size:20px;font-weight:800;">Doctor Added!</h3>
                    <p style="color:var(--text-body);margin:0 0 20px;">The new doctor account has been created successfully.</p>
                    <a href="doctors.php" class="btn-teal" style="width:100%;justify-content:center;">OK</a>
                </div></div>';
            } elseif ($action === 'add') {
                $errMsg = '';
                if ($error === '1') {
                    $errMsg = 'An account with that username or email already exists.';
                } elseif ($error === '2') {
                    $errMsg = 'Password confirmation does not match.';
                } elseif ($error === '3') {
                    $errMsg = 'Please fill in all required fields.';
                }

                echo '<div class="overlay"><div class="modal-card">
                    <a href="doctors.php" class="close-btn">&times;</a>
                    <h3 style="margin:0 0 16px;font-size:20px;font-weight:800;">Add New Doctor</h3>';
                if ($errMsg !== '') {
                    echo '<div class="error-banner">' . htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') . '</div>';
                }
                echo '<form action="add-new.php" method="POST">
                        <div class="form-field"><label>Name</label><input type="text" name="name" required placeholder="Doctor Name"></div>
                        <div class="form-field"><label>Email</label><input type="email" name="email" required placeholder="doctor@clinic.com"></div>
                        <div class="form-field"><label>Username</label><input type="text" name="usern" required placeholder="Doctor Username"></div>
                        <div class="form-field"><label>Telephone</label><input type="tel" name="Tele" required placeholder="Telephone"></div>
                        <div class="form-field"><label>Specialty</label><select name="spec">';
                if ($specialtiesList) {
                    $specialtiesList->data_seek(0);
                    while ($sp = $specialtiesList->fetch_assoc()) {
                        echo '<option value="' . htmlspecialchars((string)$sp["id"], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($sp["sname"], ENT_QUOTES, 'UTF-8') . '</option>';
                    }
                }
                echo '</select></div>
                        <div class="form-field"><label>Password</label><input type="password" name="password" required placeholder="Create Password"></div>
                        <div class="form-field"><label>Confirm Password</label><input type="password" name="cpassword" required placeholder="Confirm Password"></div>
                        <button type="submit" class="btn-teal" style="width:100%;justify-content:center;">Save Doctor</button>
                    </form>
                </div></div>';
            } elseif ($action === 'edit' && $error === '4') {
                echo '<div class="overlay"><div class="modal-card" style="text-align:center;">
                    <a href="doctors.php" class="close-btn">&times;</a>
                    <h3 style="margin:0 0 10px;font-size:20px;font-weight:800;">Doctor Updated!</h3>
                    <p style="color:var(--text-body);margin:0 0 20px;">The doctor profile has been updated successfully.</p>
                    <a href="doctors.php" class="btn-teal" style="width:100%;justify-content:center;">OK</a>
                </div></div>';
            } elseif ($action === 'edit' && isset($_GET["id"])) {
                $editId = (int)$_GET["id"];
                $stmt = $database->prepare("select * from doctor where docid=?");
                $stmt->bind_param("i", $editId);
                $stmt->execute();
                $doc = $stmt->get_result()->fetch_assoc();
                if ($doc) {
                    $errMsg = '';
                    if ($error === '1') {
                        $errMsg = 'Another account already uses that username or email.';
                    } elseif ($error === '2') {
                        $errMsg = 'Password confirmation does not match.';
                    } elseif ($error === '3') {
                        $errMsg = 'Unable to update doctor. Please check all required fields.';
                    }

                    echo '<div class="overlay"><div class="modal-card">
                        <a href="doctors.php" class="close-btn">&times;</a>
                        <h3 style="margin:0 0 16px;font-size:20px;font-weight:800;">Edit Doctor</h3>';
                    if ($errMsg !== '') {
                        echo '<div class="error-banner">' . htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') . '</div>';
                    }
                    echo '<form action="edit-doc.php" method="POST">
                            <input type="hidden" name="id00" value="' . (int)$doc["docid"] . '">
                            <input type="hidden" name="oldemail" value="' . htmlspecialchars($doc["docemail"], ENT_QUOTES, 'UTF-8') . '">
                            <div class="form-field"><label>Name</label><input type="text" name="name" value="' . htmlspecialchars($doc["docname"], ENT_QUOTES, 'UTF-8') . '" required></div>
                            <div class="form-field"><label>Email</label><input type="email" name="email" value="' . htmlspecialchars($doc["docemail"], ENT_QUOTES, 'UTF-8') . '" required></div>
                            <div class="form-field"><label>Username</label><input type="text" name="usern" value="' . htmlspecialchars($doc["docusern"] ?? '', ENT_QUOTES, 'UTF-8') . '" required></div>
                            <div class="form-field"><label>Telephone</label><input type="tel" name="Tele" value="' . htmlspecialchars($doc["doctel"] ?? '', ENT_QUOTES, 'UTF-8') . '" required></div>
                            <div class="form-field"><label>Specialty</label><select name="spec">';
                    if ($specialtiesList) {
                        $specialtiesList->data_seek(0);
                        while ($sp = $specialtiesList->fetch_assoc()) {
                            $sel = ((string)$sp["id"] === (string)$doc["specialties"]) ? " selected" : "";
                            echo '<option value="' . htmlspecialchars((string)$sp["id"], ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($sp["sname"], ENT_QUOTES, 'UTF-8') . '</option>';
                        }
                    }
                    echo '</select></div>
                            <div class="form-field"><label>Password</label><input type="password" name="password" placeholder="Leave blank to keep current password"></div>
                            <div class="form-field"><label>Confirm Password</label><input type="password" name="cpassword" placeholder="Confirm New Password"></div>
                            <button type="submit" class="btn-teal" style="width:100%;justify-content:center;">Update Doctor</button>
                        </form>
                    </div></div>';
                }
            } elseif ($action === 'view' && isset($_GET["id"])) {
                $viewId = (int)$_GET["id"];
                $stmt = $database->prepare("select * from doctor where docid=?");
                $stmt->bind_param("i", $viewId);
                $stmt->execute();
                $doc = $stmt->get_result()->fetch_assoc();
                if ($doc) {
                    echo '<div class="overlay"><div class="modal-card">
                        <a href="doctors.php" class="close-btn">&times;</a>
                        <div class="no-profile-avatar" style="margin-bottom:14px;" aria-label="No profile picture">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </div>
                        <h3 style="margin:0 0 14px;font-size:20px;font-weight:800;">Doctor Details</h3>
                        <p><strong>Name:</strong> ' . htmlspecialchars($doc["docname"], ENT_QUOTES, 'UTF-8') . '</p>
                        <p><strong>Email:</strong> ' . htmlspecialchars($doc["docemail"], ENT_QUOTES, 'UTF-8') . '</p>
                        <p><strong>Telephone:</strong> ' . htmlspecialchars($doc["doctel"] ?? '', ENT_QUOTES, 'UTF-8') . '</p>
                        <a href="doctors.php" class="btn-teal">Close</a>
                    </div></div>';
                }
            } elseif ($action === 'drop' && isset($_GET["id"])) {
                $dropId = (int)$_GET["id"];
                $dropName = htmlspecialchars($_GET["name"] ?? "this doctor", ENT_QUOTES, 'UTF-8');
                echo '<div class="overlay"><div class="modal-card">
                    <a href="doctors.php" class="close-btn">&times;</a>
                    <h3 style="margin:0 0 12px;font-size:20px;font-weight:800;">Remove Doctor</h3>
                    <p style="color:var(--text-body);margin-bottom:20px;">Are you sure you want to delete <strong>' . $dropName . '</strong>?</p>
                    <div class="action-group">
                        <a href="delete-doctor.php?id=' . $dropId . '" class="btn-danger" style="padding:10px 18px;">Yes, Delete</a>
                        <a href="doctors.php" class="btn-soft" style="padding:10px 18px;">Cancel</a>
                    </div>
                </div></div>';
            }
            ?>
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
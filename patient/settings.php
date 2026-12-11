<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["user"] === "" || ($_SESSION["usertype"] ?? "") !== 'p') {
    header("location: ../login.php");
    exit();
}

$usern = $_SESSION["user"];

include("../connection.php");

$userStmt = $database->prepare("SELECT * FROM patient WHERE pusern = ? LIMIT 1");
$userStmt->bind_param("s", $usern);
$userStmt->execute();
$userfetch = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$userfetch) {
    session_destroy();
    header("location: ../login.php");
    exit();
}

$userid = (int)$userfetch["pid"];
$username = $userfetch["pname"] ?? "Patient";
$useremail = $userfetch["pemail"] ?? "";
$userpusern = $userfetch["pusern"] ?? "";
$usertel = $userfetch["ptel"] ?? "";
$useraddress = $userfetch["paddress"] ?? "";
$userdob = $userfetch["pdob"] ?? "";
$userpic = $userfetch["ppic"] ?? null;

date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');

$action = $_GET["action"] ?? "";
$errorCode = $_GET["error"] ?? "0";
$allowedErrors = ["0", "1", "2", "3", "4"];
if (!in_array($errorCode, $allowedErrors, true)) {
    $errorCode = "0";
}

$errorMessage = "";
if ($errorCode === "1") {
    $errorMessage = "An account with that email address or username already exists.";
} elseif ($errorCode === "2") {
    $errorMessage = "Password confirmation error! Please confirm your password.";
} elseif ($errorCode === "3") {
    $errorMessage = "Unable to save changes. Please check your input fields and try again.";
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
    $initials = "PT";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Mother FaCare</title>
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

        .settings-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .setting-card {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 20px;
            padding: 22px;
            box-shadow: var(--shadow-soft);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 18px;
        }
        .setting-icon {
            width: 44px; height: 44px; border-radius: 13px;
            background: var(--teal-soft); color: var(--teal-dark);
            display: grid; place-items: center; margin-bottom: 12px;
        }
        .setting-icon.sky { background: var(--sky-soft); color: #0284c7; }
        .setting-icon.danger { background: var(--danger-soft); color: var(--danger-text); }
        .setting-title { margin: 0 0 6px; font-size: 17px; font-weight: 800; color: var(--text-main); }
        .setting-desc { margin: 0; font-size: 13.5px; color: var(--text-body); line-height: 1.55; }

        .btn-soft {
            display: inline-flex; align-items: center; justify-content: center; width: fit-content;
            padding: 10px 16px; border-radius: 11px; border: none; cursor: pointer;
            background: var(--teal-soft); color: var(--teal-dark);
            font-size: 13px; font-weight: 700; text-decoration: none;
            transition: background-color 0.18s var(--ease-smooth);
        }
        .btn-soft:hover { background: rgba(13, 148, 136, 0.18); }

        .btn-danger-soft {
            display: inline-flex; align-items: center; justify-content: center; width: fit-content;
            padding: 10px 16px; border-radius: 11px; border: none; cursor: pointer;
            background: var(--danger-soft); color: var(--danger-text);
            font-size: 13px; font-weight: 700; text-decoration: none;
            transition: background-color 0.18s var(--ease-smooth);
        }
        .btn-danger-soft:hover { background: rgba(220, 38, 38, 0.16); }

        .summary-card {
            background: var(--bg-card);
            border: 1px solid var(--border-line);
            border-radius: 22px;
            padding: 24px;
            box-shadow: var(--shadow-soft);
        }
        .summary-title { margin: 0 0 16px; font-size: 18px; font-weight: 800; color: var(--text-main); }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .summary-item {
            background: var(--bg-muted); border: 1px solid var(--border-line);
            border-radius: 12px; padding: 12px 14px;
        }
        .summary-label { font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--text-subtle); }
        .summary-val { margin-top: 3px; font-size: 14px; font-weight: 700; color: var(--text-main); }

        .overlay {
            position: fixed; inset: 0; background: rgba(11, 25, 44, 0.45);
            backdrop-filter: blur(4px); display: flex; align-items: center;
            justify-content: center; padding: 20px; z-index: 50;
        }
        .modal-card {
            position: relative; width: 100%; max-width: 480px;
            background: #ffffff; border-radius: 22px; padding: 26px;
            box-shadow: var(--shadow-soft); max-height: 90vh; overflow-y: auto;
        }
        .close-btn {
            position: absolute; right: 18px; top: 14px;
            font-size: 22px; text-decoration: none; color: var(--text-subtle); font-weight: 700;
        }
        .modal-title { margin: 0 0 4px; font-size: 20px; font-weight: 800; }
        .modal-sub { margin: 0 0 18px; font-size: 12.5px; color: var(--text-subtle); }
        .error-banner {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: 12px; padding: 10px 14px; font-size: 13px;
            font-weight: 700; margin-bottom: 14px; text-align: center;
        }

        .form-field { margin-bottom: 12px; }
        .form-label { display: block; font-size: 12.5px; font-weight: 700; color: var(--text-body); margin-bottom: 5px; }
        .input-ctrl {
            width: 100%; padding: 10px 12px; border-radius: 11px;
            border: 1px solid var(--border-line); background: var(--bg-muted);
            font-size: 13.5px; color: var(--text-main); outline: none;
        }
        .input-ctrl:focus {
            background: #ffffff; border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }
        .modal-btns { display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px; flex-wrap: wrap; }
        .btn-primary-solid {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 18px; border-radius: 11px; border: none; cursor: pointer;
            background: linear-gradient(135deg, #0d9488, #0f766e);
            color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;
        }
        .btn-danger-solid {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 18px; border-radius: 11px;
            background: #dc2626; color: #ffffff;
            font-size: 13.5px; font-weight: 700; text-decoration: none;
        }

        @media (max-width: 1050px) { .settings-grid { grid-template-columns: 1fr; } }
        @media (max-width: 860px) {
            .portal-shell { flex-direction: column; }
            .portal-sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border-line); }
            .side-nav { flex-direction: row; flex-wrap: wrap; }
            .portal-main { padding: 20px 16px 36px; }
        }
        @media (max-width: 540px) { .summary-grid { grid-template-columns: 1fr; } }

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
                        <div class="brand-sub">Patient Portal</div>
                    </div>
                </a>

                <div class="profile-card">
                    <div class="avatar-ring" aria-hidden="true">
                        <?php if (!empty($userpic)): ?>
                            <img src="data:image/jpeg;base64,<?php echo base64_encode($userpic); ?>" alt="">
                        <?php else: ?>
                            <?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?>
                        <?php endif; ?>
                    </div>
                    <p class="profile-name"><?php echo htmlspecialchars(substr($username, 0, 22), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="profile-email"><?php echo htmlspecialchars(substr($useremail, 0, 26), ENT_QUOTES, 'UTF-8'); ?></p>
                    <a href="../logout.php" class="btn-logout">Log out</a>
                </div>

                <nav class="side-nav" aria-label="Patient Navigation">
                    <a href="index.php">Home</a>
                    <a href="doctors.php">All Doctors</a>
                    <a href="schedule.php">Scheduled Sessions</a>
                    <a href="appointment.php">My Bookings</a>
                    <a href="settings.php" class="active">Settings</a>
                </nav>
            </div>
        </aside>

        <main class="portal-main">
            <header class="top-header">
                <div class="header-left">
                    <a href="index.php" class="btn-back">&larr; Back</a>
                    <h1 class="page-heading">Settings</h1>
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

            <section class="settings-grid" aria-label="Account Settings Actions">
                <div class="setting-card">
                    <div>
                        <div class="setting-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </div>
                        <h2 class="setting-title">Account Settings</h2>
                        <p class="setting-desc">Update your patient profile details, email, username, telephone, address, or password.</p>
                    </div>
                    <a href="?action=edit&amp;id=<?php echo $userid; ?>&amp;error=0" class="btn-soft">Edit Account Details</a>
                </div>

                <div class="setting-card">
                    <div>
                        <div class="setting-icon sky" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </div>
                        <h2 class="setting-title">View Account Details</h2>
                        <p class="setting-desc">Inspect your registered patient profile information and active credentials.</p>
                    </div>
                    <a href="?action=view&amp;id=<?php echo $userid; ?>" class="btn-soft">View Profile</a>
                </div>

                <div class="setting-card">
                    <div>
                        <div class="setting-icon danger" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                        </div>
                        <h2 class="setting-title">Delete Account</h2>
                        <p class="setting-desc">Permanently remove your patient account and associated login access.</p>
                    </div>
                    <a href="?action=drop&amp;id=<?php echo $userid; ?>&amp;name=<?php echo urlencode($username); ?>" class="btn-danger-soft">Delete Account</a>
                </div>
            </section>

            <section class="summary-card" aria-label="Current Profile Overview">
                <h2 class="summary-title">Current Patient Profile</h2>
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-label">Full Name</div>
                        <div class="summary-val"><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Email Address</div>
                        <div class="summary-val"><?php echo htmlspecialchars($useremail, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Username</div>
                        <div class="summary-val"><?php echo htmlspecialchars($userpusern, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Telephone &amp; Date of Birth</div>
                        <div class="summary-val"><?php echo htmlspecialchars($usertel . ($userdob !== "" ? " · " . $userdob : ""), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </div>
            </section>

            <?php if ($action === "view"): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="settings.php" class="close-btn">&times;</a>
                        <h2 class="modal-title">Patient Account Details</h2>
                        <p class="modal-sub">Patient ID: P-<?php echo $userid; ?></p>

                        <div class="summary-grid" style="grid-template-columns:1fr;margin-bottom:18px;">
                            <div class="summary-item">
                                <div class="summary-label">Name</div>
                                <div class="summary-val"><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Email</div>
                                <div class="summary-val"><?php echo htmlspecialchars($useremail, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Username</div>
                                <div class="summary-val"><?php echo htmlspecialchars($userpusern, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Telephone</div>
                                <div class="summary-val"><?php echo htmlspecialchars($usertel, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Address</div>
                                <div class="summary-val"><?php echo htmlspecialchars($useraddress, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Date of Birth</div>
                                <div class="summary-val"><?php echo htmlspecialchars($userdob, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>

                        <a href="settings.php" class="btn-primary-solid" style="width:100%;">OK</a>
                    </div>
                </div>
            <?php elseif ($action === "drop"): ?>
                <div class="overlay">
                    <div class="modal-card" style="text-align:center;">
                        <a href="settings.php" class="close-btn">&times;</a>
                        <h2 class="modal-title" style="margin-bottom:10px;">Are you sure?</h2>
                        <p class="modal-sub" style="margin-bottom:20px;font-size:13.5px;color:var(--text-body);">
                            You want to permanently delete your account:<br>
                            <strong><?php echo htmlspecialchars(substr($username, 0, 40), ENT_QUOTES, 'UTF-8'); ?></strong>
                        </p>
                        <div class="modal-btns" style="justify-content:center;">
                            <a href="delete-account.php?id=<?php echo $userid; ?>" class="btn-danger-solid">Yes, Delete</a>
                            <a href="settings.php" class="btn-soft">No, Cancel</a>
                        </div>
                    </div>
                </div>
            <?php elseif ($action === "edit" && $errorCode === "4"): ?>
                <div class="overlay">
                    <div class="modal-card" style="text-align:center;">
                        <a href="settings.php" class="close-btn">&times;</a>
                        <h2 class="modal-title" style="margin-bottom:8px;">Profile Updated!</h2>
                        <p class="modal-sub" style="margin-bottom:20px;">Your patient account details have been saved.</p>
                        <a href="settings.php" class="btn-primary-solid" style="width:100%;">OK</a>
                    </div>
                </div>
            <?php elseif ($action === "edit"): ?>
                <div class="overlay">
                    <div class="modal-card">
                        <a href="settings.php" class="close-btn">&times;</a>
                        <h2 class="modal-title">Edit Patient Details</h2>
                        <p class="modal-sub">Patient ID: <?php echo $userid; ?> (Auto Generated)</p>

                        <?php if ($errorMessage !== ""): ?>
                            <div class="error-banner"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>

                        <form action="edit-user.php" method="POST">
                            <input type="hidden" name="id00" value="<?php echo $userid; ?>">

                            <div class="form-field">
                                <label for="edit-email" class="form-label">Email</label>
                                <input id="edit-email" type="email" name="email" class="input-ctrl" value="<?php echo htmlspecialchars($useremail, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-name" class="form-label">Name</label>
                                <input id="edit-name" type="text" name="name" class="input-ctrl" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-usern" class="form-label">Username</label>
                                <input id="edit-usern" type="text" name="usern" class="input-ctrl" value="<?php echo htmlspecialchars($userpusern, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-tele" class="form-label">Telephone</label>
                                <input id="edit-tele" type="tel" name="Tele" class="input-ctrl" value="<?php echo htmlspecialchars($usertel, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-address" class="form-label">Address</label>
                                <input id="edit-address" type="text" name="address" class="input-ctrl" value="<?php echo htmlspecialchars($useraddress, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-dob" class="form-label">Date of Birth</label>
                                <input id="edit-dob" type="date" name="dob" class="input-ctrl" value="<?php echo htmlspecialchars($userdob, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-pass" class="form-label">Password</label>
                                <input id="edit-pass" type="password" name="password" class="input-ctrl" placeholder="Define a Password" required>
                            </div>

                            <div class="form-field">
                                <label for="edit-cpass" class="form-label">Confirm Password</label>
                                <input id="edit-cpass" type="password" name="cpassword" class="input-ctrl" placeholder="Confirm Password" required>
                            </div>

                            <div class="modal-btns">
                                <a href="settings.php" class="btn-soft">Cancel</a>
                                <button type="submit" class="btn-primary-solid">Save Changes</button>
                            </div>
                        </form>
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
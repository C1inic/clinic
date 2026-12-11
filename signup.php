<?php
session_start();

unset($_SESSION["personal"]);

$_SESSION["user"] = "";
$_SESSION["usertype"] = "";

date_default_timezone_set('Asia/Kolkata');
$date = date('Y-m-d');

$_SESSION["date"] = $date;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION["personal"] = array(
        'fname' => $_POST['fname'],
        'lname' => $_POST['lname'],
        'address' => $_POST['address'],
        'usern' => $_POST['usern'],
        'dob' => $_POST['dob']
    );

    header("Location: create-account.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/animations.css">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/signup.css">
    <link rel="icon" type="image/webp" href="img/site-logo.webp">
    <title>Sign Up | Mother FaCare</title>
    <style>
        :root {
            --hospital-primary: #0f766e;
            --hospital-primary-dark: #115e59;
            --hospital-accent: #0284c7;
            --hospital-surface: #ffffff;
            --hospital-bg: #ffffff;
            --hospital-soft: #f8fafc;
            --hospital-text: #0d0c22;
            --hospital-muted: #525866;
            --hospital-border: rgba(13, 12, 34, 0.11);
            --ease-smooth: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html {
            scroll-behavior: smooth;
            background-color: #ffffff !important;
            background-image: none !important;
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #ffffff !important;
            background-image: none !important;
            color: var(--hospital-text);
            opacity: 0;
            transition: opacity 0.35s var(--ease-smooth);
        }

        body.page-ready {
            opacity: 1;
        }

        body.page-leaving {
            opacity: 0;
            transition: opacity 0.22s ease-in;
        }

        .auth-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: #ffffff !important;
            background-image: none !important;
        }

        .clinic-nav {
            position: sticky;
            top: 0;
            z-index: 20;
            width: 100%;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(13, 12, 34, 0.06);
        }

        .clinic-nav-inner {
            max-width: 1240px;
            margin: 0 auto;
            padding: 16px 28px;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand-group {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .brand-badge {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--hospital-primary), var(--hospital-accent));
            color: #ffffff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 18px;
            transition: transform 0.25s var(--ease-smooth);
        }

        .brand-group:hover .brand-badge {
            transform: scale(1.05);
        }

        .edoc-logo {
            font-size: 20px;
            font-weight: 800;
            color: var(--hospital-text);
            letter-spacing: -0.02em;
        }

        .edoc-logo-sub {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--hospital-muted);
            padding-left: 8px;
            border-left: 1px solid rgba(13, 12, 34, 0.16);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-ghost-btn,
        .nav-solid-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition:
                transform 0.2s var(--ease-smooth),
                background-color 0.22s var(--ease-smooth),
                box-shadow 0.22s var(--ease-smooth);
        }

        .nav-ghost-btn {
            color: var(--hospital-text);
            background: transparent;
        }

        .nav-ghost-btn:hover {
            background: rgba(13, 12, 34, 0.05);
            transform: translateY(-1px);
        }

        .nav-solid-btn {
            color: #ffffff;
            background: var(--hospital-text);
        }

        .nav-solid-btn:hover {
            background: var(--hospital-primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -6px rgba(15, 118, 110, 0.45);
        }

        .auth-main {
            flex: 1;
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            padding: 36px 28px 48px;
            box-sizing: border-box;
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            gap: 40px;
            align-items: start;
            animation: transitionIn-Y-bottom 0.55s var(--ease-smooth) both;
        }

        .auth-aside {
            background: linear-gradient(155deg, rgba(220, 243, 200, 0.55), rgba(212, 238, 242, 0.75));
            border: 1px solid var(--hospital-border);
            border-radius: 24px;
            padding: 32px 28px;
        }

        .step-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(15, 118, 110, 0.14);
            color: var(--hospital-primary-dark);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .auth-aside h2 {
            margin: 0 0 12px;
            font-size: 28px;
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: -0.025em;
        }

        .auth-aside p {
            margin: 0 0 20px;
            font-size: 14.5px;
            line-height: 1.6;
            color: var(--hospital-muted);
        }

        .aside-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 14px;
            color: var(--hospital-text);
        }

        .aside-list li {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .aside-check {
            color: var(--hospital-primary);
            font-weight: 700;
        }

        .auth-card {
            background: var(--hospital-surface);
            border: 1px solid var(--hospital-border);
            border-radius: 24px;
            padding: 36px 34px;
            box-shadow: 0 18px 40px -22px rgba(13, 12, 34, 0.14);
        }

        .header-text {
            margin: 0 0 6px;
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--hospital-text);
        }

        .sub-text {
            margin: 0 0 24px;
            font-size: 14.5px;
            color: var(--hospital-muted);
        }

        .field-row-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .field-group {
            margin-bottom: 16px;
            text-align: left;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--hospital-text);
        }

        .input-txt {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--hospital-border);
            background: var(--hospital-soft);
            color: var(--hospital-text);
            font-size: 14.5px;
            outline: none;
            transition:
                border-color 0.2s var(--ease-smooth),
                background-color 0.2s var(--ease-smooth),
                box-shadow 0.2s var(--ease-smooth);
        }

        .input-txt:focus {
            background: #ffffff;
            border-color: var(--hospital-primary);
            box-shadow: 0 0 0 4px rgba(15, 118, 110, 0.12);
        }

        .btn-row {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: 12px;
            margin-top: 22px;
        }

        .btn-reset,
        .btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 13px 20px;
            border-radius: 999px;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition:
                transform 0.2s var(--ease-smooth),
                background-color 0.22s var(--ease-smooth),
                box-shadow 0.22s var(--ease-smooth);
        }

        .btn-reset {
            background: #f1f5f9;
            color: var(--hospital-text);
            border: 1px solid var(--hospital-border);
        }

        .btn-reset:hover {
            background: #e2e8f0;
            transform: translateY(-1px);
        }

        .btn-submit {
            background: var(--hospital-text);
            color: #ffffff;
        }

        .btn-submit:hover {
            background: var(--hospital-primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 10px 20px -8px rgba(15, 118, 110, 0.5);
        }

        .btn-reset:active,
        .btn-submit:active,
        .nav-ghost-btn:active,
        .nav-solid-btn:active {
            transform: scale(0.97);
        }

        .auth-footer-link {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid rgba(13, 12, 34, 0.07);
            text-align: center;
            font-size: 14px;
            color: var(--hospital-muted);
        }

        .hover-link1 {
            color: var(--hospital-primary-dark);
            font-weight: 700;
            text-decoration: none;
            transition: opacity 0.2s var(--ease-smooth);
        }

        .hover-link1:hover {
            opacity: 0.78;
        }

        @media (max-width: 900px) {
            .auth-main {
                grid-template-columns: 1fr;
                gap: 24px;
            }
        }

        @media (max-width: 600px) {
            .clinic-nav-inner,
            .auth-main {
                padding-left: 16px;
                padding-right: 16px;
            }

            .edoc-logo-sub {
                display: none;
            }

            .auth-card {
                padding: 26px 20px;
            }

            .field-row-2,
            .btn-row {
                grid-template-columns: 1fr;
            }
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
    <script>
        window.addEventListener('pageshow', function () {
            var form = document.getElementById('signupForm');
            if (form) {
                form.reset();
            }
        });
    </script>
</head>
<body>
    <script>
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>

    <div class="auth-page">
        <header class="clinic-nav">
            <div class="clinic-nav-inner">
                <a href="index.html" class="brand-group smooth-nav">
                    <img src="img/site-logo.webp" alt="Mother FaCare logo" class="brand-badge">
                    <span>
                        <span class="edoc-logo">Signup</span>
                        <span class="edoc-logo-sub">Mother FaCare</span>
                    </span>
                </a>

                <nav class="nav-actions" aria-label="Authentication Navigation">
                    <a href="index.html" class="nav-ghost-btn smooth-nav">Home</a>
                    <a href="login.php" class="nav-solid-btn smooth-nav">Log in</a>
                </nav>
            </div>
        </header>

        <main class="auth-main">
            <aside class="auth-aside" aria-label="Registration Information">
                <span class="step-badge">Step 1 of 2 • Personal Details</span>
                <h2>Start your patient profile at Mother FaCare</h2>
                <p>Enter your basic details first, then set up your login email, contact number, and password on the next step.</p>
                <ul class="aside-list">
                    <li><span class="aside-check">&#10003;</span> Free online doctor channeling access</li>
                    <li><span class="aside-check">&#10003;</span> Quick appointment scheduling</li>
                    <li><span class="aside-check">&#10003;</span> Easy sign-in across clinic visits</li>
                </ul>
            </aside>

            <section class="auth-card" aria-labelledby="signup-title">
                <h1 id="signup-title" class="header-text">Let's Get Started</h1>
                <p class="sub-text">Add your personal details to continue</p>

                <form id="signupForm" action="" method="POST" autocomplete="off">
                    <div class="field-row-2">
                        <div class="field-group">
                            <label for="fname" class="form-label">First Name</label>
                            <input type="text" id="fname" name="fname" class="input-txt" placeholder="First Name" required>
                        </div>
                        <div class="field-group">
                            <label for="lname" class="form-label">Last Name</label>
                            <input type="text" id="lname" name="lname" class="input-txt" placeholder="Last Name" required>
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" id="address" name="address" class="input-txt" placeholder="Street, City / Municipality" required>
                    </div>

                    <div class="field-group">
                        <label for="usern" class="form-label">Username</label>
                        <input type="text" id="usern" name="usern" class="input-txt" placeholder="Choose a username" required>
                    </div>

                    <div class="field-group">
                        <label for="dob" class="form-label">Date of Birth</label>
                        <input type="date" id="dob" name="dob" class="input-txt" required>
                    </div>

                    <div class="btn-row">
                        <input type="reset" value="Reset" class="btn-reset">
                        <input type="submit" value="Next" class="btn-submit">
                    </div>
                </form>

                <div class="auth-footer-link">
                    <span>Already have an account? </span>
                    <a href="login.php" class="hover-link1 smooth-nav">Login</a>
                </div>
            </section>
        </main>
    </div>

    <script>
        function revealPage() {
            document.body.classList.remove('page-leaving');
            requestAnimationFrame(() => {
                document.body.classList.add('page-ready');
            });
        }

        revealPage();
        window.addEventListener('pageshow', revealPage);

        document.querySelectorAll('a.smooth-nav[href]').forEach((link) => {
            link.addEventListener('click', (event) => {
                const href = link.getAttribute('href');
                if (
                    !href ||
                    href.startsWith('#') ||
                    link.target === '_blank' ||
                    event.metaKey ||
                    event.ctrlKey ||
                    event.shiftKey ||
                    event.altKey
                ) {
                    return;
                }

                event.preventDefault();
                document.body.classList.add('page-leaving');
                setTimeout(() => {
                    window.location.href = href;
                }, 200);
            });
        });
    </script>
</body>
</html>
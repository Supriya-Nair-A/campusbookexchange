<?php
session_start();

$dbHost = "127.0.0.1";
$dbName = "campus_book_db";
$dbUser = "root";
$dbPass = "";

$isSubmitted = false;
$errorMessage = "";
$reqCode = "";
$title = "";
$dept = "";
$phone = "";
$passcode = "1234";

if (isset($_GET['title']) && isset($_GET['phone']) && !empty(trim($_GET['title'])) && !empty(trim($_GET['phone']))) {
    $title    = trim($_GET['title']);
    $dept     = trim($_GET['dept'] ?? 'Computer Science');
    $phone    = trim($_GET['phone']);
    $passcode = trim($_GET['passcode'] ?? '1234');
    if (empty($passcode)) {
        $passcode = '1234';
    }

    if ($dept === 'CS') {
        $dept = 'Computer Science';
    } elseif ($dept === 'EC') {
        $dept = 'Electronics';
    } elseif ($dept === 'ME') {
        $dept = 'Mechanical';
    } elseif ($dept === 'CE') {
        $dept = 'Civil';
    }

    if (strlen($title) < 2) {
        $errorMessage = "Please enter a valid book title.";
    } elseif (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $errorMessage = "Please enter a valid 10-digit Indian mobile number (e.g., 9876543210).";
    } else {
        $reqCode = "REQ-" . rand(1000, 9999);
        $pdo = null;
        $ports = [3308, 3306];

        foreach ($ports as $port) {
            try {
                $pdo = new PDO("mysql:host=$dbHost;port=$port;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);
                break;
            } catch (PDOException $e) {
            }
        }

        if (!$pdo) {
            $errorMessage = "Database connection failed. Ensure MySQL is running on port 3308 or 3306.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO books (book_code, title, author, department, price, seller_name, contact_phone, passcode, status, listing_type)
                    VALUES (:code, :title, 'Requested by Student', :dept, 0.00, 'Student Requester', :phone, :passcode, 'AVAILABLE', 'REQUEST')
                ");
                $stmt->execute([
                    ':code'     => $reqCode,
                    ':title'    => $title,
                    ':dept'     => $dept,
                    ':phone'    => $phone,
                    ':passcode' => $passcode
                ]);

                $_SESSION['last_requester_phone'] = $phone;
                $_SESSION['last_requester_dept']  = $dept;
                $_SESSION['last_request_code']    = $reqCode;
                $_SESSION['last_request_title']   = $title;
                $_SESSION['requests_count']       = ($_SESSION['requests_count'] ?? 0) + 1;

                if (empty($_SESSION['last_seller_phone'])) {
                    $_SESSION['last_seller_phone'] = $phone;
                }

                $isSubmitted = true;
            } catch (PDOException $e) {
                $errorMessage = "Database error: " . $e->getMessage();
            }
        }
    }
}

$savedPhone = $_SESSION['last_requester_phone'] ?? ($_SESSION['last_seller_phone'] ?? '');
$savedDept = $_SESSION['last_requester_dept'] ?? '';
$sessionRequestsCount = $_SESSION['requests_count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ask for a Book | Campus Book Exchange</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --emerald-600: #059669;
            --emerald-700: #047857;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-900: #0f172a;
            --radius-md: 10px;
            --radius-lg: 16px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        body {
            background-color: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(79, 70, 229, 0.25) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.2) 0px, transparent 50%),
                linear-gradient(rgba(15, 23, 42, 0.88), rgba(15, 23, 42, 0.94)),
                url('../images/bookshelf.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
            color: var(--slate-900);
        }

        .portal-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 580px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-header {
            padding: 28px 32px 20px;
            background: #ffffff;
            border-bottom: 1px solid var(--slate-100);
        }

        .header-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }

        .btn-portal-switch {
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
            text-decoration: none;
            padding: 4px 10px;
            background: var(--slate-100);
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.15s;
        }

        .btn-portal-switch:hover {
            background: var(--slate-200);
            color: var(--slate-900);
        }

        .portal-tabs {
            display: flex;
            background: var(--slate-100);
            padding: 4px;
            border-radius: var(--radius-md);
            margin-bottom: 18px;
            gap: 4px;
        }

        .portal-tab {
            flex: 1;
            text-align: center;
            padding: 9px 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border-radius: 8px;
            color: var(--slate-600);
            transition: all 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .portal-tab.active {
            background: #ffffff;
            color: var(--emerald-700);
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            border: 1px solid #a7f3d0;
        }

        .portal-tab:hover:not(.active) {
            color: var(--slate-900);
        }

        h2 {
            margin: 0;
            color: var(--slate-900);
            font-size: 23px;
            font-weight: 800;
            letter-spacing: -0.025em;
        }

        .card-desc {
            margin-top: 6px;
            color: var(--slate-600);
            font-size: 13.5px;
            line-height: 1.5;
        }

        .card-body {
            padding: 28px 32px 32px;
        }

        .section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--slate-400);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-label::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--slate-200);
        }

        .session-banner {
            margin-bottom: 16px;
            font-size: 12.5px;
            font-weight: 600;
            color: #065f46;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 10px 14px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--slate-700);
            margin-bottom: 6px;
        }

        .req {
            color: #ef4444;
            font-weight: 700;
        }

        input[type="text"],
        input[type="tel"],
        input[type="password"],
        select {
            width: 100%;
            height: 42px;
            padding: 0 14px;
            font-size: 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-300);
            background: #ffffff;
            color: var(--slate-900);
            outline: none;
            transition: all 0.15s;
        }

        input:focus, select:focus {
            border-color: var(--emerald-600);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.12);
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .btn-submit {
            width: 100%;
            height: 46px;
            background: var(--emerald-600);
            color: white;
            font-size: 14px;
            font-weight: 700;
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.15s;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.25);
        }

        .btn-submit:hover {
            background: var(--emerald-700);
            box-shadow: 0 6px 8px -1px rgba(5, 150, 105, 0.35);
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .success-box {
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: var(--radius-md);
            padding: 24px;
            text-align: center;
            margin-bottom: 24px;
        }

        .success-icon {
            width: 52px;
            height: 52px;
            background: #10b981;
            color: white;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
        }

        .receipt-table {
            width: 100%;
            text-align: left;
            margin-top: 18px;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #bbf7d0;
        }

        .receipt-table td {
            padding: 10px 14px;
            font-size: 13.5px;
            border-bottom: 1px solid #f0fdf4;
        }

        .receipt-table tr:last-child td {
            border-bottom: none;
        }

        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn-action {
            flex: 1;
            padding: 11px 16px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.15s;
        }

        .btn-action-primary {
            background: var(--primary);
            color: white;
        }

        .btn-action-primary:hover {
            background: var(--primary-hover);
        }

        .btn-action-outline {
            background: white;
            color: var(--slate-700);
            border: 1px solid var(--slate-300);
        }

        .btn-action-outline:hover {
            background: var(--slate-50);
            color: var(--slate-900);
        }
    </style>
</head>
<body>

<div class="portal-card">
    <header class="card-header">
        <div class="header-nav">
            <a href="../index.html" class="brand-badge">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Portal Home
            </a>
            <a href="http://localhost:8080/admin-portal/catalog.jsp" class="btn-portal-switch">
                Admin Portal
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>

        <div class="portal-tabs">
            <a href="index.php" class="portal-tab">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Sell a Book
            </a>
            <a href="ask_book.php" class="portal-tab active">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Ask for a Book
            </a>
        </div>

        <h2>Ask for a Textbook</h2>
        <p class="card-desc">Need a course book? Post your request so campus peers with the textbook can view your contact details and reach out.</p>
    </header>

    <main class="card-body">
        <?php if (!empty($errorMessage)): ?>
            <div class="alert-error">
                <strong>Error:</strong> <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($isSubmitted): ?>
            <div class="success-box">
                <div class="success-icon">
                    <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h3 style="color: #065f46; font-size: 19px; font-weight: 800;">Book Request Published!</h3>
                <p style="color: #047857; font-size: 13.5px; margin-top: 4px; line-height: 1.5;">
                    Your request is now visible on the campus ledger. Fellow students can see your phone number and contact you.
                </p>

                <table class="receipt-table">
                    <tr>
                        <td style="color: var(--slate-600); width: 40%;">Reference Code</td>
                        <td style="font-weight: 800; color: #047857; font-family: ui-monospace, monospace;"><?= htmlspecialchars($reqCode) ?></td>
                    </tr>
                    <tr>
                        <td style="color: var(--slate-600);">Book Title</td>
                        <td style="font-weight: 700; color: var(--slate-900);"><?= htmlspecialchars($title) ?></td>
                    </tr>
                    <tr>
                        <td style="color: var(--slate-600);">Department</td>
                        <td style="font-weight: 600; color: var(--slate-900);"><?= htmlspecialchars($dept) ?></td>
                    </tr>
                    <tr>
                        <td style="color: var(--slate-600);">Contact Phone</td>
                        <td style="font-weight: 700; color: var(--slate-900); font-family: ui-monospace, monospace;"><?= htmlspecialchars($phone) ?></td>
                    </tr>
                    <tr>
                        <td style="color: var(--slate-600);">Session Status</td>
                        <td style="font-weight: 700; color: #047857;">Active (<?= $sessionRequestsCount ?> request(s) this session)</td>
                    </tr>
                </table>

                <div class="btn-group">
                    <a href="http://localhost:8080/admin-portal/catalog.jsp" class="btn-action btn-action-primary">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        View in Admin Catalog
                    </a>
                    <a href="ask_book.php" class="btn-action btn-action-outline">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Ask Another Book
                    </a>
                </div>
            </div>

        <?php else: ?>

            <form id="askForm" action="ask_book.php" method="GET">
                <div class="section-label">Book Request Details</div>

                <div class="form-group">
                    <label for="title">Book Title Needed <span class="req">*</span></label>
                    <input type="text" id="title" name="title" placeholder="e.g. Computer Networks: A Systems Approach" required autofocus>
                </div>

                <div class="form-group">
                    <label for="dept">Department <span class="req">*</span></label>
                    <select id="dept" name="dept" required>
                        <option value="Computer Science" <?= ($savedDept === 'Computer Science' || $savedDept === 'CS') ? 'selected' : '' ?>>Computer Science &amp; Engineering</option>
                        <option value="Electronics" <?= ($savedDept === 'Electronics' || $savedDept === 'EC') ? 'selected' : '' ?>>Electronics &amp; Communication</option>
                        <option value="Mechanical" <?= ($savedDept === 'Mechanical' || $savedDept === 'ME') ? 'selected' : '' ?>>Mechanical Engineering</option>
                        <option value="Civil" <?= ($savedDept === 'Civil' || $savedDept === 'CE') ? 'selected' : '' ?>>Civil Engineering</option>
                        <option value="General" <?= ($savedDept === 'General') ? 'selected' : '' ?>>Other / Basic Sciences</option>
                    </select>
                </div>

                <div class="section-label" style="margin-top: 24px;">Requester Contact Info</div>

                <?php if (!empty($savedPhone)): ?>
                    <div class="session-banner">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Session Active: Contact phone pre-filled from your current session (<?= $sessionRequestsCount ?> request(s) placed)</span>
                    </div>
                <?php endif; ?>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="phone">Your Phone Number <span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" placeholder="10-digit Mobile" pattern="[6-9][0-9]{9}" maxlength="10" value="<?= htmlspecialchars($savedPhone) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="passcode">4-Digit PIN <span style="font-weight: 400; color: var(--slate-400);">(for Book Received)</span></label>
                        <input type="password" id="passcode" name="passcode" placeholder="Default: 1234" maxlength="10" value="1234">
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                    </svg>
                    Submit Book Request
                </button>
            </form>

        <?php endif; ?>
    </main>
</div>

</body>
</html>

<?php
session_start();

$dbHost = "127.0.0.1";
$dbName = "campus_book_db";
$dbUser = "root";
$dbPass = "";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit();
}

$title       = trim($_POST['title'] ?? '');
$author      = trim($_POST['author'] ?? '');
$dept        = trim($_POST['dept'] ?? '');
$price       = floatval($_POST['price'] ?? 0.0);
$sellerName  = trim($_POST['seller_name'] ?? '');
$sellerPhone = trim($_POST['seller_phone'] ?? '');
$passcode    = trim($_POST['passcode'] ?? '1234');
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

if (empty($title) || empty($author) || empty($dept) || empty($sellerName) || !preg_match('/^[6-9]\d{9}$/', $sellerPhone) || $price < 0) {
    die("Error: Invalid form parameters provided.");
}

$bookCode = "BK-" . rand(2000, 9999);

$pdo = null;
$ports = [3308, 3306];
$lastError = null;

foreach ($ports as $port) {
    try {
        $pdo = new PDO("mysql:host=$dbHost;port=$port;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        break;
    } catch (PDOException $e) {
        $lastError = $e->getMessage();
    }
}

if (!$pdo) {
    die("Database transaction failed: " . $lastError);
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO books (book_code, title, author, department, price, seller_name, contact_phone, passcode, status, listing_type)
        VALUES (:code, :title, :author, :dept, :price, :s_name, :s_phone, :passcode, 'AVAILABLE', 'SELL')
    ");
    $stmt->execute([
        ':code'     => $bookCode,
        ':title'    => $title,
        ':author'   => $author,
        ':dept'     => $dept,
        ':price'    => $price,
        ':s_name'   => $sellerName,
        ':s_phone'  => $sellerPhone,
        ':passcode' => $passcode
    ]);

    $_SESSION['books_posted_count'] = ($_SESSION['books_posted_count'] ?? 0) + 1;
    $_SESSION['last_seller_name']   = $sellerName;
    $_SESSION['last_seller_phone']  = $sellerPhone;
    $_SESSION['last_book_code']     = $bookCode;
    $_SESSION['last_book_title']    = $title;

} catch (PDOException $e) {
    die("Database transaction failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listing Published | Campus Book Exchange</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-500: #64748b;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --slate-900: #0f172a;
            --emerald-50: #ecfdf5;
            --emerald-500: #10b981;
            --radius-xl: 20px;
            --radius-md: 10px;
            --shadow-card: 0 20px 25px -5px rgb(0 0 0 / 0.2), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #1a1715;
            background-image: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.60)), url('../images/bookshelf.jpg');
            background-size: cover;
            background-position: center center;
            background-attachment: fixed;
            background-repeat: no-repeat;
            margin: 0;
            padding: 40px 20px;
            color: var(--slate-900);
            -webkit-font-smoothing: antialiased;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .receipt-card {
            width: 100%;
            max-width: 500px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: var(--radius-xl);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: var(--shadow-card);
            padding: 36px 32px;
            text-align: center;
            animation: fadeInScale 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInScale {
            from { transform: scale(0.97) translateY(10px); opacity: 0; }
            to { transform: scale(1) translateY(0); opacity: 1; }
        }

        .icon-circle {
            width: 60px;
            height: 60px;
            background: #dcfce7;
            color: #16a34a;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.2);
        }

        h2 {
            margin: 0 0 6px 0;
            color: var(--slate-900);
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        p.receipt-sub {
            color: var(--slate-500);
            font-size: 13.5px;
            margin: 0 0 24px 0;
            line-height: 1.5;
        }

        .receipt-table-box {
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            overflow: hidden;
            margin-bottom: 24px;
            text-align: left;
            background: #ffffff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--slate-100);
        }

        tr:last-child td {
            border-bottom: none;
        }

        td.th-label {
            color: var(--slate-500);
            font-weight: 600;
            width: 38%;
            background: #fafbfc;
        }

        td.th-val {
            font-weight: 700;
            color: var(--slate-900);
        }

        .code-tag {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: var(--slate-100);
            color: var(--slate-800);
            padding: 2px 8px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 13px;
            border: 1px solid var(--slate-200);
        }

        .price-highlight {
            color: var(--primary);
            font-weight: 800;
            font-size: 15px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--emerald-50);
            color: #065f46;
            padding: 3px 9px;
            border-radius: 12px;
            font-size: 11.5px;
            font-weight: 700;
            border: 1px solid #a7f3d0;
        }

        .status-dot {
            width: 6px;
            height: 6px;
            background: var(--emerald-500);
            border-radius: 50%;
        }

        .actions-col {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn-view-ledger {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: var(--radius-md);
            font-size: 14.5px;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            transition: all 0.2s;
        }

        .btn-view-ledger:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
        }

        .btn-post-more {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            background: #ffffff;
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            text-decoration: none;
            padding: 11px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            transition: all 0.15s;
        }

        .btn-post-more:hover {
            background: var(--slate-50);
            border-color: var(--slate-300);
            color: var(--slate-900);
        }

        .btn-check-site {
            background: none;
            border: none;
            color: var(--slate-600);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            font-family: inherit;
        }

        .btn-check-site:hover {
            color: var(--slate-900);
        }
    </style>
</head>
<body>
<div class="receipt-card">
    <div class="icon-circle">
        <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
    </div>
    <h2>Listing Published!</h2>
    <p class="receipt-sub">Your book is now live in the campus ledger. Other students can view and enquire about it directly.</p>

    <div class="receipt-table-box">
        <table>
            <tr>
                <td class="th-label">Reference Code</td>
                <td class="th-val"><span class="code-tag"><?= htmlspecialchars($bookCode) ?></span></td>
            </tr>
            <tr>
                <td class="th-label">Book Title</td>
                <td class="th-val"><?= htmlspecialchars($title) ?></td>
            </tr>
            <tr>
                <td class="th-label">Author(s)</td>
                <td class="th-val"><?= htmlspecialchars($author) ?></td>
            </tr>
            <tr>
                <td class="th-label">Department</td>
                <td class="th-val"><?= htmlspecialchars($dept) ?></td>
            </tr>
            <tr>
                <td class="th-label">Price</td>
                <td class="th-val price-highlight"><?= $price == 0 ? "FREE" : "&#8377;" . number_format($price, 2) ?></td>
            </tr>
            <tr>
                <td class="th-label">Contact Phone</td>
                <td class="th-val"><?= htmlspecialchars($sellerPhone) ?></td>
            </tr>
            <tr>
                <td class="th-label">Seller Passcode</td>
                <td class="th-val">
                    <span class="code-tag" style="background: #eef2ff; color: #4f46e5; border-color: #c7d2fe;">
                        <?= htmlspecialchars($passcode) ?>
                    </span>
                    <span style="font-size: 11.5px; color: var(--slate-500); margin-left: 6px;">(Keep safe to mark as Sold)</span>
                </td>
            </tr>
            <tr>
                <td class="th-label">Status</td>
                <td class="th-val">
                    <span class="status-badge">
                        <span class="status-dot"></span>
                        AVAILABLE
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="actions-col">
        <a href="http://localhost:8080/admin-portal/catalog.jsp" class="btn-view-ledger">
            <span>View in Admin Portal</span>
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
            </svg>
        </a>
        <a href="index.php" class="btn-post-more">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Post Another Book</span>
        </a>
        <button type="button" class="btn-check-site" onclick="showReceiptEnquiry()">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Website &amp; Listing Info
        </button>
    </div>
</div>

<script>
    function showReceiptEnquiry() {
        const title = document.title;
        alert("Website: " + title + "\n\nReference: <?= htmlspecialchars($bookCode) ?>\nTitle: <?= htmlspecialchars($title) ?>\nPasscode: <?= htmlspecialchars($passcode) ?>\n\nYour book has been successfully saved to the Campus Book Exchange inventory.");
    }
</script>
</body>
</html>
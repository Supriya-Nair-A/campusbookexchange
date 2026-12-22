<?php
session_start();

$lastSellerName   = $_SESSION['last_seller_name'] ?? '';
$lastSellerPhone  = $_SESSION['last_seller_phone'] ?? ($_SESSION['last_requester_phone'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Textbook | Campus Book Exchange</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --primary-glow: rgba(79, 70, 229, 0.2);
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

        .post-card {
            width: 100%;
            max-width: 520px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: var(--radius-xl);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: var(--shadow-card);
            overflow: hidden;
            animation: fadeInScale 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInScale {
            from { transform: scale(0.97) translateY(10px); opacity: 0; }
            to { transform: scale(1) translateY(0); opacity: 1; }
        }

        .card-header {
            padding: 28px 32px 20px 32px;
            border-bottom: 1px solid var(--slate-200);
            background: #ffffff;
        }

        .header-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--primary);
            background: #eef2ff;
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid #c7d2fe;
            text-decoration: none;
        }

        .btn-portal-switch {
            color: var(--slate-700);
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 8px;
            background: var(--slate-100);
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
            color: var(--primary);
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            border: 1px solid var(--slate-200);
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

        p.card-desc {
            margin: 6px 0 0 0;
            color: var(--slate-500);
            font-size: 13.5px;
            line-height: 1.5;
        }

        .card-body {
            padding: 24px 32px 32px 32px;
        }

        .section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--slate-400);
            margin: 18px 0 12px 0;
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

        .section-label:first-child {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 6px;
            color: var(--slate-700);
        }

        label .req {
            color: #ef4444;
            font-weight: bold;
        }

        input[type="text"], input[type="tel"], input[type="password"], input[type="number"], select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--slate-300);
            border-radius: var(--radius-md);
            box-sizing: border-box;
            font-size: 14px;
            font-family: inherit;
            color: var(--slate-900);
            background: #ffffff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow);
        }

        .input-phone-group {
            display: flex;
            align-items: center;
        }

        .input-addon {
            padding: 10px 14px;
            background: var(--slate-100);
            border: 1px solid var(--slate-300);
            border-right: none;
            border-top-left-radius: var(--radius-md);
            border-bottom-left-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            color: var(--slate-600);
        }

        .input-phone-group input {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        .free-toggle-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            padding: 10px 14px;
            border-radius: var(--radius-md);
            margin-top: 8px;
            cursor: pointer;
            transition: all 0.15s;
        }

        .free-toggle-card:hover {
            background: #f1f5f9;
            border-color: var(--slate-300);
        }

        .free-toggle-card input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .free-label-text {
            font-size: 13px;
            font-weight: 600;
            color: var(--slate-700);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .error-banner {
            color: #e11d48;
            font-size: 12.5px;
            display: none;
            margin-top: 6px;
            font-weight: 600;
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: #ffffff;
            border: none;
            padding: 13px;
            border-radius: var(--radius-md);
            font-size: 14.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.28);
            transition: all 0.2s;
            margin-top: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #4338ca, #4f46e5);
            box-shadow: 0 6px 18px rgba(79, 70, 229, 0.38);
            transform: translateY(-1px);
        }

        .btn-info-prompt {
            width: 100%;
            background: #ffffff;
            color: var(--slate-600);
            border: 1px solid var(--slate-200);
            padding: 10px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-info-prompt:hover {
            background: var(--slate-50);
            color: var(--slate-900);
            border-color: var(--slate-300);
        }
    </style>
</head>
<body>
<div class="post-card">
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
            <a href="index.php" class="portal-tab active">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Sell a Book
            </a>
            <a href="ask_book.php" class="portal-tab">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Ask for a Book
            </a>
        </div>

        <h2>Post a Textbook</h2>
        <p class="card-desc">List your textbook on the campus ledger for fellow students to purchase or claim.</p>
    </header>

    <main class="card-body">
        <form id="bookForm" action="sell_book.php" method="POST">
            <div class="section-label">Book Information</div>

            <div class="form-group">
                <label for="title">Book Title <span class="req">*</span></label>
                <input type="text" id="title" name="title" placeholder="e.g. Operating System Concepts" required>
            </div>

            <div class="form-group">
                <label for="author">Author(s) <span class="req">*</span></label>
                <input type="text" id="author" name="author" placeholder="e.g. Abraham Silberschatz, Peter Galvin" required>
            </div>

            <div class="form-group">
                <label for="dept">Department <span class="req">*</span></label>
                <select id="dept" name="dept" required>
                    <option value="">-- Choose Academic Department --</option>
                    <option value="Computer Science">Computer Science</option>
                    <option value="Electronics">Electronics</option>
                    <option value="Mechanical">Mechanical</option>
                    <option value="Civil">Civil</option>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Price (&#8377;) <span class="req">*</span></label>
                <input type="number" id="price" name="price" min="0" step="1" value="250" required>
                <div class="free-toggle-card" onclick="document.getElementById('freeCheck').click();">
                    <span class="free-label-text">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                        </svg>
                        Give away for free (&#8377;0)
                    </span>
                    <input type="checkbox" id="freeCheck" onclick="event.stopPropagation();">
                </div>
            </div>

            <div class="section-label">Seller Contact &amp; Security</div>
            <?php if (!empty($lastSellerName)): ?>
                <div style="margin-bottom: 14px; font-size: 12px; font-weight: 600; color: #065f46; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 8px 12px; border-radius: 8px; display: flex; align-items: center; gap: 6px;">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>Session Active: Contact info pre-filled for <strong><?= htmlspecialchars($lastSellerName) ?></strong></span>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="seller_name">Your Name <span class="req">*</span></label>
                <input type="text" id="seller_name" name="seller_name" placeholder="Full name" value="<?= htmlspecialchars($lastSellerName) ?>" required>
            </div>

            <div class="form-group">
                <label for="seller_phone">Mobile Number (10 Digits) <span class="req">*</span></label>
                <div class="input-phone-group">
                    <span class="input-addon">+91</span>
                    <input type="tel" id="seller_phone" name="seller_phone" placeholder="9876543210" maxlength="10" pattern="^[6-9]\d{9}$" value="<?= htmlspecialchars($lastSellerPhone) ?>" required>
                </div>
                <div id="phoneError" class="error-banner">&#9888; Please enter a valid 10-digit Indian mobile number.</div>
            </div>

            <div class="form-group">
                <label for="passcode">Listing Passcode / PIN <span class="req">*</span></label>
                <input type="password" id="passcode" name="passcode" placeholder="4-digit secret passcode (e.g. 1234)" maxlength="10" required>
                <small style="font-size: 12px; color: var(--slate-500); display: block; margin-top: 4px;">
                    &#128274; Save this passcode. Only someone with this passcode can mark your book as Sold.
                </small>
            </div>

            <button type="submit" class="btn-submit">
                <span>Publish Listing</span>
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </button>
            <button type="button" class="btn-info-prompt" onclick="showWebsiteInfo()">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Book Enquiry &amp; Portal Info
            </button>
        </form>
    </main>
</div>

<script>
    function showWebsiteInfo() {
        const title = document.title;
        alert("Website: " + title + "\n\nWelcome to Campus Book Exchange!\nOnce published, students across campus can browse your listing in the live inventory ledger and connect with you directly.");
    }

    const freeCheck = document.getElementById('freeCheck');
    const priceInput = document.getElementById('price');
    let prevPrice = priceInput.value;
    freeCheck.addEventListener('change', function() {
        if (this.checked) {
            prevPrice = priceInput.value;
            priceInput.value = 0;
            priceInput.readOnly = true;
            priceInput.style.backgroundColor = '#f1f5f9';
        } else {
            priceInput.value = prevPrice > 0 ? prevPrice : 150;
            priceInput.readOnly = false;
            priceInput.style.backgroundColor = '#ffffff';
        }
    });

    const bookForm = document.getElementById('bookForm');
    const phoneInput = document.getElementById('seller_phone');
    const phoneError = document.getElementById('phoneError');
    bookForm.addEventListener('submit', function(event) {
        const phoneVal = phoneInput.value.trim();
        const phonePattern = /^[6-9]\d{9}$/;
        if (!phonePattern.test(phoneVal)) {
            event.preventDefault();
            phoneError.style.display = 'block';
            phoneInput.focus();
        } else {
            phoneError.style.display = 'none';
        }
    });
</script>
</body>
</html>
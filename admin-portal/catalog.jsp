<%@ page language="java" contentType="text/html; charset=UTF-8" pageEncoding="UTF-8" %>
<%@ page import="java.sql.*" %>
<%!
    public static String escapeHtml(String input) {
        if (input == null) return "";
        return input.replace("&", "&amp;")
                    .replace("<", "&lt;")
                    .replace(">", "&gt;")
                    .replace("\"", "&quot;")
                    .replace("'", "&#39;");
    }

    private Connection getDbConnection(String user, String pass) throws SQLException, ClassNotFoundException {
        Class.forName("com.mysql.cj.jdbc.Driver");
        int[] ports = {3308, 3306};
        SQLException lastEx = null;
        for (int port : ports) {
            try {
                String url = "jdbc:mysql://localhost:" + port + "/campus_book_db?useSSL=false&allowPublicKeyRetrieval=true&serverTimezone=UTC";
                return DriverManager.getConnection(url, user, pass);
            } catch (SQLException e) {
                lastEx = e;
            }
        }
        throw (lastEx != null) ? lastEx : new SQLException("Unable to connect to MySQL database on ports 3308/3306");
    }
%>
<%
    String sessionFlashMessage = (String) session.getAttribute("session_last_action");
    boolean isErrorFlash = false;
    if (sessionFlashMessage != null) {
        session.removeAttribute("session_last_action");
        if (sessionFlashMessage.startsWith("error:")) {
            isErrorFlash = true;
            sessionFlashMessage = sessionFlashMessage.substring(6);
        } else if (sessionFlashMessage.startsWith("success:")) {
            sessionFlashMessage = sessionFlashMessage.substring(8);
        }
    }

    String dbUser = "root";
    String dbPass = "";
    String selectedDept = request.getParameter("dept");

    Connection conn = null;
    PreparedStatement ps = null;
    ResultSet rs = null;

    int totalBooks = 0;
    int saleBooks = 0;
    int requestBooks = 0;
    int availableCount = 0;
    int completedCount = 0;

    try {
        conn = getDbConnection(dbUser, dbPass);
        try (Statement statStmt = conn.createStatement();
             ResultSet statRs = statStmt.executeQuery(
                 "SELECT COUNT(*) AS total_c, " +
                 "SUM(CASE WHEN listing_type='SELL' THEN 1 ELSE 0 END) AS sale_c, " +
                 "SUM(CASE WHEN listing_type='REQUEST' THEN 1 ELSE 0 END) AS req_c, " +
                 "SUM(CASE WHEN status='AVAILABLE' THEN 1 ELSE 0 END) AS avail_c, " +
                 "SUM(CASE WHEN status IN ('SOLD','RECEIVED') THEN 1 ELSE 0 END) AS comp_c " +
                 "FROM books")) {
            if (statRs.next()) {
                totalBooks = statRs.getInt("total_c");
                saleBooks = statRs.getInt("sale_c");
                requestBooks = statRs.getInt("req_c");
                availableCount = statRs.getInt("avail_c");
                completedCount = statRs.getInt("comp_c");
            }
        }
    } catch (Exception ignored) {}
%>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Book Exchange | Admin Portal</title>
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
            --emerald-500: #10b981;
            --emerald-50: #ecfdf5;
            --amber-500: #f59e0b;
            --amber-50: #fffbeb;
            --rose-500: #f43f5e;
            --rose-50: #fff1f2;
            --radius-lg: 16px;
            --radius-md: 10px;
            --shadow-subtle: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.05);
            --shadow-card: 0 10px 15px -3px rgb(0 0 0 / 0.15), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-float: 0 20px 25px -5px rgb(0 0 0 / 0.25), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #1a1715;
            background-image: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.60)), url('images/bookshelf.jpg');
            background-size: cover;
            background-position: center center;
            background-attachment: fixed;
            background-repeat: no-repeat;
            margin: 0;
            padding: 32px 24px;
            color: var(--slate-900);
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
        }

        .layout-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .app-navbar {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: var(--radius-lg);
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-card);
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .brand-group {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        .brand-title h1 {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--slate-900);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .portal-badge {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            background: #eef2ff;
            color: var(--primary);
            padding: 2px 8px;
            border-radius: 6px;
            border: 1px solid #c7d2fe;
        }

        .brand-title p {
            margin: 3px 0 0 0;
            font-size: 13px;
            color: var(--slate-500);
            font-weight: 500;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid transparent;
        }

        .btn-outline {
            background: #ffffff;
            color: var(--slate-700);
            border-color: var(--slate-300);
            box-shadow: var(--shadow-subtle);
        }

        .btn-outline:hover {
            background: var(--slate-50);
            color: var(--slate-900);
            border-color: var(--slate-400);
            transform: translateY(-1px);
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #4338ca, #4f46e5);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
            transform: translateY(-1px);
        }

        .flash-banner {
            padding: 12px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            font-size: 13.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.25s ease-out;
        }

        .flash-success {
            background: var(--emerald-50);
            border: 1px solid #a7f3d0;
            color: #065f46;
            box-shadow: 0 2px 4px rgba(16, 185, 129, 0.08);
        }

        .flash-error {
            background: var(--rose-50);
            border: 1px solid #fecdd3;
            color: #9f1239;
            box-shadow: 0 2px 4px rgba(244, 63, 94, 0.08);
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .metric-card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: var(--radius-lg);
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-card);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-float);
        }

        .metric-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--slate-500);
            margin: 0;
        }

        .metric-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--slate-900);
            margin: 4px 0 0 0;
            letter-spacing: -0.02em;
        }

        .metric-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .box-indigo { background: #eef2ff; color: #4f46e5; }
        .box-emerald { background: var(--emerald-50); color: var(--emerald-500); }
        .box-amber { background: var(--amber-50); color: var(--amber-500); }
        .box-rose { background: var(--rose-50); color: var(--rose-500); }

        .content-card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-card);
            overflow: hidden;
        }

        .toolbar {
            padding: 16px 24px;
            background: #ffffff;
            border-bottom: 1px solid var(--slate-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
        }

        .toolbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-box-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-icon-svg {
            position: absolute;
            left: 12px;
            color: var(--slate-400);
            pointer-events: none;
        }

        .search-input {
            padding: 8px 14px 8px 36px;
            border: 1px solid var(--slate-300);
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-family: inherit;
            color: var(--slate-900);
            width: 220px;
            outline: none;
            transition: all 0.15s;
        }

        .search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow);
            width: 260px;
        }

        .filter-select {
            padding: 8px 14px;
            border: 1px solid var(--slate-300);
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-family: inherit;
            color: var(--slate-800);
            background: #ffffff;
            outline: none;
            cursor: pointer;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .filter-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow);
        }

        .btn-filter-apply {
            background: var(--slate-800);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-filter-apply:hover {
            background: var(--slate-900);
        }

        .btn-clear-filter {
            color: var(--slate-500);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            padding: 7px 10px;
            border-radius: 8px;
            transition: all 0.15s;
        }

        .btn-clear-filter:hover {
            background: var(--slate-100);
            color: var(--slate-800);
        }

        .search-counter-badge {
            font-size: 12px;
            font-weight: 700;
            background: #eef2ff;
            color: var(--primary);
            padding: 5px 11px;
            border-radius: 20px;
            border: 1px solid #c7d2fe;
            white-space: nowrap;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
            text-align: left;
        }

        thead th {
            background: #fafbfc;
            padding: 12px 20px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--slate-500);
            border-bottom: 1px solid var(--slate-200);
            white-space: nowrap;
        }

        thead th.sortable {
            cursor: pointer;
            user-select: none;
            transition: background 0.15s, color 0.15s;
        }

        thead th.sortable:hover {
            background: #f1f5f9;
            color: var(--primary);
        }

        .sort-icon {
            display: inline-block;
            margin-left: 4px;
            font-size: 11px;
            color: var(--slate-400);
        }

        tbody td {
            padding: 15px 20px;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
            color: var(--slate-700);
            background: #ffffff;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover td {
            background: #fafcff;
        }

        .code-tag {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: var(--slate-100);
            color: var(--slate-700);
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid var(--slate-200);
        }

        .book-title {
            font-size: 14.5px;
            font-weight: 700;
            color: var(--slate-900);
            margin-bottom: 2px;
        }

        .book-author {
            color: var(--slate-500);
            font-size: 13px;
            font-weight: 500;
        }

        .dept-badge {
            background: var(--slate-100);
            color: var(--slate-700);
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-block;
        }

        .price-val {
            font-weight: 800;
            font-size: 15px;
            color: var(--slate-900);
        }

        .badge-free {
            background: #dcfce7;
            color: #15803d;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: 0.05em;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.03em;
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }

        .status-AVAILABLE {
            background: var(--emerald-50);
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .status-AVAILABLE .status-dot { background: var(--emerald-500); }

        .status-SOLD {
            background: var(--rose-50);
            color: #9f1239;
            border: 1px solid #fecdd3;
        }
        .status-SOLD .status-dot { background: var(--rose-500); }

        .status-RECEIVED {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }
        .status-RECEIVED .status-dot { background: #16a34a; }

        .option-switcher-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 16px 24px;
            background: #fafbfc;
            border-bottom: 1px solid var(--slate-200);
            flex-wrap: wrap;
        }

        .option-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #ffffff;
            border: 1px solid var(--slate-300);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-700);
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .option-pill-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: #f8faff;
        }

        .option-pill-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(79, 70, 229, 0.25);
        }

        .option-pill-btn .pill-badge {
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 12px;
            background: var(--slate-100);
            color: var(--slate-700);
        }

        .option-pill-btn.active .pill-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }

        .badge-type-sell {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 4px;
            background: #eef2ff;
            color: #4338ca;
            border: 1px solid #c7d2fe;
            margin-bottom: 4px;
            letter-spacing: 0.03em;
        }

        .badge-type-request {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 4px;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            margin-bottom: 4px;
            letter-spacing: 0.03em;
        }

        .badge-wanted {
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: 0.05em;
            display: inline-block;
        }

        .btn-row-received {
            background: #059669;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 1px 3px rgba(5, 150, 105, 0.25);
        }

        .btn-row-received:hover {
            background: #047857;
            transform: translateY(-1px);
        }

        .text-received {
            color: #059669;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 6px;
        }

        .btn-copy-contact {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #f8fafc;
            border: 1px solid var(--slate-300);
            border-radius: 6px;
            padding: 2px 7px;
            font-size: 11px;
            font-weight: 600;
            color: var(--slate-600);
            cursor: pointer;
            transition: all 0.15s;
            font-family: inherit;
        }

        .btn-copy-contact:hover {
            background: #ffffff;
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-row-sold {
            background: var(--emerald-500);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s, transform 0.1s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-row-sold:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .text-closed {
            color: var(--slate-400);
            font-size: 12px;
            font-style: italic;
            font-weight: 500;
            margin-left: 6px;
        }

        .modal-backdrop {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-window {
            background: #ffffff;
            width: 92%;
            max-width: 500px;
            border-radius: 20px;
            box-shadow: var(--shadow-float);
            border: 1px solid rgba(255, 255, 255, 0.8);
            overflow: hidden;
            animation: modalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes modalPop {
            from { transform: scale(0.96) translateY(8px); opacity: 0; }
            to { transform: scale(1) translateY(0); opacity: 1; }
        }

        .modal-top {
            padding: 20px 24px;
            border-bottom: 1px solid var(--slate-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fafbfc;
        }

        .modal-top h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--slate-900);
        }

        .btn-close-x {
            background: var(--slate-100);
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--slate-500);
            transition: all 0.15s;
        }

        .btn-close-x:hover {
            background: var(--slate-200);
            color: var(--slate-800);
        }

        .modal-content {
            padding: 24px;
        }

        .modal-actions {
            padding: 16px 24px;
            background: #fafbfc;
            border-top: 1px solid var(--slate-200);
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
<div class="layout-container">

    <header class="app-navbar">
        <div class="brand-group">
            <div class="brand-logo">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
            <div class="brand-title">
                <h1>Campus Book Exchange <span class="portal-badge">Admin Portal</span></h1>
                <p>Campus Peer-to-Peer Marketplace &bull; Live Inventory Management</p>
            </div>
        </div>
        <div class="nav-actions">
            <a href="http://localhost/webtech/campus-book-exchange/" class="btn btn-outline">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Home Hub
            </a>
            <a href="http://localhost/webtech/campus-book-exchange/driver-portal/ask_book.php" class="btn btn-outline" style="border-color: #a7f3d0; color: #047857; background: #ecfdf5;">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Ask for a Book
            </a>
            <a href="http://localhost/webtech/campus-book-exchange/driver-portal/index.php" class="btn btn-primary">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Sell a Book
            </a>
        </div>
    </header>

    <% if (sessionFlashMessage != null && !sessionFlashMessage.isEmpty()) { %>
        <div class="flash-banner <%= isErrorFlash ? "flash-error" : "flash-success" %>">
            <% if (isErrorFlash) { %>
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            <% } else { %>
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            <% } %>
            <span><%= escapeHtml(sessionFlashMessage) %></span>
        </div>
    <% } %>

    <section class="metrics-grid">
        <div class="metric-card">
            <div>
                <p class="metric-label">Total Listings</p>
                <h3 class="metric-value"><%= totalBooks %></h3>
            </div>
            <div class="metric-icon-box box-indigo">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
        </div>
        <div class="metric-card">
            <div>
                <p class="metric-label">Books for Sale</p>
                <h3 class="metric-value"><%= saleBooks %></h3>
            </div>
            <div class="metric-icon-box box-indigo">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
            </div>
        </div>
        <div class="metric-card">
            <div>
                <p class="metric-label">Books Requested</p>
                <h3 class="metric-value"><%= requestBooks %></h3>
            </div>
            <div class="metric-icon-box box-emerald">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="metric-card">
            <div>
                <p class="metric-label">Completed (Sold / Received)</p>
                <h3 class="metric-value"><%= completedCount %></h3>
            </div>
            <div class="metric-icon-box box-rose">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </div>
    </section>

    <main class="content-card">
        <div class="option-switcher-bar">
            <button type="button" class="option-pill-btn active" id="tabOptAll" onclick="switchCatalogOption('all', this)">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
                <span>All Listings</span>
                <span class="pill-badge"><%= totalBooks %></span>
            </button>
            <button type="button" class="option-pill-btn" id="tabOptSell" onclick="switchCatalogOption('sell', this)">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Books for Sale</span>
                <span class="pill-badge"><%= saleBooks %></span>
            </button>
            <button type="button" class="option-pill-btn" id="tabOptReq" onclick="switchCatalogOption('request', this)">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Books Requested</span>
                <span class="pill-badge" style="background: #ecfdf5; color: #047857;"><%= requestBooks %></span>
            </button>
        </div>
        <div class="toolbar">
            <div class="toolbar-left">
                <div class="search-box-wrap">
                    <svg class="search-icon-svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" id="tableSearchInput" class="search-input" placeholder="Quick search catalog..." oninput="applyCatalogFilters()">
                </div>

                <div style="display: flex; align-items: center; gap: 8px;">
                    <select id="deptFilterSelect" class="filter-select" onchange="applyCatalogFilters()">
                        <option value="ALL">All Departments</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Electronics">Electronics</option>
                        <option value="Mechanical">Mechanical</option>
                        <option value="Civil">Civil</option>
                    </select>
                    <button type="button" id="btnResetFilter" class="btn-clear-filter" onclick="resetFilters()" style="display: none;">&#10005; Reset</button>
                </div>

                <span id="searchCountBadge" class="search-counter-badge"><%= totalBooks %> books</span>
            </div>
        </div>

        <div class="table-container">
            <table id="booksTable">
                <thead>
                    <tr>
                        <th class="sortable" onclick="sortTable(0, 'str')">Code <span class="sort-icon" id="sort-0">&#8645;</span></th>
                        <th class="sortable" onclick="sortTable(1, 'str')">Book Information <span class="sort-icon" id="sort-1">&#8645;</span></th>
                        <th class="sortable" onclick="sortTable(2, 'str')">Dept <span class="sort-icon" id="sort-2">&#8645;</span></th>
                        <th class="sortable" onclick="sortTable(3, 'num')">Price / Need <span class="sort-icon" id="sort-3">&#8645;</span></th>
                        <th>Contact Details</th>
                        <th class="sortable" onclick="sortTable(5, 'str')">Status <span class="sort-icon" id="sort-5">&#8645;</span></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <%
                        try {
                            if (conn == null || conn.isClosed()) {
                                conn = getDbConnection(dbUser, dbPass);
                            }
                            String sql = "SELECT * FROM books ORDER BY id DESC";
                            ps = conn.prepareStatement(sql);
                            rs = ps.executeQuery();
                            boolean hasRecords = false;
                            while (rs.next()) {
                                hasRecords = true;
                                int bookId = rs.getInt("id");
                                String code = rs.getString("book_code");
                                String title = rs.getString("title");
                                String author = rs.getString("author");
                                String dept = rs.getString("department");
                                double price = rs.getDouble("price");
                                String sellerName = rs.getString("seller_name");
                                String phone = rs.getString("contact_phone");
                                String status = rs.getString("status");
                                String listingType = "SELL";
                                try {
                                    String lt = rs.getString("listing_type");
                                    if (lt != null && !lt.isEmpty()) listingType = lt.toUpperCase();
                                } catch (Exception ignored) {}
                                boolean isRequest = "REQUEST".equalsIgnoreCase(listingType);
                    %>
                    <tr class="ledger-row" data-dept="<%= escapeHtml(dept) %>" data-type="<%= isRequest ? "request" : "sell" %>">
                        <td>
                            <% if (isRequest) { %>
                                <div class="badge-type-request">🙋 REQUEST</div>
                            <% } else { %>
                                <div class="badge-type-sell">📦 FOR SALE</div>
                            <% } %>
                            <span class="code-tag"><%= escapeHtml(code) %></span>
                        </td>
                        <td>
                            <div class="book-title"><%= escapeHtml(title) %></div>
                            <% if (isRequest) { %>
                                <div class="book-author" style="color: #047857; font-size: 12px; font-weight: 600;">Student Textbook Request</div>
                            <% } else { %>
                                <div class="book-author">by <%= escapeHtml(author) %></div>
                            <% } %>
                        </td>
                        <td>
                            <span class="dept-badge"><%= escapeHtml(dept) %></span>
                        </td>
                        <td>
                            <% if (isRequest) { %>
                                <span class="badge-wanted">WANTED</span>
                            <% } else if (price == 0) { %>
                                <span class="badge-free">FREE</span>
                            <% } else { %>
                                <span class="price-val">&#8377;<%= String.format("%.2f", price) %></span>
                            <% } %>
                        </td>
                        <td>
                            <% if (isRequest) { %>
                                <div style="font-weight: 700; color: #047857; font-size: 13px;">Requester Phone</div>
                            <% } else { %>
                                <div style="font-weight: 700; color: var(--slate-900); font-size: 13.5px;"><%= escapeHtml(sellerName) %></div>
                            <% } %>
                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 3px;">
                                <span style="font-size: 12px; color: var(--slate-600); font-family: ui-monospace, monospace;"><%= escapeHtml(phone) %></span>
                                <button type="button" class="btn-copy-contact" onclick="copyContact('<%= escapeHtml(phone) %>', this)" title="Copy Phone Number">
                                    <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                                    </svg>
                                    <span class="btn-copy-label">Copy</span>
                                </button>
                            </div>
                        </td>
                        <td>
                            <span class="status-pill status-<%= escapeHtml(status) %>">
                                <span class="status-dot"></span>
                                <%= escapeHtml(status) %>
                            </span>
                        </td>
                        <td style="white-space: nowrap;">
                            <% if ("AVAILABLE".equalsIgnoreCase(status)) { %>
                                <% if (isRequest) { %>
                                    <button type="button" class="btn-row-received" onclick="openPasscodeModal(<%= bookId %>, '<%= escapeHtml(title).replace("'", "\\'") %>', 'RECEIVED')">
                                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Book Received
                                    </button>
                                <% } else { %>
                                    <button type="button" class="btn-row-sold" onclick="openPasscodeModal(<%= bookId %>, '<%= escapeHtml(title).replace("'", "\\'") %>', 'SOLD')">
                                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        Mark Sold
                                    </button>
                                <% } %>
                            <% } else if ("RECEIVED".equalsIgnoreCase(status)) { %>
                                <span class="text-received">&#10003; Received</span>
                            <% } else { %>
                                <span class="text-closed">Closed</span>
                            <% } %>
                        </td>
                    </tr>
                    <%
                            }
                            if (!hasRecords) {
                    %>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--slate-400); padding: 56px 20px;">
                            <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 8px; color: var(--slate-300);">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <div style="font-weight: 700; color: var(--slate-700); font-size: 15px;">No listings found matching this criteria</div>
                            <div style="font-size: 13px; margin-top: 4px;">Try selecting another department or clearing search keywords.</div>
                        </td>
                    </tr>
                    <%
                            }
                        } catch (Exception e) {
                    %>
                    <tr>
                        <td colspan="7" style="color: #e11d48; padding: 20px; background: #fff1f2;">
                            <strong>Database Error:</strong> <%= escapeHtml(e.getMessage()) %>
                        </td>
                    </tr>
                    <%
                        } finally {
                            if (rs != null) try { rs.close(); } catch (Exception ignored) {}
                            if (ps != null) try { ps.close(); } catch (Exception ignored) {}
                            if (conn != null) try { conn.close(); } catch (Exception ignored) {}
                        }
                    %>
                </tbody>
            </table>
        </div>
    </main>
</div>

<div id="passcodeModal" class="modal-backdrop" onclick="handlePasscodeBackdropClick(event)">
    <div class="modal-window" style="max-width: 440px;">
        <form action="update_status.jsp" method="POST" style="margin: 0;">
            <input type="hidden" id="passcodeBookId" name="book_id">
            <input type="hidden" id="passcodeActionStatus" name="new_status" value="SOLD">
            <input type="hidden" name="return_dept" value="<%= escapeHtml(selectedDept != null ? selectedDept : "ALL") %>">
            <div class="modal-top">
                <h3 id="modalTopHeading">Verify Seller Passcode</h3>
                <button type="button" class="btn-close-x" onclick="closePasscodeModal()">&times;</button>
            </div>
            <div class="modal-content">
                <p style="margin: 0 0 14px 0; font-size: 13.5px; color: var(--slate-600); line-height: 1.5;">
                    To prevent unauthorized updates, please enter authorization for:
                    <strong id="passcodeBookTitle" style="display: block; color: var(--slate-900); margin-top: 4px;"></strong>
                </p>
                <div style="margin-bottom: 8px;">
                    <label for="inputPasscode" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--slate-700); margin-bottom: 6px;">
                        Passcode / PIN <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="password" id="inputPasscode" name="passcode" placeholder="Enter 4-digit PIN, Phone, or Admin Key" required style="width: 100%; padding: 10px 14px; border: 1px solid var(--slate-300); border-radius: var(--radius-md); font-size: 14px; font-family: inherit; outline: none;">
                </div>
                <small id="modalPasscodeHint" style="font-size: 11.5px; color: var(--slate-400); display: block; margin-top: 6px;">
                    &#128274; Enter PIN (default: <code>1234</code>), registered phone number, or Admin Key (<code>admin123</code>).
                </small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closePasscodeModal()">Cancel</button>
                <button type="submit" id="modalSubmitBtn" class="btn btn-primary" style="background: var(--emerald-500);">Verify &amp; Mark Sold</button>
            </div>
        </form>
    </div>
</div>

<script src="js/catalog.js"></script>
</body>
</html>
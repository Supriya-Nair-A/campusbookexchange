# Campus Book Exchange

A peer-to-peer campus textbook exchange web application built with **PHP (PDO)**, **Java/JSP (JDBC)**, **MySQL**, and **JavaScript**. Students can post textbooks for sale (or free giveaway), request textbooks they need, and browse/manage listings through a live catalog portal.

## Features

- **Sell a Book (PHP POST + PDO)** — Separated view/controller (`driver-portal/index.php` → `sell_book.php`) with input validation, free giveaway option, passcode protection, and session pre-filling.
- **Ask for a Book (PHP GET + PDO)** — Self-handling form (`driver-portal/ask_book.php`) allowing students to post textbook requests with their phone number and PIN.
- **Session Handling** — PHP `$_SESSION` shares contact details across the Sell and Ask forms and tracks submission counts; JSP `session` stores one-time flash notifications for status updates.
- **Admin Catalog Ledger (JSP + JDBC)** — Runs on Apache Tomcat (`admin-portal/catalog.jsp`) displaying both **Books for Sale** and **Books Requested** side-by-side with live KPI metrics.
- **Unified Client-Side Filtering (`admin-portal/js/catalog.js`)** — Single JavaScript controller handling listing-type tabs, department filtering (CS, EC, ME, CE), live keyword search, column sorting, one-click phone copying, and modal dialogs.
- **Passcode-Protected Status Updates (`admin-portal/update_status.jsp`)** — Marks sale items as `SOLD` and requested items as `RECEIVED` after verifying the listing PIN, registered phone number, or master key (`admin123`).

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Forms & Submission | PHP (PDO) — `POST` for selling, `GET` for requesting |
| Admin Catalog & Updates | Java / JSP (JDBC with `mysql-connector-j-8.3.0.jar`) |
| Database | MySQL / MariaDB (`campus_book_db`) |
| Servers | XAMPP (Apache on port `80`, MySQL on port `3308`/`3306`, Tomcat on port `8080`) |

## Project Structure

```text
campus-book-exchange/
├── index.html                          # Landing page & navigation hub
├── database/
│   └── schema.sql                      # MySQL schema & sample seed data
├── driver-portal/                      # PHP portal (served by Apache)
│   ├── index.php                       # Sell a Book form (POST)
│   ├── sell_book.php                   # POST handler, PDO insert & receipt
│   ├── ask_book.php                    # Ask for a Book form & handler (GET)
│   └── index.html                      # Static seller form copy
├── admin-portal/                       # JSP portal (deployed to Tomcat)
│   ├── catalog.jsp                     # Live catalog & KPI dashboard
│   ├── update_status.jsp               # Passcode check & status updater
│   ├── js/catalog.js                   # Filtering, search, sort & modal logic
│   ├── images/bookshelf.jpg
│   └── WEB-INF/
│       ├── web.xml
│       └── lib/mysql-connector-j-8.3.0.jar
├── images/                             # Local background assets
└── screenshots/                        # Application screenshots
```

## Setup Instructions

1. **Start XAMPP services**: Apache, MySQL (port `3308` or `3306`), and Tomcat (port `8080`).
2. **Import the database**:
   - Create a database named `campus_book_db` in phpMyAdmin (or via MySQL CLI).
   - Import `database/schema.sql`.
3. **Deploy the PHP portal**:
   - Place this folder inside `htdocs/webtech/campus-book-exchange/`.
4. **Deploy the JSP portal**:
   - Copy the `admin-portal/` folder to `<tomcat>/webapps/admin-portal/`.
5. **Open in browser**:
   - Home: `http://localhost/webtech/campus-book-exchange/`
   - Sell a Book: `http://localhost/webtech/campus-book-exchange/driver-portal/index.php`
   - Ask for a Book: `http://localhost/webtech/campus-book-exchange/driver-portal/ask_book.php`
   - Admin Catalog: `http://localhost:8080/admin-portal/catalog.jsp`

## Screenshots

| Seller Form | Submission Receipt |
|---|---|
| ![Seller Form](screenshots/sellerform.png) | ![PHP Receipt](screenshots/phpreceipt.png) |

| Admin Catalog | Filtered View |
|---|---|
| ![JSP Catalog](screenshots/jspcatalog.png) | ![Filtered Catalog](screenshots/jspfiltered.png) |

## Default Passcodes

- Default listing PIN (if not customized): `1234`
- Master admin key (for updating any listing status): `admin123`
- Registered 10-digit phone number for a listing is also accepted.

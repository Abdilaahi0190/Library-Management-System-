# Library Management System (LMS) - Technical Deep Dive

This document provides a comprehensive technical overview of the Library Management System, detailing its internal architecture, security protocols, and business logic.

---

## 📁 1. Project Architecture & File System

The project is structured into modular layers to separate core logic, administrative functions, and user experiences.

### 🏛️ The Core (`/StartUp`)
- [**db.php**](file:///c:/xampp/htdocs/Library/StartUp/db.php): The global bootstrap file. It establishes the MySQL connection, starts sessions, and enforces security checks on every request.
- [**theme.php**](file:///c:/xampp/htdocs/Library/StartUp/theme.php): The UI Engine. It manages HSL-based color tokens and dark/light mode switches via CSS variables.
- [**login.php**](file:///c:/xampp/htdocs/Library/StartUp/login.php) & [**register.php**](file:///c:/xampp/htdocs/Library/StartUp/register.php): Entry points for authentication.

### 👮 The Admin Layer (`/Admin`)
- **Dashboard**: Consolidates statistics using SQL aggregation (`COUNT`, `AVG`, `MAX`).
- **Inventory Control**: Directly manipulates the `books` table, including binary image uploads (`LONGBLOB`).
- **Transaction Manager**: Handles the lifecycle of borrowing requests.

### 👤 The User Layer (`/User`)
- **Catalog**: Implements a multi-term search engine that queries `books`, `authors`, and `categories`.
- **Borrowing Flow**: Submits request payloads to the transaction engine.

---

## 🛠️ 2. Database Schema (Entity-Relationship)

The system relies on four primary relational tables:

- **`users`**: Stores credentials, roles (`Admin`/`User`), and its secret `SessionToken`.
- **`books`**: Contains metadata, quantity tracking, and book cover blobs.
- **`categories`**: A lookup table for organizing inventory.
- **`transactions`**: The central ledger. It connects `UserId` and `BookId` with a `status` state.

> [!NOTE]
> **Relational Integrity**: Deleting a book or user automatically cleans up associated reviews and transactions via `ON DELETE CASCADE` foreign keys.

---

## 🔒 3. Security Deep Dive

### 🔑 Advanced Authentication
1. **Password Hashing**: Uses PHP's `password_hash()` (Bcrypt).
2. **Auto-Upgrade Logic**: During login, if the system detects an old plain-text password, it automatically hashes it and updates the database, ensuring seamless security migration.
3. **Session Hardening**: Upon login, a cryptographically secure 32-byte `SessionToken` is generated.

### 🛡️ Session Hijacking Prevention
Every page request runs a check in [**db.php**](file:///c:/xampp/htdocs/Library/StartUp/db.php):
```php
if ($userData['SessionToken'] !== $_SESSION['session_token']) {
    session_destroy();
    header("Location: login.php?error=Logged in from another location.");
}
```
This ensures a user can only be active in one browser session at a time.

---

## 🔄 4. The Transaction State Machine

The borrowing process follows a strict state transition:

1. **`pending`**: User requests a book. Quantity is *not* changed yet.
2. **`borrowed`**: Admin approves. Quantity decreases by 1. Issue date is logged.
3. **`returned`**: Admin/User clears the loan. Quantity increases by 1. Return date is logged.

> [!IMPORTANT]
> **Data Integrity**: `borrow_process.php` uses `mysqli_begin_transaction()` to ensure that if a request fails halfway, the database remains in its previous state.

---

## 🎨 5. The Design & Theme System

The UI uses a **CSS Variable Injection** model. 
- **Persistence**: Theme choice is saved in `localStorage`. 
- **Rendering**: On page load, a "blocking" script in `theme.php` applies the `data-theme` attribute to the `<html>` tag before the page renders, preventing "flashes" of the wrong color.

```css
:root { --primary-color: #3b82f6; --page-bg: #f8fafc; }
[data-theme="dark"] { --page-bg: #0f172a; --text-color: #ffffff; }
```

---

## 🛠️ 6. Technology Stack

The Library Management System is built using a modern and efficient stack to ensure performance, security, and a premium user experience:

- **Backend Logic**: PHP 8.x
- **Database**: MySQL / MariaDB (Relational Database)
- **Web Server**: Apache (XAMPP Environment)
- **Frontend Structure**: Semantic HTML5
- **Styling & UI**: Vanilla CSS3 (Custom Properties & HSL Color System)
- **Interactivity**: Vanilla JavaScript (ES6+)
- **Security**: Bcrypt Encryption & Cryptographic Session Tokens

---

## 🏗️ 7. Utilities & Setup
The system is self-initializing. Most database migrations (like adding logic-critical columns) are handled automatically within [**db.php**](file:///c:/xampp/htdocs/Library/StartUp/db.php) upon the first session start, eliminating the need for manual migration scripts.

---
*Technical Documentation Version 2.0*

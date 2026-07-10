# Library Management System Project Report

## Project Overview

This project is a Digital Library Management System built with Node.js, Express, MongoDB, EJS, and plain HTML/CSS/JavaScript.

It provides:
- Admin dashboard for managing books, members, issue/return transactions, overdue records, reports, and library settings.
- Member login and user dashboard for viewing issued books and fines.
- File uploads for book PDFs using Multer.
- Session-based authentication for admin and member users.
- Activity logging for important events.

## Technology Stack

- Node.js / Express
- MongoDB with Mongoose ODM
- EJS for server-rendered login/user pages
- Plain HTML/CSS/JS for the admin SPA interface in `public/index.html`
- Multer for handling PDF uploads
- express-session for sessions
- bcryptjs for password hashing
- cors for cross-origin support
- dotenv for environment configuration

## Key Files and Structure

- `server.js` - main Express application and API implementation
- `package.json` - project metadata and dependencies
- `public/index.html` - admin panel frontend UI
- `views/dashboard.ejs` - login page UI and shared dashboard layout
- `views/user_dashboard.ejs` - member dashboard UI
- `models/` - Mongoose schemas and models
- `uploads/books/` - uploaded book PDF storage

## Database Models

### Book (`models/Book.js`)
- `_id` (String)
- `title`, `author`, `pdf_url`, `publisher`, `cat`, `copies`, `available`, `year`, `added_on`

### Member (`models/Member.js`)
- `_id` (String)
- `name`, `type`, `branch`, `sem`, `phone`, `email`, `password`, `fine`, `issued`, `joined_on`

### IssuedBook (`models/IssuedBook.js`)
- `member_id` (ref Member)
- `book_id` (ref Book)
- `issue_date`, `due_date`, `return_date`, `remarks`, `status`, `fine_paid`, `created_at`

### ActivityLog (`models/ActivityLog.js`)
- `type`, `description`, `detail`, `created_at`

### Admin (`models/Admin.js`)
- `name`, `email`, `password`, `dob`, `status`, `created_at`, `updated_at`

### LibrarySetting (`models/LibrarySetting.js`)
- `setting_key`, `setting_value`, `created_at`, `updated_at`

### DashboardMetric (`models/DashboardMetric.js`)
- `metric_key`, `metric_label`, `metric_value`, `details`, `updated_at`

## Application Flow

### Server and API

- Connects to MongoDB at `process.env.MONGODB_URI` or default `mongodb://127.0.0.1:27017/digital_library`
- Uses `express.static()` to serve `public/` assets with `index: false`
- Protects admin access using session flag `admin_logged_in`
- Supports login routes for admin and members
- Uses `/api.php` endpoints to manage books, members, issue/return transactions, library settings, and admin registration

### Core API Actions

- `get_data` - fetches books, members, active issued books, and activity log
- `get_settings` - loads library settings
- `save_settings` - updates settings values
- `add_book`, `edit_book`, `delete_book`
- `add_member`, `edit_member`, `delete_member`
- `issue_book`, `return_book`
- `register_admin`

### Authentication

- Admin login uses Admin collection and fallback hardcoded credentials:
  - `rahul@gmail.com` / `12345`
- Member login supports existing password or default password `123456` when none is set

## UI and Features

### Admin Panel (`public/index.html`)
- Sidebar navigation for Dashboard, Books, Members, Issue, Return, Overdue, Reports, Settings
- Dashboard shows total books, issued books, members, overdue count, recent transactions, and quick actions
- Book management: add, edit, delete, filter, view available status
- Member management: add, view, remove
- Issue/Return workflows with due date and fine calculation
- Overdue list and reminder action
- Reports section stubbed with report cards
- Settings page for library metadata and fine policies

### Login / Public Pages
- `views/dashboard.ejs` is the login portal with admin/user tabs
- `views/user_dashboard.ejs` is the member-facing dashboard showing issued books and fines

## Important Design Notes

- File uploads are stored under `public/uploads/books`
- Book `_id` and Member `_id` are custom string IDs, not auto-generated MongoDB ObjectIds
- `server.js` logs activity entries for adds, edits, issues, returns, and deletions
- The project currently uses a single API endpoint path `/api.php` for backend actions

## Setup and Run Instructions

1. Install dependencies:
   ```bash
   npm install
   ```
2. Configure environment variables in `.env` if needed:
   - `MONGODB_URI`
   - `PORT`
3. Start the server:
   ```bash
   npm start
   ```
4. Open in browser:
   - `http://localhost:3000/login` for login page
   - `http://localhost:3000/admin` for admin panel after login

## Known Observations

- `package.json` lists `main: "index.js"`, but the actual server entrypoint is `server.js`
- The project contains several utility/test scripts like `convert_ejs.js`, `replace.js`, `replace2.js`, `revert.js`, and Multer test files
- The HTML admin panel includes client-side API calls to `api.php`, suggesting a legacy API design

## Summary

This library management project is a feature-rich admin/member system with book tracking, member management, circulation workflows, overdue handling, and configurable library settings. It combines a server-side Express backend, MongoDB data storage, and a responsive admin SPA front-end.

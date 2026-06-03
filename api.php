<?php
// ================================================================
//  api.php — Digital Library Management System — Full REST API
//  Handles: books, members, issue, return, overdue, activity log
//  Requires: db.php in the same folder
// ================================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once 'db.php';

$action = $_GET['action'] ?? '';

// ── Route ────────────────────────────────────────────────────────
switch ($action) {

    /* ─── READ ─────────────────────────────────── */
    case 'get_data':          getAll();           break;
    case 'get_books':         getBooks();         break;
    case 'get_members':       getMembers();       break;
    case 'get_issued':        getIssued();        break;
    case 'get_activity':      getActivity();      break;
    case 'get_overdue':       getOverdue();       break;
    case 'search':            searchAll();        break;

    /* ─── BOOKS ────────────────────────────────── */
    case 'add_book':          addBook();          break;
    case 'edit_book':         editBook();         break;
    case 'delete_book':       deleteBook();       break;

    /* ─── MEMBERS ──────────────────────────────── */
    case 'add_member':        addMember();        break;
    case 'edit_member':       editMember();       break;
    case 'delete_member':     deleteMember();     break;

    /* ─── CIRCULATION ──────────────────────────── */
    case 'issue_book':        issueBook();        break;
    case 'return_book':       returnBook();       break;
    case 'calc_fine':         calcFine();         break;
    case 'waive_fine':        waiveFine();        break;

    /* ─── REPORTS ──────────────────────────────── */
    case 'report_circulation': reportCirculation(); break;
    case 'report_inventory':   reportInventory();   break;
    case 'report_fines':       reportFines();       break;
    case 'report_popular':     reportPopular();     break;
    case 'report_monthly':     reportMonthly();     break;

    case 'get_settings':       getSettings();       break;
    case 'save_settings':      saveSettings();      break;

    /* ─── ADMIN MANAGEMENT ─────────────────────── */
    case 'register_admin':     registerAdmin();     break;
    case 'send_otp':           sendOtp();           break;
    case 'verify_otp':         verifyOtp();         break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Unknown action: $action"]);
}

// ================================================================
//  HELPERS
// ================================================================

function json_ok(array $data = []): void {
    echo json_encode(array_merge(['success' => true], $data));
}

function json_err(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg]);
}

/** Read JSON POST body */
function body(): array {
    $raw = file_get_contents('php://input');
    return $raw ? (json_decode($raw, true) ?? []) : [];
}

function getSettings(): void {
    $db = getDB();
    $result = $db->query("SHOW TABLES LIKE 'library_settings'");
    if (! $result || $result->num_rows === 0) {
        json_ok(['settings' => []]);
        return;
    }

    $rows = [];
    $stmt = $db->prepare("SELECT setting_key, setting_value FROM library_settings");
    if (! $stmt) {
        json_err('Unable to load settings.');
        return;
    }

    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rows[$row['setting_key']] = $row['setting_value'];
    }
    $stmt->close();

    json_ok(['settings' => $rows]);
}

function saveSettings(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_err('POST method required.', 405);
        return;
    }

    $db = getDB();
    $db->query(
        "CREATE TABLE IF NOT EXISTS library_settings (
          id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          setting_key VARCHAR(100) NOT NULL UNIQUE,
          setting_value TEXT NOT NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB"
    );

    $data = body();
    $allowed = [
        'library_name',
        'max_books_per_student',
        'loan_period_days',
        'fine_per_day',
        'academic_year',
        'librarian_name'
    ];

    $stmt = $db->prepare(
        "INSERT INTO library_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP"
    );
    if (! $stmt) {
        json_err('Unable to save settings.');
        return;
    }

    foreach ($allowed as $key) {
        $value = trim((string)($data[$key] ?? ''));
        $stmt->bind_param('ss', $key, $value);
        $stmt->execute();
    }
    $stmt->close();

    json_ok(['message' => 'Settings saved successfully.']);
}

/** Log an event to activity_log */
function logActivity(string $type, string $desc, string $detail = ''): void {
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO activity_log (type, description, detail) VALUES (?, ?, ?)"
    );
    $stmt->bind_param('sss', $type, $desc, $detail);
    $stmt->execute();
    $stmt->close();
}

// ================================================================
//  GET ALL  — main payload for the frontend on load
// ================================================================
function getAll(): void {
    $db = getDB();

    // Books
    $books = [];
    $r = $db->query(
        "SELECT id, title, author, isbn, publisher, cat, copies, available, year, added_on
         FROM books ORDER BY added_on DESC"
    );
    while ($row = $r->fetch_assoc()) $books[] = $row;

    // Members
    $members = [];
    $r = $db->query(
        "SELECT id, name, type, branch, sem, phone, email, fine, issued, joined_on
         FROM members ORDER BY joined_on DESC"
    );
    while ($row = $r->fetch_assoc()) $members[] = $row;

    // Currently issued (not returned)
    $issued = [];
    $r = $db->query(
        "SELECT ib.id, ib.member_id, m.name AS member_name,
                ib.book_id, b.title AS book_title,
                ib.issue_date, ib.due_date, ib.remarks, ib.status
         FROM issued_books ib
         JOIN members m ON m.id = ib.member_id
         JOIN books   b ON b.id = ib.book_id
         WHERE ib.status IN ('Issued','Overdue')
         ORDER BY ib.issue_date DESC"
    );
    while ($row = $r->fetch_assoc()) $issued[] = $row;

    // Recent activity (last 15 entries)
    $activity = [];
    $r = $db->query(
        "SELECT id, type, description, detail, created_at
         FROM activity_log ORDER BY created_at DESC LIMIT 15"
    );
    while ($row = $r->fetch_assoc()) $activity[] = $row;

    json_ok([
        'books'       => $books,
        'members'     => $members,
        'issuedBooks' => $issued,
        'activity'    => $activity,
    ]);
}

// ================================================================
//  BOOKS
// ================================================================
function getBooks(): void {
    $db   = getDB();
    $rows = [];
    $cat  = trim($_GET['cat']    ?? '');
    $stat = trim($_GET['status'] ?? '');

    // FIX: Build query safely using prepared statements instead of
    // string interpolation to prevent SQL injection.
    $conditions = [];
    $params     = [];
    $types      = '';

    if ($cat !== '') {
        $conditions[] = 'cat = ?';
        $params[]     = $cat;
        $types       .= 's';
    }
    if ($stat === 'Available') {
        $conditions[] = 'available > 0';
    } elseif ($stat === 'Issued') {
        $conditions[] = 'available = 0';
    }

    $where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
    $sql   = "SELECT * FROM books $where ORDER BY added_on DESC";

    if ($params) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $r = $stmt->get_result();
        $stmt->close();
    } else {
        $r = $db->query($sql);
    }

    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['books' => $rows]);
}

function addBook(): void {
    $db   = getDB();
    $data = body();

    $id        = trim($data['id']        ?? '');
    $title     = trim($data['title']     ?? '');
    $author    = trim($data['author']    ?? '');
    $isbn      = trim($data['isbn']      ?? '');
    $publisher = trim($data['publisher'] ?? '');
    $cat       = trim($data['cat']       ?? 'General');
    $copies    = max(1, (int)($data['copies'] ?? 1));
    $year      = (int)($data['year']     ?? date('Y'));

    if (!$id || !$title || !$author) {
        json_err('Book ID, Title, and Author are required.'); return;
    }

    // Check duplicate
    $chk = $db->prepare("SELECT id FROM books WHERE id = ?");
    $chk->bind_param('s', $id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        json_err("Book ID '$id' already exists."); return;
    }
    $chk->close();

    $stmt = $db->prepare(
        "INSERT INTO books (id, title, author, isbn, publisher, cat, copies, available, year)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('ssssssiis', $id, $title, $author, $isbn, $publisher, $cat, $copies, $copies, $year);

    if (!$stmt->execute()) {
        error_log('addBook error: ' . $stmt->error);
        json_err('Failed to add book.'); return;
    }
    $stmt->close();

    logActivity('add_book', "New book added: \"$title\"", "ID: $id · Author: $author");
    json_ok(['message' => "\"$title\" added successfully."]);
}

function editBook(): void {
    $db   = getDB();
    $data = body();

    $id        = trim($data['id']        ?? '');
    $title     = trim($data['title']     ?? '');
    $author    = trim($data['author']    ?? '');
    $isbn      = trim($data['isbn']      ?? '');
    $publisher = trim($data['publisher'] ?? '');
    $cat       = trim($data['cat']       ?? 'General');
    $copies    = max(1, (int)($data['copies'] ?? 1));
    $year      = (int)($data['year']     ?? date('Y'));

    if (!$id) { json_err('Book ID is required.'); return; }

    // Recalculate available: available = copies - (issued count)
    $issuedCount = 0;
    $r = $db->prepare(
        "SELECT COUNT(*) AS cnt FROM issued_books WHERE book_id=? AND status IN ('Issued','Overdue')"
    );
    $r->bind_param('s', $id);
    $r->execute();
    $issuedCount = (int)$r->get_result()->fetch_assoc()['cnt'];
    $r->close();

    $available = max(0, $copies - $issuedCount);

    $stmt = $db->prepare(
        "UPDATE books SET title=?, author=?, isbn=?, publisher=?, cat=?, copies=?, available=?, year=?
         WHERE id=?"
    );
    $stmt->bind_param('ssssssiis', $title, $author, $isbn, $publisher, $cat, $copies, $available, $year, $id);

    if (!$stmt->execute()) {
        error_log('editBook error: ' . $stmt->error);
        json_err('Failed to update book.'); return;
    }
    $stmt->close();

    logActivity('add_book', "Book updated: \"$title\"", "ID: $id");
    json_ok(['message' => "\"$title\" updated."]);
}

function deleteBook(): void {
    $db   = getDB();
    $data = body();
    $id   = trim($data['id'] ?? '');

    if (!$id) { json_err('Book ID required.'); return; }

    // Prevent delete if currently issued
    $chk = $db->prepare(
        "SELECT id FROM issued_books WHERE book_id=? AND status IN ('Issued','Overdue') LIMIT 1"
    );
    $chk->bind_param('s', $id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        json_err("Cannot delete: book is currently issued to a member."); return;
    }
    $chk->close();

    // Get title for log
    $r = $db->prepare("SELECT title FROM books WHERE id=?");
    $r->bind_param('s', $id);
    $r->execute();
    $row   = $r->get_result()->fetch_assoc();
    $title = $row ? $row['title'] : $id;
    $r->close();

    $stmt = $db->prepare("DELETE FROM books WHERE id=?");
    $stmt->bind_param('s', $id);
    if (!$stmt->execute()) {
        error_log('deleteBook error: ' . $stmt->error);
        json_err('Delete failed.'); return;
    }
    $stmt->close();

    logActivity('delete', "Book deleted: \"$title\"", "ID: $id");
    json_ok(['message' => "Book '$id' deleted."]);
}

// ================================================================
//  MEMBERS
// ================================================================
function getMembers(): void {
    $db   = getDB();
    $rows = [];
    $r    = $db->query("SELECT * FROM members ORDER BY joined_on DESC");
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['members' => $rows]);
}

function addMember(): void {
    $db   = getDB();
    $data = body();

    $id     = trim($data['id']     ?? '');
    $name   = trim($data['name']   ?? '');
    $type   = trim($data['type']   ?? 'Student');
    $branch = trim($data['branch'] ?? '');
    $sem    = trim($data['sem']    ?? 'N/A');
    $phone  = trim($data['phone']  ?? '');
    $email  = trim($data['email']  ?? '');

    if (!$id || !$name) { json_err('Member ID and Name are required.'); return; }

    $chk = $db->prepare("SELECT id FROM members WHERE id=?");
    $chk->bind_param('s', $id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        json_err("Member ID '$id' already exists."); return;
    }
    $chk->close();

    $stmt = $db->prepare(
        "INSERT INTO members (id, name, type, branch, sem, phone, email) VALUES (?,?,?,?,?,?,?)"
    );
    $stmt->bind_param('sssssss', $id, $name, $type, $branch, $sem, $phone, $email);
    if (!$stmt->execute()) {
        error_log('addMember error: ' . $stmt->error);
        json_err('Failed to add member.'); return;
    }
    $stmt->close();

    logActivity('add_member', "$name added as $type", "ID: $id · Branch: $branch");
    json_ok(['message' => "$name added as member."]);
}

function editMember(): void {
    $db   = getDB();
    $data = body();

    $id     = trim($data['id']     ?? '');
    $name   = trim($data['name']   ?? '');
    $type   = trim($data['type']   ?? 'Student');
    $branch = trim($data['branch'] ?? '');
    $sem    = trim($data['sem']    ?? 'N/A');
    $phone  = trim($data['phone']  ?? '');
    $email  = trim($data['email']  ?? '');

    if (!$id) { json_err('Member ID required.'); return; }

    $stmt = $db->prepare(
        "UPDATE members SET name=?, type=?, branch=?, sem=?, phone=?, email=? WHERE id=?"
    );
    $stmt->bind_param('sssssss', $name, $type, $branch, $sem, $phone, $email, $id);
    if (!$stmt->execute()) {
        error_log('editMember error: ' . $stmt->error);
        json_err('Update failed.'); return;
    }
    $stmt->close();

    logActivity('add_member', "Member updated: $name", "ID: $id");
    json_ok(['message' => "$name updated."]);
}

function deleteMember(): void {
    $db   = getDB();
    $data = body();
    $id   = trim($data['id'] ?? '');

    if (!$id) { json_err('Member ID required.'); return; }

    // Must not have active loans
    $chk = $db->prepare(
        "SELECT id FROM issued_books WHERE member_id=? AND status IN ('Issued','Overdue') LIMIT 1"
    );
    $chk->bind_param('s', $id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        json_err("Cannot remove: member has active book loans."); return;
    }
    $chk->close();

    $r = $db->prepare("SELECT name FROM members WHERE id=?");
    $r->bind_param('s', $id);
    $r->execute();
    $row  = $r->get_result()->fetch_assoc();
    $name = $row ? $row['name'] : $id;
    $r->close();

    $stmt = $db->prepare("DELETE FROM members WHERE id=?");
    $stmt->bind_param('s', $id);
    if (!$stmt->execute()) {
        error_log('deleteMember error: ' . $stmt->error);
        json_err('Delete failed.'); return;
    }
    $stmt->close();

    logActivity('delete', "Member removed: $name", "ID: $id");
    json_ok(['message' => "Member '$name' removed."]);
}

// ================================================================
//  CIRCULATION — ISSUE
// ================================================================
function getIssued(): void {
    $db   = getDB();
    $rows = [];
    $r    = $db->query(
        "SELECT ib.*, m.name AS member_name, b.title AS book_title
         FROM issued_books ib
         JOIN members m ON m.id = ib.member_id
         JOIN books   b ON b.id = ib.book_id
         WHERE ib.status IN ('Issued','Overdue')
         ORDER BY ib.issue_date DESC"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['issuedBooks' => $rows]);
}

function issueBook(): void {
    $db   = getDB();
    $data = body();

    $memId     = trim($data['memberId']  ?? '');
    $bookId    = trim($data['bookId']    ?? '');
    $issueDate = trim($data['issueDate'] ?? date('Y-m-d'));
    $dueDate   = trim($data['dueDate']   ?? '');
    $remarks   = trim($data['remarks']   ?? '');

    if (!$memId || !$bookId || !$dueDate) {
        json_err('Member ID, Book ID, and Due Date are required.'); return;
    }

    // Validate member exists
    $r = $db->prepare("SELECT id, name FROM members WHERE id=?");
    $r->bind_param('s', $memId);
    $r->execute();
    $member = $r->get_result()->fetch_assoc();
    $r->close();
    if (!$member) { json_err("Member '$memId' not found."); return; }

    // Validate book exists and has copies available
    $r = $db->prepare("SELECT id, title, available FROM books WHERE id=?");
    $r->bind_param('s', $bookId);
    $r->execute();
    $book = $r->get_result()->fetch_assoc();
    $r->close();
    if (!$book)               { json_err("Book '$bookId' not found."); return; }
    if ($book['available'] < 1) { json_err("No copies of \"{$book['title']}\" available."); return; }

    // Check not already issued same book to same member
    $chk = $db->prepare(
        "SELECT id FROM issued_books WHERE member_id=? AND book_id=? AND status='Issued' LIMIT 1"
    );
    $chk->bind_param('ss', $memId, $bookId);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        json_err("This member already has \"{$book['title']}\" issued."); return;
    }
    $chk->close();

    // Insert issued record
    $stmt = $db->prepare(
        "INSERT INTO issued_books (member_id, book_id, issue_date, due_date, remarks, status)
         VALUES (?, ?, ?, ?, ?, 'Issued')"
    );
    $stmt->bind_param('sssss', $memId, $bookId, $issueDate, $dueDate, $remarks);
    if (!$stmt->execute()) {
        error_log('issueBook error: ' . $stmt->error);
        json_err('Issue failed.'); return;
    }
    $stmt->close();

    // Decrement available
    $upd = $db->prepare("UPDATE books SET available = available - 1 WHERE id=?");
    $upd->bind_param('s', $bookId);
    $upd->execute();
    $upd->close();

    // Increment member issued count
    $upd2 = $db->prepare("UPDATE members SET issued = issued + 1 WHERE id=?");
    $upd2->bind_param('s', $memId);
    $upd2->execute();
    $upd2->close();

    logActivity(
        'issue',
        "{$member['name']} issued \"{$book['title']}\"",
        "Book: $bookId · Member: $memId · Due: $dueDate"
    );

    json_ok(['message' => "\"{$book['title']}\" issued to {$member['name']}."]);
}

// ================================================================
//  CIRCULATION — RETURN
// ================================================================
function returnBook(): void {
    $db   = getDB();
    $data = body();

    $memId      = trim($data['memberId']   ?? '');
    $bookId     = trim($data['bookId']     ?? '');
    $returnDate = trim($data['returnDate'] ?? date('Y-m-d'));

    if (!$memId || !$bookId) {
        json_err('Member ID and Book ID are required.'); return;
    }

    // Find the active issued record
    $r = $db->prepare(
        "SELECT ib.id, ib.due_date, m.name AS member_name, b.title AS book_title
         FROM issued_books ib
         JOIN members m ON m.id = ib.member_id
         JOIN books   b ON b.id = ib.book_id
         WHERE ib.member_id=? AND ib.book_id=? AND ib.status IN ('Issued','Overdue')
         LIMIT 1"
    );
    $r->bind_param('ss', $memId, $bookId);
    $r->execute();
    $record = $r->get_result()->fetch_assoc();
    $r->close();

    if (!$record) {
        json_err("No active issued record found for Member '$memId' / Book '$bookId'."); return;
    }

    // Calculate fine
    $due     = new DateTime($record['due_date']);
    $ret     = new DateTime($returnDate);
    $days    = max(0, (int)$ret->diff($due)->format('%r%a') * -1);
    $fine    = $days * 5;

    // Update issued_books
    $upd = $db->prepare(
        "UPDATE issued_books SET status='Returned', return_date=?, fine_paid=? WHERE id=?"
    );
    $upd->bind_param('sdi', $returnDate, $fine, $record['id']);
    if (!$upd->execute()) {
        error_log('returnBook error: ' . $upd->error);
        json_err('Return update failed.'); return;
    }
    $upd->close();

    // Increment available
    $upd2 = $db->prepare("UPDATE books SET available = available + 1 WHERE id=?");
    $upd2->bind_param('s', $bookId);
    $upd2->execute();
    $upd2->close();

    // Decrement member issued count; add fine
    $upd3 = $db->prepare(
        "UPDATE members SET issued = GREATEST(0, issued - 1), fine = fine + ? WHERE id=?"
    );
    $upd3->bind_param('ds', $fine, $memId);
    $upd3->execute();
    $upd3->close();

    logActivity(
        'return',
        "{$record['member_name']} returned \"{$record['book_title']}\"",
        "Fine: ₹$fine · Days late: $days"
    );

    json_ok([
        'message'    => "\"{$record['book_title']}\" returned successfully.",
        'fine'       => $fine,
        'days_late'  => $days,
    ]);
}

function calcFine(): void {
    $db     = getDB();
    $memId  = trim($_GET['memberId'] ?? '');
    $bookId = trim($_GET['bookId']   ?? '');
    $retStr = trim($_GET['returnDate'] ?? date('Y-m-d'));

    if (!$memId || !$bookId) { json_err('Member ID and Book ID required.'); return; }

    $r = $db->prepare(
        "SELECT due_date FROM issued_books WHERE member_id=? AND book_id=? AND status IN ('Issued','Overdue') LIMIT 1"
    );
    $r->bind_param('ss', $memId, $bookId);
    $r->execute();
    $row = $r->get_result()->fetch_assoc();
    $r->close();

    if (!$row) { json_err('No active issued record found.'); return; }

    $due  = new DateTime($row['due_date']);
    $ret  = new DateTime($retStr);
    $days = max(0, (int)$ret->diff($due)->format('%r%a') * -1);
    $fine = $days * 5;

    json_ok(['fine' => $fine, 'days_late' => $days, 'due_date' => $row['due_date']]);
}

function waiveFine(): void {
    $db   = getDB();
    $data = body();
    $id   = trim($data['memberId'] ?? '');
    if (!$id) { json_err('Member ID required.'); return; }

    $stmt = $db->prepare("UPDATE members SET fine=0 WHERE id=?");
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $stmt->close();

    logActivity('return', "Fine waived for member $id", '');
    json_ok(['message' => "Fine cleared for member '$id'."]);
}

// ================================================================
//  OVERDUE  — auto-update status, then return list
// ================================================================
function getOverdue(): void {
    $db = getDB();

    // Auto-mark overdue
    $db->query(
        "UPDATE issued_books SET status='Overdue'
         WHERE status='Issued' AND due_date < CURDATE()"
    );

    $rows = [];
    $r    = $db->query(
        "SELECT ib.id, ib.member_id, m.name AS member_name,
                ib.book_id, b.title AS book_title,
                ib.issue_date, ib.due_date,
                DATEDIFF(CURDATE(), ib.due_date) AS days_overdue,
                DATEDIFF(CURDATE(), ib.due_date) * 5 AS fine
         FROM issued_books ib
         JOIN members m ON m.id = ib.member_id
         JOIN books   b ON b.id = ib.book_id
         WHERE ib.status='Overdue'
         ORDER BY ib.due_date ASC"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['overdue' => $rows, 'count' => count($rows)]);
}

// ================================================================
//  ACTIVITY LOG
// ================================================================
function getActivity(): void {
    $db   = getDB();
    $rows = [];
    $lim  = min(100, max(1, (int)($_GET['limit'] ?? 20))); // FIX: clamp limit to prevent abuse
    $r    = $db->query(
        "SELECT id, type, description, detail, created_at
         FROM activity_log ORDER BY created_at DESC LIMIT $lim"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['activity' => $rows]);
}

// ================================================================
//  SEARCH
//  FIX: replaced raw string interpolation with prepared statements
// ================================================================
function searchAll(): void {
    $db = getDB();
    $q  = '%' . trim($_GET['q'] ?? '') . '%';

    $books = [];
    $stmt = $db->prepare(
        "SELECT id, title, author, cat, copies, available
         FROM books WHERE title LIKE ? OR author LIKE ? OR id LIKE ?
         LIMIT 20"
    );
    $stmt->bind_param('sss', $q, $q, $q);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $books[] = $row;
    $stmt->close();

    $members = [];
    $stmt2 = $db->prepare(
        "SELECT id, name, type, branch, issued, fine
         FROM members WHERE name LIKE ? OR id LIKE ?
         LIMIT 20"
    );
    $stmt2->bind_param('ss', $q, $q);
    $stmt2->execute();
    $r2 = $stmt2->get_result();
    while ($row = $r2->fetch_assoc()) $members[] = $row;
    $stmt2->close();

    json_ok(['books' => $books, 'members' => $members]);
}

// ================================================================
//  REPORTS
// ================================================================
function reportCirculation(): void {
    $db   = getDB();
    $rows = [];
    $r    = $db->query(
        "SELECT b.id, b.title, b.cat,
                COUNT(ib.id)            AS times_issued,
                b.copies - b.available  AS currently_out,
                b.available
         FROM books b
         LEFT JOIN issued_books ib ON ib.book_id = b.id
         GROUP BY b.id ORDER BY times_issued DESC"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['data' => $rows]);
}

function reportInventory(): void {
    $db   = getDB();
    $rows = [];
    $r    = $db->query(
        "SELECT cat,
                SUM(copies)    AS total,
                SUM(available) AS available,
                SUM(copies - available) AS issued
         FROM books GROUP BY cat ORDER BY total DESC"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['data' => $rows]);
}

function reportFines(): void {
    $db   = getDB();
    $rows = [];
    $r    = $db->query(
        "SELECT id, name, branch, fine FROM members WHERE fine > 0 ORDER BY fine DESC"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    $total = 0;
    $t = $db->query("SELECT SUM(fine) AS t FROM members");
    if ($row = $t->fetch_assoc()) $total = $row['t'] ?? 0;
    json_ok(['data' => $rows, 'total' => $total]);
}

function reportPopular(): void {
    $db   = getDB();
    $rows = [];
    $r    = $db->query(
        "SELECT b.id, b.title, b.author, b.cat,
                COUNT(ib.id) AS times_issued
         FROM books b
         LEFT JOIN issued_books ib ON ib.book_id = b.id
         GROUP BY b.id ORDER BY times_issued DESC LIMIT 10"
    );
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    json_ok(['data' => $rows]);
}

function reportMonthly(): void {
    $db  = getDB();
    $row = [];

    $q = $db->query("SELECT COUNT(*) AS c FROM books");
    $row['total_books'] = (int)$q->fetch_assoc()['c'];

    $q = $db->query("SELECT COUNT(*) AS c FROM members");
    $row['total_members'] = (int)$q->fetch_assoc()['c'];

    $q = $db->query("SELECT COUNT(*) AS c FROM issued_books WHERE status IN ('Issued','Overdue')");
    $row['books_issued'] = (int)$q->fetch_assoc()['c'];

    $q = $db->query("SELECT SUM(available) AS s FROM books");
    $row['books_available'] = (int)$q->fetch_assoc()['s'];

    $q = $db->query("SELECT SUM(fine) AS s FROM members");
    $row['total_fines'] = (float)$q->fetch_assoc()['s'];

    $q = $db->query("SELECT COUNT(*) AS c FROM issued_books WHERE status='Overdue'");
    $row['overdue_count'] = (int)$q->fetch_assoc()['c'];

    $q = $db->query(
        "SELECT COUNT(*) AS c FROM issued_books
         WHERE MONTH(issue_date)=MONTH(CURDATE()) AND YEAR(issue_date)=YEAR(CURDATE())"
    );
    $row['issued_this_month'] = (int)$q->fetch_assoc()['c'];

    json_ok(['data' => $row]);
}

// ================================================================
//  ADMIN MANAGEMENT — REGISTER NEW ADMIN
// ================================================================
function registerAdmin(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_err('POST method required.', 405);
        return;
    }

    $db   = getDB();
    $data = body();

    $name     = trim($data['name']     ?? '');
    $email    = trim($data['email']    ?? '');
    $password = trim($data['password'] ?? '');
    $dob      = trim($data['dob']      ?? '');

    // Validation
    if (!$name || !$email || !$password) {
        json_err('Name, Email, and Password are required.');
        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_err('Invalid email format.');
        return;
    }

    if (strlen($password) < 6) {
        json_err('Password must be at least 6 characters long.');
        return;
    }

    // Check if email already exists
    $check = $db->prepare("SELECT id FROM admins WHERE email = ?");
    $check->bind_param('s', $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        json_err('Email address already registered.');
        $check->close();
        return;
    }
    $check->close();

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new admin
    $stmt = $db->prepare(
        "INSERT INTO admins (name, email, password, dob, status) VALUES (?, ?, ?, ?, 'Active')"
    );

    if (!$stmt) {
        json_err('Database error: ' . $db->error, 500);
        return;
    }

    $stmt->bind_param('ssss', $name, $email, $hashedPassword, $dob);

    if ($stmt->execute()) {
        $newAdminId = $db->insert_id;
        $stmt->close();

        logActivity(
            'add_member',
            "New admin registered: $name",
            "Admin ID: $newAdminId · Email: $email"
        );

        json_ok([
            'message' => "Admin '$name' registered successfully.",
            'admin_id' => $newAdminId,
            'email' => $email,
        ]);
    } else {
        json_err('Failed to register admin: ' . $stmt->error, 500);
        $stmt->close();
    }
}

// ================================================================
//  PASSWORD RESET — SEND OTP
// ================================================================
function sendOtp(): void {
    session_start();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_err('POST method required.', 405);
        return;
    }

    $data = body();
    $email = trim($data['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_err('Invalid email format.');
        return;
    }

    $otp = trim($data['otp'] ?? '');
    if (!$otp || strlen($otp) !== 6 || !ctype_digit($otp)) {
        json_err('Invalid OTP format.');
        return;
    }

    // Store OTP in session (expires in 10 minutes)
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_email'] = $email;
    $_SESSION['otp_time'] = time();
    $_SESSION['otp_expires'] = time() + (10 * 60); // 10 minutes

    // In production, you would send email here using mail() or a mail service
    // For demo, we just store it in session
    json_ok([
        'message' => "OTP sent to $email",
        'demo_otp' => $otp // Remove this in production
    ]);
}

// ================================================================
//  PASSWORD RESET — VERIFY OTP
// ================================================================
function verifyOtp(): void {
    session_start();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_err('POST method required.', 405);
        return;
    }

    $data = body();
    $otp = trim($data['otp'] ?? '');

    if (!$otp || strlen($otp) !== 6 || !ctype_digit($otp)) {
        json_err('Invalid OTP format.');
        return;
    }

    // Check if OTP exists in session
    if (empty($_SESSION['otp']) || empty($_SESSION['otp_expires'])) {
        json_err('No OTP request found. Please request a new OTP.');
        return;
    }

    // Check if OTP has expired
    if (time() > $_SESSION['otp_expires']) {
        unset($_SESSION['otp']);
        unset($_SESSION['otp_email']);
        unset($_SESSION['otp_time']);
        unset($_SESSION['otp_expires']);
        json_err('OTP has expired. Please request a new OTP.');
        return;
    }

    // Verify OTP
    if ($otp === $_SESSION['otp']) {
        $_SESSION['otp_verified'] = true;
        json_ok(['message' => 'OTP verified successfully.']);
    } else {
        json_err('Invalid OTP. Please try again.');
    }
}

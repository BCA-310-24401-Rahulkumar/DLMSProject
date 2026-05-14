<?php
// ================================================================
//  test_connection.php
//  Place this in the SAME folder as api.php and db.php
//  Then visit: http://localhost/library/test_connection.php
//  It will tell you EXACTLY what is wrong
// ================================================================
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Library — Connection Diagnostic</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; padding: 20px; background: #f5f0e8; }
  h1   { color: #1e2d4a; font-size: 1.4rem; }
  .check { background: #fff; border-radius: 10px; padding: 16px 20px; margin-bottom: 14px; border-left: 5px solid #ccc; }
  .ok   { border-color: #4a6741; }
  .fail { border-color: #b84c2a; }
  .warn { border-color: #c9a84c; }
  .label { font-weight: bold; font-size: 1rem; }
  .ok   .label::before { content: "✅  "; }
  .fail .label::before { content: "❌  "; }
  .warn .label::before { content: "⚠️  "; }
  .detail { margin-top: 8px; font-size: 0.88rem; color: #555; background: #f9f9f9; padding: 8px 12px; border-radius: 6px; }
  .fix    { margin-top: 8px; font-size: 0.88rem; color: #b84c2a; font-weight: bold; }
  code { background: #eee; padding: 2px 6px; border-radius: 4px; font-size: 0.85rem; }
</style>
</head>
<body>
<h1>🔍 Digital Library — Connection Diagnostic</h1>
<p style="color:#666;font-size:0.9rem">Running checks… visit this page via <strong>http://localhost/library/test_connection.php</strong></p>

<?php

// ── CHECK 1: PHP is running ──────────────────────────────────────
echo '<div class="check ok">';
echo '<div class="label">PHP is running</div>';
echo '<div class="detail">PHP version: ' . PHP_VERSION . '</div>';
echo '</div>';

// ── CHECK 2: db.php exists ──────────────────────────────────────
if (file_exists('db.php')) {
    echo '<div class="check ok">';
    echo '<div class="label">db.php found in same folder</div>';
    echo '</div>';
} else {
    echo '<div class="check fail">';
    echo '<div class="label">db.php NOT found</div>';
    echo '<div class="detail">db.php must be in the same folder as this file.</div>';
    echo '<div class="fix">Fix: Copy db.php into C:\xampp\htdocs\library\</div>';
    echo '</div>';
}

// ── CHECK 3: api.php exists ─────────────────────────────────────
if (file_exists('api.php')) {
    echo '<div class="check ok">';
    echo '<div class="label">api.php found in same folder</div>';
    echo '</div>';
} else {
    echo '<div class="check fail">';
    echo '<div class="label">api.php NOT found</div>';
    echo '<div class="fix">Fix: Copy api.php into C:\xampp\htdocs\library\</div>';
    echo '</div>';
}

// ── CHECK 4: MySQL extension available ──────────────────────────
if (extension_loaded('mysqli')) {
    echo '<div class="check ok">';
    echo '<div class="label">mysqli extension is enabled</div>';
    echo '</div>';
} else {
    echo '<div class="check fail">';
    echo '<div class="label">mysqli extension is DISABLED</div>';
    echo '<div class="fix">Fix: Open php.ini in XAMPP, find ;extension=mysqli and remove the semicolon. Restart Apache.</div>';
    echo '</div>';
}

// ── CHECK 5: MySQL connection ────────────────────────────────────
$host = 'localhost';
$user = 'root';
$pass = '';
$name = 'digital_library';

$conn = @new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    echo '<div class="check fail">';
    echo '<div class="label">Cannot connect to MySQL server</div>';
    echo '<div class="detail">Error: ' . htmlspecialchars($conn->connect_error) . '</div>';
    echo '<div class="fix">Fix: Open XAMPP Control Panel → Click START next to MySQL. Make sure it turns green.</div>';
    echo '</div>';
} else {
    echo '<div class="check ok">';
    echo '<div class="label">MySQL server is running and reachable</div>';
    echo '<div class="detail">Connected as: <code>root@localhost</code></div>';
    echo '</div>';

    // ── CHECK 6: Database exists ─────────────────────────────────
    $res = $conn->query("SHOW DATABASES LIKE 'digital_library'");
    if ($res && $res->num_rows > 0) {
        echo '<div class="check ok">';
        echo '<div class="label">Database <code>digital_library</code> exists</div>';
        echo '</div>';

        $conn->select_db('digital_library');

        // ── CHECK 7: Tables exist ─────────────────────────────────
        $tables = ['books', 'members', 'issued_books', 'activity_log'];
        $missing = [];
        foreach ($tables as $t) {
            $r = $conn->query("SHOW TABLES LIKE '$t'");
            if (!$r || $r->num_rows === 0) $missing[] = $t;
        }

        if (empty($missing)) {
            echo '<div class="check ok">';
            echo '<div class="label">All 4 tables exist (books, members, issued_books, activity_log)</div>';
            echo '</div>';
        } else {
            echo '<div class="check fail">';
            echo '<div class="label">Missing tables: ' . implode(', ', $missing) . '</div>';
            echo '<div class="fix">Fix: Go to phpMyAdmin → click digital_library → SQL tab → paste and run the CREATE TABLE statements from library_db.sql</div>';
            echo '</div>';
        }

        // ── CHECK 8: Can insert and read ─────────────────────────
        $testId = 'TEST-' . time();
        $ins = $conn->query(
            "INSERT INTO books (id, title, author, cat, copies, available)
             VALUES ('$testId', 'Test Book', 'Diagnostic', 'General', 1, 1)"
        );
        if ($ins) {
            $conn->query("DELETE FROM books WHERE id='$testId'");
            echo '<div class="check ok">';
            echo '<div class="label">INSERT and DELETE to books table work perfectly</div>';
            echo '<div class="detail">Your database is fully functional. Adding books from the UI will work.</div>';
            echo '</div>';
        } else {
            echo '<div class="check fail">';
            echo '<div class="label">Cannot INSERT into books table</div>';
            echo '<div class="detail">MySQL error: ' . htmlspecialchars($conn->error) . '</div>';
            echo '</div>';
        }

    } else {
        echo '<div class="check fail">';
        echo '<div class="label">Database <code>digital_library</code> does NOT exist</div>';
        echo '<div class="fix">Fix: Open phpMyAdmin → SQL tab at the top → paste this and click Go:<br><br>
        <code>CREATE DATABASE digital_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;</code></div>';
        echo '</div>';
    }

    $conn->close();
}

// ── CHECK 9: URL check ───────────────────────────────────────────
$url = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
if (strpos($url, 'localhost') !== false || strpos($url, '127.0.0.1') !== false) {
    echo '<div class="check ok">';
    echo '<div class="label">You are accessing via localhost (correct)</div>';
    echo '<div class="detail">URL: <code>' . htmlspecialchars($url) . '</code></div>';
    echo '</div>';
} else {
    echo '<div class="check warn">';
    echo '<div class="label">Not accessing via localhost</div>';
    echo '<div class="detail">Current URL: <code>' . htmlspecialchars($url) . '</code></div>';
    echo '<div class="fix">Your HTML file must also be opened via http://localhost/library/ — NOT by double-clicking it.</div>';
    echo '</div>';
}
?>

<hr style="margin:28px 0;border:none;border-top:1px solid #ddd">
<p style="color:#888;font-size:0.82rem">
  Once all checks are green, open:
  <strong>http://localhost/library/index.php</strong><br>
  Then try Add Book — it will save directly to MySQL.
</p>
</body>
</html>

<?php
session_start();
require_once 'db.php';

const ADMIN_EMAIL = 'rahul@gmail.com';
const ADMIN_PASSWORD = '12345';
const ADMIN_DOB = '2004-09-01'; // Current admin date of birth

function connectDB(): mysqli {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if ($db->connect_error) {
        throw new RuntimeException('Unable to connect to the database. Please verify your connection settings.');
    }
    $db->set_charset('utf8mb4');
    return $db;
}

function validatePasswordStrength(string $password): array {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
        $errors[] = 'Password must contain at least one special character (!@#$%^&*).';
    }
    
    return $errors;
}

function saveDashboardMetrics(mysqli $db, array $stats): void {
    $stmt = $db->prepare(
        "INSERT INTO dashboard (metric_key, metric_label, metric_value, details)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE metric_value = VALUES(metric_value), details = VALUES(details), updated_at = CURRENT_TIMESTAMP"
    );
    if (! $stmt) {
        return;
    }

    $metrics = [
        ['total_books',   'Total Books',   (string)$stats['books'],   'Number of books in inventory'],
        ['total_members', 'Total Members', (string)$stats['members'], 'Registered library members'],
        ['issued_books',  'Issued Now',    (string)$stats['issued'],  'Books currently issued'],
        ['overdue_books', 'Overdue',       (string)$stats['overdue'], 'Books past due date'],
    ];

    foreach ($metrics as [$key, $label, $value, $details]) {
        $stmt->bind_param('ssss', $key, $label, $value, $details);
        $stmt->execute();
    }
    $stmt->close();
}

function getAdminByEmail(mysqli $db, string $email): ?array {
    $stmt = $db->prepare("SELECT id, name, email, password, status FROM admins WHERE email = ? LIMIT 1");
    if (! $stmt) {
        return null;
    }

    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $admin ?: null;
}

$loginError = '';
$statusMessage = '';
$loggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$adminPassword = $_SESSION['admin_password_override'] ?? ADMIN_PASSWORD;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $otpVerified = trim((string)($_POST['otp_verified'] ?? '0')) === '1';
    $newPassword = trim((string)($_POST['new_password'] ?? ''));
    $confirmPassword = trim((string)($_POST['confirm_password'] ?? ''));

    if (! $otpVerified) {
        $loginError = 'Please verify your email with OTP before resetting the password.';
    } elseif ($newPassword === '') {
        $loginError = 'New password cannot be empty.';
    } elseif ($newPassword !== $confirmPassword) {
        $loginError = 'Passwords do not match. Please try again.';
    } else {
        $passwordErrors = validatePasswordStrength($newPassword);
        if (! empty($passwordErrors)) {
            $loginError = 'Password does not meet requirements: ' . implode(' ', $passwordErrors);
        } else {
            try {
                $db = connectDB();
                
                // Get email from OTP session
                $resetEmail = $_SESSION['otp_email'] ?? '';
                
                if (!$resetEmail) {
                    $loginError = 'Session expired. Please request a new OTP.';
                } else {
                    // Hash the new password
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    
                    // Update password in admins table
                    $stmt = $db->prepare("UPDATE admins SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE email = ?");
                    if ($stmt) {
                        $stmt->bind_param('ss', $hashedPassword, $resetEmail);
                        if ($stmt->execute()) {
                            if ($stmt->affected_rows > 0) {
                                // Update session for backwards compatibility
                                $_SESSION['admin_password_override'] = $newPassword;
                                $adminPassword = $newPassword;
                                
                                // Clear OTP session data
                                unset($_SESSION['otp']);
                                unset($_SESSION['otp_email']);
                                unset($_SESSION['otp_time']);
                                unset($_SESSION['otp_expires']);
                                unset($_SESSION['otp_verified']);
                                
                                $statusMessage = 'Password reset successful. Use your new password to login.';
                            } else {
                                $loginError = 'Email not found in admin records.';
                            }
                        } else {
                            $loginError = 'Failed to update password: ' . $stmt->error;
                        }
                        $stmt->close();
                    } else {
                        $loginError = 'Database error: ' . $db->error;
                    }
                }
                
                $db->close();
            } catch (Throwable $e) {
                $loginError = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login']) && !isset($_POST['reset_password'])) {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    if ($email === '') {
        $loginError = 'Email is required.';
    } elseif ($password === '') {
        $loginError = 'Password is required.';
    } else {
        try {
            $db = connectDB();
            $adminRecord = null;

            if ($db->query("SHOW TABLES LIKE 'admins'")->num_rows > 0) {
                $adminRecord = getAdminByEmail($db, $email);
            }

            if ($adminRecord && $adminRecord['status'] === 'Active' && password_verify($password, $adminRecord['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_email'] = $adminRecord['email'];
                $_SESSION['admin_name'] = $adminRecord['name'];
                $loggedIn = true;
            } elseif ($email === ADMIN_EMAIL && $password === $adminPassword) {
                $_SESSION['admin_logged_in'] = true;
                $loggedIn = true;
            } else {
                $loginError = 'Invalid credentials. Please try again.';
            }

            $db->close();
        } catch (Throwable $e) {
            $loginError = 'Unable to authenticate with the database. Please check connection settings.';
        }
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged_in']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_name']);
    $loggedIn = false;
}

$stats = [
    'books' => 0,
    'members' => 0,
    'issued' => 0,
    'overdue' => 0,
    'activities' => [],
];
$errorMessage = '';

if ($loggedIn) {
    try {
        $db = connectDB();

        $result = $db->query('SELECT COUNT(*) AS total FROM books');
        $stats['books'] = (int)$result->fetch_assoc()['total'];
        $result->free();

        $result = $db->query('SELECT COUNT(*) AS total FROM members');
        $stats['members'] = (int)$result->fetch_assoc()['total'];
        $result->free();

        $result = $db->query("SELECT COUNT(*) AS total FROM issued_books WHERE status IN ('Issued','Overdue')");
        $stats['issued'] = (int)$result->fetch_assoc()['total'];
        $result->free();

        $result = $db->query("SELECT COUNT(*) AS total FROM issued_books WHERE status = 'Overdue' AND return_date IS NULL");
        $stats['overdue'] = (int)$result->fetch_assoc()['total'];
        $result->free();

        if ($db->query("SHOW TABLES LIKE 'dashboard'")->num_rows > 0) {
            saveDashboardMetrics($db, $stats);
        }

        $result = $db->query(
            "SELECT ib.issue_date, ib.due_date, ib.status, m.name AS member_name, b.title AS book_title
             FROM issued_books ib
             LEFT JOIN members m ON m.id = ib.member_id
             LEFT JOIN books b ON b.id = ib.book_id
             ORDER BY ib.issue_date DESC
             LIMIT 6"
        );
        while ($row = $result->fetch_assoc()) {
            $stats['activities'][] = $row;
        }
        $result->free();

        $db->close();
    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Library</title>
<style>
  :root {
    --bg: #eff3f6;
    --navy: #102a43;
    --teal: #256d85;
    --gold: #c79f47;
    --cream: #f7f5ef;
    --card: #ffffff;
    --text: #1f2937;
    --muted: #607080;
    --danger: #b84c2a;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0; min-height: 100vh;
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
    background:
      radial-gradient(700px 300px at 10% 20%, rgba(199,159,71,0.06), transparent 16%),
      radial-gradient(600px 240px at 85% 40%, rgba(37,109,133,0.04), transparent 14%),
      linear-gradient(180deg, #f6ffd6 0%, #b0b543af 20%, #f8fbf0 55%, #ffffff 100%);
  }
  body::before {
    content: '';
    position: fixed; inset: 0;
    background: linear-gradient(180deg, rgba(255,255,255,0.6), transparent 40%);
    pointer-events: none;
  }
  a { color: inherit; text-decoration: none; }
  .page {
    position: relative; z-index: 1;
    max-width: 1180px; margin: 0 auto; padding: 32px 24px 42px;
  }
  .hero {
    margin-bottom: 28px;
    padding: 28px 30px;
    border-radius: 28px;
    background: rgba(255,255,255,0.9);
    border: 1px solid rgba(16,42,67,0.08);
    box-shadow: 0 18px 40px rgba(16,42,67,0.08);
  }
  .hero h1 {
    margin: 0 0 10px;
    font-size: clamp(2rem, 3.5vw, 3.4rem);
    letter-spacing: -0.04em;
    line-height: 1.05;
  }
  .hero p {
    margin: 0;
    color: var(--muted);
    font-size: 1rem;
    max-width: 760px;
  }
  header {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
    gap: 18px; margin-bottom: 32px;
    padding: 28px 28px 24px;
    background: rgba(255,255,255,0.85);
    border: 1px solid rgba(16,42,67,0.08);
    border-radius: 28px;
    box-shadow: 0 28px 70px rgba(16,42,67,0.08);
  }
  .brand { display: inline-flex; align-items: center; gap: 14px; font-family: 'Playfair Display', serif; }
  .brand span {
    width: 52px; height: 52px;
    display: grid; place-items: center;
    font-size: 1.5rem; background: linear-gradient(135deg, var(--gold), rgba(200, 157, 65, 0.7));
    border-radius: 16px; color: #fff;
  }
  .brand strong { font-size: 1.65rem; letter-spacing: -0.03em; }
  .brand p { margin: 4px 0 0; font-size: 0.95rem; color: var(--muted); }
  .card {
    background: rgba(255,255,255,0.96);
    border-radius: 26px;
    border: 1px solid rgba(16,42,67,0.08);
    box-shadow: 0 24px 50px rgba(16,42,67,0.08);
    overflow: hidden;
  }
  .card-inner { padding: 30px; }
  .login-wrapper {
    min-height: calc(100vh - 40px);
    display: grid;
    place-items: center;
    padding: 24px;
  }
  .login-panel {
    width: min(520px, 100%);
  }
  .form-group { margin-bottom: 18px; }
  label { display: block; font-size: 0.9rem; margin-bottom: 10px; color: var(--muted); }
  input[type="email"], input[type="password"] {
    width: 100%; padding: 16px 18px; border: 1px solid #d9dbe0; border-radius: 16px;
    background: #f9fafb; font-size: 1rem; color: var(--text);
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  input[type="email"]:focus, input[type="password"]:focus {
    outline: none; border-color: var(--teal); box-shadow: 0 0 0 4px rgba(37,109,133,0.12);
  }
  .btn {
    display: inline-flex; align-items: center; justify-content: center;
    gap: 10px; padding: 14px 20px; border: none; border-radius: 16px;
    font-size: 0.95rem; font-weight: 700; cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s, background-color 0.2s;
  }
  .btn:hover { transform: translateY(-1px); }
  .btn-primary { background: var(--navy); color: #fff; box-shadow: 0 14px 28px rgba(16,42,67,0.18); }
  .btn-secondary { background: #fff; color: var(--navy); border: 1px solid rgba(16,42,67,0.12); }
  .btn-danger { background: var(--danger); color: #fff; }
  .alert { padding: 18px 20px; border-radius: 18px; margin-bottom: 22px; background: #ffefef; color: var(--danger); border: 1px solid rgba(184,76,42,0.22); }
  .stats-grid {
    display: grid; grid-template-columns: repeat(auto-fit,minmax(210px,1fr)); gap: 20px;
    margin-bottom: 28px;
  }
  .stat-box {
    background: linear-gradient(180deg, #ffffff 0%, #fcfaf4 100%);
    border-radius: 24px; padding: 28px 26px;
    border: 1px solid rgba(16,42,67,0.08);
    box-shadow: 0 20px 40px rgba(16,42,67,0.06);
  }
  .stat-box h3 { margin: 0 0 8px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.12em; color: var(--muted); }
  .stat-box strong { font-size: 3rem; line-height: 1; display: block; margin-top: 6px; letter-spacing: -0.04em; }
  .dashboard-grid { display: grid; grid-template-columns: 2.1fr 0.9fr; gap: 24px; }
  .activity-list { list-style: none; margin: 0; padding: 0; }
  .activity-list li {
    background: #f9fafb;
    border-radius: 18px;
    padding: 18px 20px;
    margin-bottom: 14px;
    border: 1px solid rgba(16,42,67,0.06);
  }
  .activity-list li:last-child { margin-bottom: 0; }
  .activity-meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; font-size: 0.9rem; color: var(--muted); }
  .activity-list strong { display: block; margin-bottom: 8px; font-size: 1rem; }
  .logout { margin-top: 20px; }
  .forgot-container { margin-top: 12px; padding: 18px 18px 16px; border: 1px dashed rgba(16,42,67,0.18); border-radius: 18px; background: rgba(248,249,250,0.9); }
  .password-toggle { color: var(--teal); font-weight: 700; cursor: pointer; background: none; border: none; padding: 0; font-size: 1.05rem; }
  .forgot-panel { display: none; margin-top: 14px; }
  .forgot-panel.show { display: block; }
  .reset-panel { display: none; margin-top: 18px; }
  .reset-panel.show { display: block; }
  .forgot-note { color: var(--muted); font-size: 0.9rem; margin-top: 12px; }
  .forgot-message { margin-top: 12px; font-size: 0.95rem; color: var(--navy); }
  code { background: rgba(16,42,67,0.05); padding: 2px 6px; border-radius: 6px; font-size: 0.92rem; }
  
  /* Password Validation Styles */
  .password-requirements { background: #f0f4f8; border: 1px solid rgba(16,42,67,0.12); border-radius: 12px; padding: 14px 16px; margin-top: 10px; }
  .password-requirements h4 { margin: 0 0 12px; font-size: 0.85rem; color: var(--navy); }
  .requirement { display: flex; align-items: center; gap: 8px; font-size: 0.85rem; margin-bottom: 8px; color: #888; }
  .requirement.met { color: #2e7d32; font-weight: 600; }
  .requirement.unmet { color: #b84c2a; }
  .requirement-icon { font-size: 1rem; }
  .otp-section { display: none; margin-top: 18px; }
  .otp-section.show { display: block; }
  .otp-hint { color: var(--muted); font-size: 0.85rem; margin-top: 8px; margin-bottom: 0; }
  .dummy-otp { margin-top: 14px; padding: 14px; background: #ecfdf5; border: 1px solid rgba(15,118,110,0.2); border-radius: 10px; }
  
  /* Modal Styles */
  .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; place-items: center; }
  .modal.show { display: grid; }
  .modal-content { background: white; border-radius: 28px; width: min(520px, 90%); max-height: 85vh; overflow-y: auto; box-shadow: 0 28px 70px rgba(16,42,67,0.2); }
  .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 28px 30px 20px; border-bottom: 1px solid rgba(16,42,67,0.08); }
  .modal-header h2 { margin: 0; font-size: 1.5rem; }
  .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--muted); }
  .modal-close:hover { color: var(--text); }
  .modal-body { padding: 24px 30px; }
  .modal-footer { padding: 20px 30px; border-top: 1px solid rgba(16,42,67,0.08); display: flex; gap: 12px; }
  .modal-footer button { flex: 1; }
  
  @media (max-width: 900px) {
    .stats-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .dashboard-grid { grid-template-columns: 1fr; }
  }
  @media (max-width: 640px) {
    .page { padding: 22px 16px 30px; }
    header { flex-direction: column; align-items: stretch; }
    .brand strong { font-size: 1.4rem; }
    .dashboard-grid { gap: 18px; }
  }
</style>
</head>
<body>
<div class="page">
  <section class="hero">
    <h1>DIGITAL LIBRARY MANAGEMENT SYSTEM</h1>
    <p>Access your books, members, and activity summaries from one centralized administration interface.</p>
  </section>
  <?php if ($loggedIn) : ?>
    <header>
      <div class="brand">
        <span>📚</span>
        <div>
          <strong>Library Admin</strong>
          <p>Secure dashboard connected to your database</p>
        </div>
      </div>
      <div style="display:flex;gap:14px;flex-wrap:wrap;">
        <button class="btn btn-secondary" onclick="openRegisterAdminModal()">+ Register New Admin</button>
        <a class="btn btn-secondary" href="index.php">Open Main App</a>
      </div>
    </header>
  <?php endif; ?>

  <?php if (! $loggedIn) : ?>
    <div class="login-wrapper">
      <div class="card login-panel">
        <div class="card-inner">
          <h2 style="margin-top:0;">Admin Login</h2>
        <p style="color:var(--muted);margin-bottom:24px;">Sign in with the administrator account to view library statistics.</p>
        <?php if ($loginError) : ?>
          <div class="alert"><?= htmlspecialchars($loginError) ?></div>
        <?php endif; ?>
        <?php if ($statusMessage) : ?>
          <div class="alert" style="background:#ecfdf5;color:#0f766e;border-color:rgba(15,118,110,0.22);">
            <?= htmlspecialchars($statusMessage) ?>
          </div>
        <?php endif; ?>
        <form method="post" action="/library/dashboard.php">
          <div class="form-group">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" placeholder="admin@library.local" required>
          </div>
          <div class="form-group">
            <div class="field-inline">
              <label for="password">Password</label>
              <button type="button" class="password-toggle" onclick="togglePasswordVisibility()">👁️</button>
            </div>
            <input id="password" name="password" type="password" placeholder="Enter password" required>
          </div>
          <div class="forgot-container">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;">
              <strong style="font-size:0.95rem;color:var(--text);">Forgot password?</strong>
              <button type="button" id="forgotButton" class="btn btn-secondary" onclick="toggleForgotPanel()">Forgot password?</button>
            </div>
            <div id="forgotPanel" class="forgot-panel">
              <div id="emailSection">
                <div class="form-group">
                  <label for="resetEmail">Email Address</label>
                  <input id="resetEmail" name="reset_email" type="email" placeholder="Enter your admin email">
                </div>
                <button type="button" class="btn btn-primary" onclick="sendOtp()">Send OTP</button>
              </div>
              <div id="otpSection" class="otp-section">
                <div class="form-group">
                  <label for="otpCode">Enter OTP</label>
                  <input id="otpCode" name="otp_code" type="text" placeholder="Enter 6-digit OTP" maxlength="6">
                  <p class="otp-hint">An OTP has been sent to your registered email address.</p>
                  <div id="dummyOtpDisplay" class="dummy-otp" style="display: none;">
                    <p style="margin: 10px 0 8px; font-size: 0.9rem; color: var(--navy); font-weight: 600;">Test OTP (Demo):</p>
                    <div style="background: #f0f4f8; padding: 12px; border-radius: 8px; text-align: center; font-family: monospace; font-size: 1.2rem; color: var(--navy); font-weight: 700; letter-spacing: 2px;" id="otpValue"></div>
                  </div>
                </div>
                <button type="button" class="btn btn-primary" onclick="verifyOtp()">Verify OTP</button>
              </div>
              <div id="resetPanel" class="reset-panel">
                <div class="form-group">
                  <label for="newPassword">New Password *</label>
                  <input id="newPassword" name="new_password" type="password" placeholder="Create new password" oninput="validatePassword()">
                  <div class="password-requirements">
                    <h4>Password Requirements:</h4>
                    <div class="requirement unmet" id="req-length"><span class="requirement-icon">✓</span> At least 8 characters</div>
                    <div class="requirement unmet" id="req-upper"><span class="requirement-icon">✓</span> One uppercase letter (A-Z)</div>
                    <div class="requirement unmet" id="req-lower"><span class="requirement-icon">✓</span> One lowercase letter (a-z)</div>
                    <div class="requirement unmet" id="req-number"><span class="requirement-icon">✓</span> One number (0-9)</div>
                    <div class="requirement unmet" id="req-special"><span class="requirement-icon">✓</span> One special character (!@#$%^&*)</div>
                  </div>
                  <div class="password-error" id="passwordError"></div>
                </div>
                <div class="form-group">
                  <label for="confirmPassword">Confirm Password *</label>
                  <input id="confirmPassword" name="confirm_password" type="password" placeholder="Re-enter password" oninput="validatePassword()">
                </div>
                <button type="submit" name="reset_password" class="btn btn-primary" id="setPasswordBtn" disabled>Reset Password</button>
                <p class="forgot-note">After resetting your password, use it to login above.</p>
              </div>
              <p id="forgotMessage" class="forgot-message"></p>
            </div>
          </div>
          <input type="hidden" id="otpVerified" name="otp_verified" value="0">
          <input type="hidden" name="login" value="1">
          <button type="submit" class="btn btn-primary">Sign In</button>
        </form>
      </div>
    </div>
  <?php else : ?>
    <?php if ($errorMessage) : ?>
      <div class="alert"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <div class="stats-grid">
      <div class="stat-box">
        <h3>Total Books</h3>
        <strong><?= htmlspecialchars($stats['books']) ?></strong>
      </div>
      <div class="stat-box">
        <h3>Total Members</h3>
        <strong><?= htmlspecialchars($stats['members']) ?></strong>
      </div>
      <div class="stat-box">
        <h3>Issued Now</h3>
        <strong><?= htmlspecialchars($stats['issued']) ?></strong>
      </div>
      <div class="stat-box">
        <h3>Overdue</h3>
        <strong><?= htmlspecialchars($stats['overdue']) ?></strong>
      </div>
    </div>

    <div class="dashboard-grid">
      <div class="card">
        <div class="card-inner">
          <h2 style="margin-top:0;">Recent Activity</h2>
          <?php if (empty($stats['activities'])) : ?>
            <p style="color:var(--muted);">No recent transactions available.</p>
          <?php else : ?>
            <ul class="activity-list">
              <?php foreach ($stats['activities'] as $item) : ?>
                <li>
                  <strong><?= htmlspecialchars($item['member_name'] ?: 'Unknown member') ?> issued "<?= htmlspecialchars($item['book_title'] ?: 'Unknown book') ?>"</strong>
                  <div class="activity-meta">
                    <span><?= htmlspecialchars($item['issue_date']) ?> → <?= htmlspecialchars($item['due_date']) ?></span>
                    <span><?= htmlspecialchars($item['status']) ?></span>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
      <div class="card">
        <div class="card-inner">
          <h2 style="margin-top:0;">Quick Notes</h2>
          <p style="color:var(--muted);line-height:1.75;">This page uses the database connection settings from <code>db.php</code>. To change the library connection, update the credentials there.</p>
          <p style="margin-top:20px;"><a class="btn btn-danger logout" href="dashboard.php?logout=1">Logout</a></p>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Register Admin Modal -->
  <div id="registerAdminModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h2>Register New Admin</h2>
        <button class="modal-close" onclick="closeRegisterAdminModal()">&times;</button>
      </div>
      <div class="modal-body">
        <div id="registerMessage"></div>
        <form id="registerAdminForm" onsubmit="submitRegisterAdmin(event)">
          <div class="form-group">
            <label for="adminName">Full Name *</label>
            <input id="adminName" name="name" type="text" placeholder="Enter admin name" required>
          </div>
          <div class="form-group">
            <label for="adminEmail">Email Address *</label>
            <input id="adminEmail" name="email" type="email" placeholder="admin@library.local" required>
          </div>
          <div class="form-group">
            <label for="adminPassword">Password *</label>
            <input id="adminPassword" name="password" type="password" placeholder="Min. 6 characters" required minlength="6">
          </div>
          <div class="form-group">
            <label for="adminDob">Date of Birth (Optional)</label>
            <input id="adminDob" name="dob" type="text" placeholder="dd/mm/yyyy">
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeRegisterAdminModal()">Cancel</button>
            <button type="submit" class="btn btn-primary">Register Admin</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  const passwordField = document.getElementById('password');
  const forgotPanel = document.getElementById('forgotPanel');
  const forgotMessage = document.getElementById('forgotMessage');
  const resetPanel = document.getElementById('resetPanel');
  const otpVerifiedInput = document.getElementById('otpVerified');
  const registerAdminModal = document.getElementById('registerAdminModal');
  const registerForm = document.getElementById('registerAdminForm');
  const registerMessage = document.getElementById('registerMessage');
  let passwordVisible = false;

  function togglePasswordVisibility() {
    passwordVisible = !passwordVisible;
    passwordField.type = passwordVisible ? 'text' : 'password';
    document.querySelector('.password-toggle').textContent = passwordVisible ? '🙈' : '👁️';
  }

  function toggleForgotPanel() {
    const isShown = forgotPanel.classList.toggle('show');
    forgotMessage.textContent = '';
    document.getElementById('emailSection').style.display = 'block';
    document.getElementById('otpSection').classList.remove('show');
    document.getElementById('resetPanel').classList.remove('show');
    document.getElementById('otpVerified').value = '0';
    document.getElementById('resetEmail').value = '';
    document.getElementById('otpCode').value = '';
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    document.getElementById('forgotButton').textContent = isShown ? 'Hide reset options' : 'Forgot password?';
  }

  function sendOtp() {
    const emailInput = document.getElementById('resetEmail').value.trim();
    if (!emailInput) {
      forgotMessage.textContent = 'Please enter your email address.';
      forgotMessage.style.color = 'var(--danger)';
      return;
    }
    if (!emailInput.includes('@')) {
      forgotMessage.textContent = 'Please enter a valid email address.';
      forgotMessage.style.color = 'var(--danger)';
      return;
    }
    
    // Generate 6-digit OTP
    const otp = String(Math.floor(100000 + Math.random() * 900000));
    
    // Store OTP in session via API
    fetch('/library/api.php?action=send_otp', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: emailInput, otp: otp })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        forgotMessage.textContent = `✓ OTP sent to ${emailInput}. Please check your email.`;
        forgotMessage.style.color = '#2e7d32';
        document.getElementById('emailSection').style.display = 'none';
        document.getElementById('otpSection').classList.add('show');
        
        // Display dummy OTP for testing
        if (data.demo_otp) {
          document.getElementById('dummyOtpDisplay').style.display = 'block';
          document.getElementById('otpValue').textContent = data.demo_otp;
        }
      } else {
        forgotMessage.textContent = data.message || 'Failed to send OTP. Try again.';
        forgotMessage.style.color = 'var(--danger)';
      }
    })
    .catch(err => {
      console.error('Error:', err);
      forgotMessage.textContent = 'Error sending OTP. Please try again.';
      forgotMessage.style.color = 'var(--danger)';
    });
  }

  function verifyOtp() {
    const otpInput = document.getElementById('otpCode').value.trim();
    if (!otpInput || otpInput.length !== 6) {
      forgotMessage.textContent = 'Please enter a valid 6-digit OTP.';
      forgotMessage.style.color = 'var(--danger)';
      return;
    }
    
    // Verify OTP via API
    fetch('/library/api.php?action=verify_otp', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ otp: otpInput })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        forgotMessage.textContent = '✓ OTP verified successfully. You can now reset your password.';
        forgotMessage.style.color = '#2e7d32';
        document.getElementById('otpSection').classList.remove('show');
        document.getElementById('resetPanel').classList.add('show');
        document.getElementById('otpVerified').value = '1';
      } else {
        forgotMessage.textContent = data.message || 'Invalid OTP. Please try again.';
        forgotMessage.style.color = 'var(--danger)';
      }
    })
    .catch(err => {
      console.error('Error:', err);
      forgotMessage.textContent = 'Error verifying OTP. Please try again.';
      forgotMessage.style.color = 'var(--danger)';
    });
  }

  // Register Admin Modal Functions
  function openRegisterAdminModal() {
    registerAdminModal.classList.add('show');
    registerMessage.innerHTML = '';
    registerForm.reset();
  }

  function closeRegisterAdminModal() {
    registerAdminModal.classList.remove('show');
    registerMessage.innerHTML = '';
    registerForm.reset();
  }

  function submitRegisterAdmin(event) {
    event.preventDefault();

    const name = document.getElementById('adminName').value.trim();
    const email = document.getElementById('adminEmail').value.trim();
    const password = document.getElementById('adminPassword').value;
    const dobInput = document.getElementById('adminDob').value.trim();

    if (!name || !email || !password) {
      registerMessage.innerHTML = '<div class="alert">All fields are required.</div>';
      return;
    }

    // Convert dd/mm/yyyy to yyyy-mm-dd format
    let dob = null;
    if (dobInput) {
      dob = formatDobToDatabaseFormat(dobInput);
      if (!dob) {
        registerMessage.innerHTML = '<div class="alert" style="background:#ffefef;color:#b84c2a;border-color:rgba(184,76,42,0.22);">Invalid date format. Please use dd/mm/yyyy (e.g., 01/09/2004).</div>';
        return;
      }
    }

    // Send request to API
    const payload = {
      name: name,
      email: email,
      password: password,
      dob: dob
    };

    fetch('/library/api.php?action=register_admin', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        registerMessage.innerHTML = '<div class="alert" style="background:#ecfdf5;color:#0f766e;border-color:rgba(15,118,110,0.22);">✓ ' + data.message + '</div>';
        registerForm.reset();
        setTimeout(() => {
          closeRegisterAdminModal();
        }, 2000);
      } else {
        registerMessage.innerHTML = '<div class="alert">✗ ' + (data.error || 'Registration failed.') + '</div>';
      }
    })
    .catch(err => {
      registerMessage.innerHTML = '<div class="alert">✗ Error: ' + err.message + '</div>';
    });
  }

  // Close modal when clicking outside
  registerAdminModal.addEventListener('click', function(event) {
    if (event.target === registerAdminModal) {
      closeRegisterAdminModal();
    }
  });

  // Password Validation Function
  function validatePassword() {
    const password = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const passwordError = document.getElementById('passwordError');
    const setPasswordBtn = document.getElementById('setPasswordBtn');

    // Password requirements
    const hasLength = password.length >= 8;
    const hasUpper = /[A-Z]/.test(password);
    const hasLower = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password);
    const passwordsMatch = password === confirmPassword && password.length > 0;

    // Update requirement indicators
    updateRequirement('req-length', hasLength);
    updateRequirement('req-upper', hasUpper);
    updateRequirement('req-lower', hasLower);
    updateRequirement('req-number', hasNumber);
    updateRequirement('req-special', hasSpecial);

    // Check if all requirements are met
    const allMet = hasLength && hasUpper && hasLower && hasNumber && hasSpecial;

    // Error message handling
    if (password && !allMet) {
      const errors = [];
      if (!hasLength) errors.push('At least 8 characters');
      if (!hasUpper) errors.push('One uppercase letter');
      if (!hasLower) errors.push('One lowercase letter');
      if (!hasNumber) errors.push('One number');
      if (!hasSpecial) errors.push('One special character (!@#$%^&*)');
      
      passwordError.textContent = '✗ Missing: ' + errors.join(', ');
      passwordError.classList.add('show');
    } else if (password && !passwordsMatch && confirmPassword) {
      passwordError.textContent = '✗ Passwords do not match.';
      passwordError.classList.add('show');
    } else {
      passwordError.classList.remove('show');
    }

    // Enable button only if all requirements are met and passwords match
    setPasswordBtn.disabled = !(allMet && passwordsMatch);
  }

  function updateRequirement(elementId, met) {
    const element = document.getElementById(elementId);
    if (met) {
      element.classList.remove('unmet');
      element.classList.add('met');
    } else {
      element.classList.remove('met');
      element.classList.add('unmet');
    }
  }
</script>
</body>
</html>

<?php /* Digital Library — index.php */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Digital Library — Management System</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #1a1209;
    --paper: #f5f0e8;
    --cream: #ede8dc;
    --gold: #c9a84c;
    --gold-light: #e8d5a3;
    --rust: #b84c2a;
    --sage: #4a6741;
    --navy: #1e2d4a;
    --shadow: rgba(26,18,9,0.12);
    --card-bg: #fdfaf4;
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--paper);
    color: var(--ink);
    min-height: 100vh;
    background-image:
      radial-gradient(ellipse at 20% 10%, rgba(201,168,76,0.08) 0%, transparent 50%),
      radial-gradient(ellipse at 80% 90%, rgba(30,45,74,0.06) 0%, transparent 50%);
  }

  /* ── SIDEBAR ── */
  .sidebar {
    position: fixed; top: 0; left: 0;
    width: 260px; height: 100vh;
    background: var(--navy);
    display: flex; flex-direction: column;
    padding: 0;
    z-index: 100;
    box-shadow: 4px 0 24px rgba(0,0,0,0.18);
  }

  .sidebar-brand {
    padding: 28px 24px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
  }
  .sidebar-brand .lib-icon {
    font-size: 28px; margin-bottom: 6px;
  }
  .sidebar-brand h1 {
    font-family: 'Playfair Display', serif;
    font-size: 1.3rem; color: var(--gold-light);
    line-height: 1.2;
  }
  .sidebar-brand p {
    font-size: 0.72rem; color: rgba(255,255,255,0.4);
    letter-spacing: 0.1em; text-transform: uppercase;
    margin-top: 2px;
  }

  .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
  .nav-section-label {
    font-size: 0.65rem; letter-spacing: 0.12em;
    text-transform: uppercase; color: rgba(255,255,255,0.3);
    padding: 14px 12px 6px;
  }

  .nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 14px; border-radius: 8px;
    cursor: pointer; transition: all 0.2s;
    color: rgba(255,255,255,0.6);
    font-size: 0.9rem; font-weight: 400;
    margin-bottom: 2px;
  }
  .nav-item:hover { background: rgba(255,255,255,0.07); color: #fff; }
  .nav-item.active {
    background: var(--gold);
    color: var(--navy);
    font-weight: 600;
  }
  .nav-item .icon { font-size: 1.1rem; width: 20px; text-align: center; }
  .nav-badge {
    margin-left: auto; background: var(--rust);
    color: #fff; font-size: 0.7rem;
    padding: 2px 7px; border-radius: 10px;
  }

  .sidebar-footer {
    padding: 16px 24px;
    border-top: 1px solid rgba(255,255,255,0.08);
    font-size: 0.78rem; color: rgba(255,255,255,0.3);
  }

  /* ── MAIN CONTENT ── */
  .main {
    margin-left: 260px;
    min-height: 100vh;
    display: flex; flex-direction: column;
  }

  .topbar {
    background: var(--card-bg);
    border-bottom: 1px solid var(--cream);
    padding: 14px 32px;
    display: flex; align-items: center; gap: 16px;
    position: sticky; top: 0; z-index: 50;
    box-shadow: 0 2px 12px var(--shadow);
  }
  .topbar h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.4rem; flex: 1;
  }

  .search-bar {
    display: flex; align-items: center;
    background: var(--cream); border-radius: 8px;
    padding: 8px 14px; gap: 8px;
    border: 1.5px solid transparent;
    transition: border-color 0.2s;
  }
  .search-bar:focus-within { border-color: var(--gold); }
  .search-bar input {
    background: none; border: none; outline: none;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.9rem; width: 240px; color: var(--ink);
  }
  .search-bar span { color: #aaa; }

  .topbar-btn {
    display: flex; align-items: center; gap: 7px;
    background: var(--gold); color: var(--navy);
    border: none; padding: 9px 18px; border-radius: 8px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.88rem; font-weight: 600;
    cursor: pointer; transition: all 0.2s;
  }
  .topbar-btn:hover { background: #b8963e; transform: translateY(-1px); }

  .dashboard-hero {
    display: grid; grid-template-columns: 1.8fr 1fr;
    gap: 24px; background: linear-gradient(145deg, rgba(255,255,255,0.96), rgba(255,255,255,0.78));
    border: 1px solid rgba(201,168,76,0.25);
    border-radius: 20px; padding: 28px 32px;
    box-shadow: 0 18px 40px rgba(26,18,9,0.08);
    margin-bottom: 28px;
    align-items: center;
  }
  .dashboard-hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.3rem; margin-bottom: 14px; color: var(--navy);
    line-height: 1.05;
  }
  .dashboard-hero p {
    font-size: 1rem; color: #4f4d4a; max-width: 580px; margin-bottom: 20px;
    line-height: 1.8;
  }
  .hero-actions {
    display: flex; flex-wrap: wrap; gap: 12px;
  }
  .hero-actions .btn { min-width: 160px; }
  .hero-visual {
    min-height: 220px; background: radial-gradient(circle at top left, rgba(201,168,76,0.22), transparent 35%),
      radial-gradient(circle at bottom right, rgba(74,103,65,0.15), transparent 32%),
      url('https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=900&q=80') center/cover no-repeat;
    border-radius: 18px; position: relative;
    overflow: hidden;
  }
  .hero-visual::before {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.65));
  }
  .hero-visual span {
    position: absolute; bottom: 18px; left: 18px;
    display: inline-flex; align-items: center;
    gap: 10px; background: rgba(255,255,255,0.85);
    padding: 10px 14px; border-radius: 999px;
    font-size: 0.85rem; color: var(--navy);
    backdrop-filter: blur(8px);
    box-shadow: 0 10px 30px rgba(26,18,9,0.08);
  }

  .content { padding: 28px 32px; flex: 1; }

  /* ── PAGES ── */
  .page { display: none; animation: fadeUp 0.3s ease; }
  .page.active { display: block; }
  @keyframes fadeUp {
    from { opacity:0; transform:translateY(12px); }
    to   { opacity:1; transform:translateY(0); }
  }

  /* ── STATS GRID ── */
  .stats-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 18px; margin-bottom: 28px;
  }
  .stat-card {
    background: var(--card-bg);
    border-radius: 12px; padding: 22px 20px;
    border: 1px solid var(--cream);
    position: relative; overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px var(--shadow); }
  .stat-card::before {
    content: ''; position: absolute;
    top: 0; left: 0; right: 0; height: 3px;
  }
  .stat-card.gold::before { background: var(--gold); }
  .stat-card.rust::before { background: var(--rust); }
  .stat-card.sage::before { background: var(--sage); }
  .stat-card.navy::before { background: var(--navy); }

  .stat-icon { font-size: 1.8rem; margin-bottom: 10px; }
  .stat-label { font-size: 0.75rem; color: #888; letter-spacing: 0.05em; text-transform: uppercase; margin-bottom: 4px; }
  .stat-value { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 700; }
  .stat-value.stat-loading { color: #ccc; font-size: 1.6rem; }
  .stat-sub { font-size: 0.78rem; color: #999; margin-top: 3px; }

  /* ── CARD ── */
  .card {
    background: var(--card-bg); border-radius: 12px;
    border: 1px solid var(--cream); overflow: hidden;
    margin-bottom: 24px;
  }
  .card-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--cream);
    display: flex; align-items: center; gap: 12px;
  }
  .card-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem; flex: 1;
  }
  .card-body { padding: 20px 22px; }

  /* ── TABLE ── */
  table { width: 100%; border-collapse: collapse; }
  th {
    text-align: left; padding: 10px 14px;
    font-size: 0.72rem; letter-spacing: 0.08em;
    text-transform: uppercase; color: #888;
    border-bottom: 2px solid var(--cream);
    font-weight: 600;
  }
  td { padding: 12px 14px; border-bottom: 1px solid var(--cream); font-size: 0.9rem; vertical-align: middle; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(201,168,76,0.04); }

  .badge {
    display: inline-flex; align-items: center;
    padding: 3px 10px; border-radius: 20px;
    font-size: 0.75rem; font-weight: 500;
  }
  .badge-available { background: #e8f5e9; color: #2e7d32; }
  .badge-issued    { background: #fff3e0; color: #e65100; }
  .badge-overdue   { background: #ffebee; color: #c62828; }
  .badge-reserved  { background: #e3f2fd; color: #1565c0; }

  .action-btn {
    background: none; border: 1px solid var(--cream);
    padding: 5px 11px; border-radius: 6px;
    cursor: pointer; font-size: 0.8rem;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.15s; color: var(--ink);
    margin-right: 4px;
  }
  .action-btn:hover { background: var(--gold); border-color: var(--gold); color: var(--navy); font-weight: 600; }
  .action-btn.danger:hover { background: var(--rust); border-color: var(--rust); color: #fff; }

  /* ── FORM ── */
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-group { display: flex; flex-direction: column; gap: 6px; }
  .form-group.full { grid-column: 1/-1; }
  label { font-size: 0.8rem; font-weight: 500; color: #666; }
  input, select, textarea {
    font-family: 'DM Sans', sans-serif;
    font-size: 0.9rem; padding: 10px 13px;
    border: 1.5px solid var(--cream); border-radius: 8px;
    background: var(--paper); color: var(--ink);
    outline: none; transition: border-color 0.2s;
  }
  input:focus, select:focus, textarea:focus { border-color: var(--gold); }
  textarea { resize: vertical; min-height: 80px; }

  .form-actions {
    display: flex; gap: 10px; justify-content: flex-end;
    margin-top: 20px; padding-top: 16px;
    border-top: 1px solid var(--cream);
  }
  .btn {
    padding: 10px 22px; border-radius: 8px; border: none;
    font-family: 'DM Sans', sans-serif; font-size: 0.9rem;
    font-weight: 600; cursor: pointer; transition: all 0.2s;
  }
  .btn-primary { background: var(--navy); color: #fff; }
  .btn-primary:hover { background: #162338; transform: translateY(-1px); }
  .btn-gold { background: var(--gold); color: var(--navy); }
  .btn-gold:hover { background: #b8963e; }
  .btn-outline { background: transparent; border: 1.5px solid var(--cream); color: var(--ink); }
  .btn-outline:hover { border-color: #aaa; }

  /* ── MODAL ── */
  .modal-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.4); backdrop-filter: blur(3px);
    z-index: 200; display: none;
    align-items: center; justify-content: center;
  }
  .modal-overlay.open { display: flex; }
  .modal {
    background: var(--card-bg); border-radius: 16px;
    width: 520px; max-width: 95vw; max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 80px rgba(0,0,0,0.25);
    animation: modalIn 0.25s ease;
  }
  .landing-modal {
    width: 460px; max-width: 92vw;
  }
  .landing-modal .form-group input {
    width: 100%;
  }
  .landing-modal .login-note {
    margin-top: 10px; color: #666; font-size: 0.88rem;
  }
  @keyframes modalIn {
    from { opacity:0; transform:scale(0.94) translateY(16px); }
    to   { opacity:1; transform:scale(1) translateY(0); }
  }
  .modal-header {
    padding: 22px 24px 16px;
    border-bottom: 1px solid var(--cream);
    display: flex; align-items: center; gap: 12px;
  }
  .modal-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem; flex: 1;
  }
  .modal-close {
    background: none; border: none; font-size: 1.3rem;
    cursor: pointer; color: #aaa; padding: 4px 8px;
    border-radius: 6px;
  }
  .modal-close:hover { color: var(--rust); background: #ffebee; }
  .modal-body { padding: 22px 24px; }

  /* ── TOAST ── */
  .toast-container {
    position: fixed; bottom: 24px; right: 24px; z-index: 300;
    display: flex; flex-direction: column; gap: 10px;
  }
  .toast {
    background: var(--navy); color: #fff;
    padding: 12px 18px; border-radius: 10px;
    font-size: 0.88rem; display: flex; align-items: center; gap: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
    animation: slideIn 0.3s ease;
    max-width: 300px;
  }
  .toast.success { background: var(--sage); }
  .toast.error   { background: var(--rust); }
  @keyframes slideIn {
    from { opacity:0; transform:translateX(40px); }
    to   { opacity:1; transform:translateX(0); }
  }

  /* ── RECENT ACTIVITY ── */
  .activity-item {
    display: flex; align-items: flex-start; gap: 14px;
    padding: 13px 0; border-bottom: 1px solid var(--cream);
  }
  .activity-item:last-child { border-bottom: none; }
  .activity-dot {
    width: 34px; height: 34px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem; flex-shrink: 0; margin-top: 2px;
  }
  .activity-dot.issue   { background: #fff3e0; }
  .activity-dot.return  { background: #e8f5e9; }
  .activity-dot.add     { background: #e3f2fd; }
  .activity-dot.overdue { background: #ffebee; }
  .activity-text { flex: 1; }
  .activity-text strong { font-size: 0.9rem; }
  .activity-text p { font-size: 0.8rem; color: #888; margin-top: 2px; }
  .activity-time { font-size: 0.75rem; color: #bbb; white-space: nowrap; }

  /* ── BOOK GRID ── */
  .books-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
  }
  .book-card {
    background: var(--card-bg); border-radius: 10px;
    border: 1px solid var(--cream); overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
  }
  .book-card:hover { transform: translateY(-4px); box-shadow: 0 10px 28px var(--shadow); }
  .book-cover {
    height: 110px; display: flex; align-items: center; justify-content: center;
    font-size: 2.8rem;
    position: relative;
  }
  .book-info { padding: 12px; }
  .book-title { font-weight: 600; font-size: 0.88rem; line-height: 1.3; margin-bottom: 3px; }
  .book-author { font-size: 0.78rem; color: #888; margin-bottom: 6px; }
  .book-meta { display: flex; align-items: center; justify-content: space-between; }

  /* ── TWO COL LAYOUT ── */
  .two-col { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }

  /* ── REPORTS ── */
  .report-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; }
  .report-card {
    background: var(--card-bg); border: 1px solid var(--cream);
    border-radius: 10px; padding: 22px; text-align: center;
    cursor: pointer; transition: all 0.2s;
  }
  .report-card:hover { border-color: var(--gold); transform: translateY(-2px); }
  .report-card .r-icon { font-size: 2rem; margin-bottom: 10px; }
  .report-card h4 { font-size: 0.95rem; margin-bottom: 4px; }
  .report-card p { font-size: 0.8rem; color: #888; }

  /* ── SCROLLBAR ── */
  ::-webkit-scrollbar { width: 6px; height: 6px; }
  ::-webkit-scrollbar-track { background: transparent; }
  ::-webkit-scrollbar-thumb { background: var(--cream); border-radius: 3px; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="lib-icon">📚</div>
    <h1>DIGITAL Library</h1>
    <p>Management System</p>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <div class="nav-item active" onclick="navigate('dashboard',this)">
      <span class="icon">🏛️</span> Dashboard
    </div>
    <div class="nav-item" onclick="navigate('books',this)">
      <span class="icon">📖</span> Books
    </div>
    <div class="nav-item" onclick="navigate('members',this)">
      <span class="icon">🎓</span> Members
    </div>

    <div class="nav-section-label">Circulation</div>
    <div class="nav-item" onclick="navigate('issue',this)">
      <span class="icon">📤</span> Issue Book
    </div>
    <div class="nav-item" onclick="navigate('return',this)">
      <span class="icon">📥</span> Return Book
    </div>
    <div class="nav-item" onclick="navigate('overdue',this)">
      <span class="icon">⏰</span> Overdue <span class="nav-badge" id="overdueCount">3</span>
    </div>

    <div class="nav-section-label">Administration</div>
    <div class="nav-item" onclick="navigate('reports',this)">
      <span class="icon">📊</span> Reports
    </div>
    <div class="nav-item" onclick="navigate('settings',this)">
      <span class="icon">⚙️</span> Settings
    </div>
  </nav>
  <div class="sidebar-footer">
    @rahul
  </div>
</aside>

<!-- MAIN -->
<main class="main">
  <div class="topbar">
    <h2 id="pageTitle">Dashboard</h2>
    <div class="search-bar">
      <span>🔍</span>
      <input type="text" placeholder="Search books, members…" oninput="globalSearch(this.value)">
    </div>
    <button class="topbar-btn" onclick="openQuickAdd()">＋ Quick Add</button>
    <button class="topbar-btn" onclick="logoutAdmin()">Logout</button>
  </div>

  <div class="content">

    <!-- DASHBOARD -->
    <div class="page active" id="page-dashboard">
      <div class="dashboard-hero">
        <div>
          <h1>Welcome to the Digital Library Dashboard</h1>
          <p>Monitor books, members, circulation and overdue activity from one polished interface. The dashboard loads live data from your MySQL database so you can manage the library with confidence.</p>
          <div class="hero-actions">
            <button class="btn btn-primary" onclick="navigate('books', document.querySelector('.nav-item:nth-child(2)'))">View Books Catalogue</button>
            <button class="btn btn-gold" onclick="openQuickAdd()">Add New Book</button>
          </div>
        </div>
        <div class="hero-visual">
          <span>Live dashboard · Connected to database</span>
        </div>
      </div>
      <div class="stats-grid">
        <div class="stat-card gold">
          <div class="stat-icon">📚</div>
          <div class="stat-label">Total Books</div>
          <div class="stat-value stat-loading" id="stat-books">—</div>
          <div class="stat-sub" id="stat-books-sub">Loading…</div>
        </div>
        <div class="stat-card rust">
          <div class="stat-icon">📤</div>
          <div class="stat-label">Issued</div>
          <div class="stat-value stat-loading" id="stat-issued">—</div>
          <div class="stat-sub">Active right now</div>
        </div>
        <div class="stat-card sage">
          <div class="stat-icon">🎓</div>
          <div class="stat-label">Members</div>
          <div class="stat-value stat-loading" id="stat-members">—</div>
          <div class="stat-sub">Students + Faculty</div>
        </div>
        <div class="stat-card navy">
          <div class="stat-icon">⏰</div>
          <div class="stat-label">Overdue</div>
          <div class="stat-value stat-loading" style="color:var(--rust)" id="stat-overdue">—</div>
          <div class="stat-sub">Need attention</div>
        </div>
      </div>

      <div class="two-col">
        <div class="card">
          <div class="card-header">
            <h3>Recent Transactions</h3>
            <button class="action-btn" onclick="navigate('issue',document.querySelector('.nav-item:nth-child(5)'))">View All</button>
          </div>
          <div class="card-body" style="padding:0 22px;" id="recentActivityFeed">
            <div style="text-align:center;padding:32px;color:#bbb;font-size:0.9rem">
              Loading recent transactions…
            </div>
          </div>
        </div>

        <div>
          <div class="card" style="margin-bottom:20px">
            <div class="card-header"><h3>Quick Actions</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:10px">
              <button class="btn btn-gold" style="width:100%;justify-content:center;display:flex;gap:8px" onclick="navigate('issue',null)">📤 Issue a Book</button>
              <button class="btn btn-primary" style="width:100%;justify-content:center;display:flex;gap:8px" onclick="navigate('return',null)">📥 Return a Book</button>
              <button class="btn btn-outline" style="width:100%;justify-content:center;display:flex;gap:8px" onclick="openAddBookModal()">➕ Add New Book</button>
              <button class="btn btn-outline" style="width:100%;justify-content:center;display:flex;gap:8px" onclick="openAddMemberModal()">🎓 Add Member</button>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><h3>Category Split</h3></div>
            <div class="card-body">
              <div id="categoryBars"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- BOOKS PAGE -->
    <div class="page" id="page-books">
      <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center">
        <select id="bookFilter" onchange="renderBooks()" style="padding:9px 13px;border-radius:8px;border:1.5px solid var(--cream);background:var(--paper);font-family:'DM Sans',sans-serif;font-size:0.9rem">
          <option value="">All Categories</option>
          <option>Computer Science</option>
          <option>Mathematics</option>
          <option>Physics</option>
          <option>Electronics</option>
          <option>Management</option>
          <option>General</option>
        </select>
        <select id="statusFilter" onchange="renderBooks()" style="padding:9px 13px;border-radius:8px;border:1.5px solid var(--cream);background:var(--paper);font-family:'DM Sans',sans-serif;font-size:0.9rem">
          <option value="">All Status</option>
          <option>Available</option>
          <option>Issued</option>
        </select>
        <div style="margin-left:auto">
          <button class="btn btn-gold" onclick="openAddBookModal()">＋ Add Book</button>
        </div>
      </div>
      <div class="card">
        <div class="card-body" style="padding:0">
          <table id="booksTable">
            <thead>
              <tr>
                <th>Book ID</th><th>Title</th><th>Author</th>
                <th>Category</th><th>Copies</th><th>Status</th><th>Actions</th>
              </tr>
            </thead>
            <tbody id="booksTableBody"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MEMBERS PAGE -->
    <div class="page" id="page-members">
      <div style="display:flex;justify-content:flex-end;margin-bottom:20px">
        <button class="btn btn-gold" onclick="openAddMemberModal()">＋ Add Member</button>
      </div>
      <div class="card">
        <div class="card-body" style="padding:0">
          <table id="membersTable">
            <thead>
              <tr><th>Member ID</th><th>Name</th><th>Type</th><th>Branch</th><th>Books Issued</th><th>Fine</th><th>Actions</th></tr>
            </thead>
            <tbody id="membersTableBody"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ISSUE PAGE -->
    <div class="page" id="page-issue">
      <div class="card" style="max-width:640px;margin:0 auto">
        <div class="card-header"><h3>📤 Issue Book to Member</h3></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label>Member ID</label>
              <input type="text" id="issueMemId" placeholder="e.g. STU-1023">
            </div>
            <div class="form-group">
              <label>Book ID</label>
              <input type="text" id="issueBookId" placeholder="e.g. B-0041">
            </div>
            <div class="form-group">
              <label>Issue Date</label>
              <input type="date" id="issueDate">
            </div>
            <div class="form-group">
              <label>Due Date</label>
              <input type="date" id="issueReturn">
            </div>
            <div class="form-group full">
              <label>Remarks</label>
              <textarea id="issueRemarks" placeholder="Any remarks…"></textarea>
            </div>
          </div>
          <div class="form-actions">
            <button class="btn btn-outline" onclick="clearForm('issue')">Clear</button>
            <button class="btn btn-gold" onclick="issueBook()">Issue Book</button>
          </div>
        </div>
      </div>
      <div class="card" style="max-width:640px;margin:20px auto 0">
        <div class="card-header"><h3>Recently Issued</h3></div>
        <div class="card-body" style="padding:0">
          <table><thead><tr><th>Member</th><th>Book</th><th>Issue</th><th>Due</th></tr></thead>
          <tbody id="recentIssues"></tbody></table>
        </div>
      </div>
    </div>

    <!-- RETURN PAGE -->
    <div class="page" id="page-return">
      <div class="card" style="max-width:640px;margin:0 auto">
        <div class="card-header"><h3>📥 Return Book</h3></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label>Member ID</label>
              <input type="text" id="retMemId" placeholder="e.g. STU-1023">
            </div>
            <div class="form-group">
              <label>Book ID</label>
              <input type="text" id="retBookId" placeholder="e.g. B-0041">
            </div>
            <div class="form-group full">
              <label>Return Date</label>
              <input type="date" id="retDate">
            </div>
          </div>
          <div id="fineBox" style="display:none;background:#fff3e0;border-radius:8px;padding:14px;margin-top:14px;border-left:4px solid var(--gold)">
            <strong>Fine Applicable:</strong> <span id="fineAmount" style="color:var(--rust);font-weight:700"></span>
            <p style="font-size:0.8rem;color:#888;margin-top:4px">₹5 per day after due date</p>
          </div>
          <div class="form-actions">
            <button class="btn btn-outline" onclick="calcFine()">Calculate Fine</button>
            <button class="btn btn-primary" onclick="returnBook()">Process Return</button>
          </div>
        </div>
      </div>
    </div>

    <!-- OVERDUE PAGE -->
    <div class="page" id="page-overdue">
      <div class="card">
        <div class="card-header">
          <h3>⏰ Overdue Books</h3>
          <span style="font-size:0.85rem;color:#888">Books past their due date</span>
        </div>
        <div class="card-body" style="padding:0">
          <table>
            <thead><tr><th>Member</th><th>Book</th><th>Due Date</th><th>Days Overdue</th><th>Fine</th><th>Action</th></tr></thead>
            <tbody id="overdueBody"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- REPORTS PAGE -->
    <div class="page" id="page-reports">
      <div class="report-grid" style="margin-bottom:24px">
        <div class="report-card" onclick="showReport('circulation')">
          <div class="r-icon">📊</div>
          <h4>Circulation Report</h4>
          <p>Books issued & returned</p>
        </div>
        <div class="report-card" onclick="showReport('inventory')">
          <div class="r-icon">🗂️</div>
          <h4>Inventory Report</h4>
          <p>Total stock by category</p>
        </div>
        <div class="report-card" onclick="showReport('fines')">
          <div class="r-icon">💰</div>
          <h4>Fine Collection</h4>
          <p>Overdue fines summary</p>
        </div>
        <div class="report-card" onclick="showReport('popular')">
          <div class="r-icon">⭐</div>
          <h4>Most Popular Books</h4>
          <p>Top borrowed titles</p>
        </div>
        <div class="report-card" onclick="showReport('members')">
          <div class="r-icon">🎓</div>
          <h4>Active Members</h4>
          <p>Members with issued books</p>
        </div>
        <div class="report-card" onclick="showReport('monthly')">
          <div class="r-icon">📅</div>
          <h4>Monthly Summary</h4>
          <p>Month-wise statistics</p>
        </div>
      </div>
      <div class="card" id="reportOutput" style="display:none">
        <div class="card-header"><h3 id="reportTitle">Report</h3></div>
        <div class="card-body" id="reportBody"></div>
      </div>
    </div>

    <!-- SETTINGS PAGE -->
    <div class="page" id="page-settings">
      <div class="card" style="max-width:600px">
        <div class="card-header"><h3>⚙️ Library Settings</h3></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group full">
              <label>Library Name</label>
              <input id="libraryName" type="text" value="College Library">
            </div>
            <div class="form-group">
              <label>Max Books per Student</label>
              <input id="maxBooksPerStudent" type="number" value="3">
            </div>
            <div class="form-group">
              <label>Loan Period (days)</label>
              <input id="loanPeriodDays" type="number" value="14">
            </div>
            <div class="form-group">
              <label>Fine per Day (₹)</label>
              <input id="finePerDay" type="number" value="5">
            </div>
            <div class="form-group">
              <label>Academic Year</label>
              <input id="academicYear" type="text" value="2025–26">
            </div>
            <div class="form-group full">
              <label>Librarian Name</label>
              <input id="librarianName" type="text" value="Prof. Rahul Kumar">
            </div>
          </div>
          <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="loadSettings()">Reset</button>
            <button type="button" class="btn btn-gold" onclick="saveSettings()">Save Settings</button>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /content -->
</main>

<!-- ADD BOOK MODAL -->
<div class="modal-overlay" id="addBookModal">
  <div class="modal">
    <div class="modal-header">
      <h3>📖 Add New Book</h3>
      <button class="modal-close" onclick="closeModal('addBookModal')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="form-group">
          <label>Book ID</label>
          <input type="text" id="nb-id" placeholder="B-0001">
        </div>
        <div class="form-group">
          <label>ISBN</label>
          <input type="text" id="nb-isbn" placeholder="978-...">
        </div>
        <div class="form-group full">
          <label>Title</label>
          <input type="text" id="nb-title" placeholder="Book title">
        </div>
        <div class="form-group">
          <label>Author</label>
          <input type="text" id="nb-author" placeholder="Author name">
        </div>
        <div class="form-group">
          <label>Publisher</label>
          <input type="text" id="nb-publisher" placeholder="Publisher">
        </div>
        <div class="form-group">
          <label>Category</label>
          <select id="nb-cat">
            <option>Computer Science</option>
            <option>Mathematics</option>
            <option>Physics</option>
            <option>Electronics</option>
            <option>Management</option>
            <option>General</option>
          </select>
        </div>
        <div class="form-group">
          <label>Copies</label>
          <input type="number" id="nb-copies" value="1" min="1">
        </div>
        <div class="form-group">
          <label>Year</label>
          <input type="number" id="nb-year" value="2024">
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-outline" onclick="closeModal('addBookModal')">Cancel</button>
        <button class="btn btn-gold" onclick="addBook()">Add Book</button>
      </div>
    </div>
  </div>
</div>

<!-- ADD MEMBER MODAL -->
<div class="modal-overlay" id="addMemberModal">
  <div class="modal">
    <div class="modal-header">
      <h3>🎓 Add Member</h3>
      <button class="modal-close" onclick="closeModal('addMemberModal')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="form-group">
          <label>Member ID</label>
          <input type="text" id="nm-id" placeholder="STU-1001">
        </div>
        <div class="form-group">
          <label>Name</label>
          <input type="text" id="nm-name" placeholder="Full name">
        </div>
        <div class="form-group">
          <label>Type</label>
          <select id="nm-type">
            <option>Student</option>
            <option>Faculty</option>
            <option>Staff</option>
          </select>
        </div>
        <div class="form-group">
          <label>Branch / Department</label>
          <input type="text" id="nm-branch" placeholder="BCA / MCA / B.Sc…">
        </div>
        <div class="form-group">
          <label>Semester</label>
          <select id="nm-sem">
            <option>1st</option><option>2nd</option><option>3rd</option>
            <option>4th</option><option>5th</option><option>6th</option>
            <option>N/A</option>
          </select>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" id="nm-phone" placeholder="10-digit number">
        </div>
        <div class="form-group full">
          <label>Email</label>
          <input type="email" id="nm-email" placeholder="email@gmail.com">
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-outline" onclick="closeModal('addMemberModal')">Cancel</button>
        <button class="btn btn-primary" onclick="addMember()">Add Member</button>
      </div>
    </div>
  </div>
</div>

<!-- LANDING MODAL -->
<div class="modal-overlay" id="landingModal">
  <div class="modal landing-modal">
    <div class="modal-header">
      <h3 id="landingModalTitle">Login</h3>
      <button class="modal-close" onclick="hideLandingModal()">✕</button>
    </div>
    <div class="modal-body" id="landingModalBody">
      <div class="form-grid">
        <div class="form-group full">
          <label>Email</label>
          <input type="email" id="landingEmail" placeholder="yourname@example.com">
        </div>
        <div class="form-group full">
          <label>Password</label>
          <input type="password" id="landingPassword" placeholder="Enter password">
        </div>
      </div>
      <p class="login-note" id="landingModalNote">Access your library dashboard with your credentials.</p>
      <div class="form-actions">
        <button class="btn btn-outline" onclick="hideLandingModal()">Cancel</button>
        <button class="btn btn-gold" onclick="submitLandingModal()">Continue</button>
      </div>
    </div>
  </div>
</div>

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toastContainer"></div>

<script>
/* ============================================================
   DATA STORE
============================================================ */
let books = [];
let members = [];
let issuedBooks = [];

async function fetchData() {
  try {
    const res = await fetch('api.php?action=get_data');
    const data = await res.json();
    books = data.books.map(b => ({...b, copies: Number(b.copies), available: Number(b.available)}));
    members = data.members.map(m => ({...m, issued: Number(m.issued), fine: Number(m.fine)}));
    issuedBooks = data.issuedBooks;

    if (document.getElementById('page-books').classList.contains('active')) renderBooks();
    if (document.getElementById('page-members').classList.contains('active')) renderMembers();
    renderOverdue();
    renderRecentIssues();
    renderRecentActivity();
    updateStats();
    renderCategoryBars();
  } catch (e) {
    console.error(e);
    showToast('Failed to load data', 'error');
  }
}

async function fetchSettings() {
  try {
    const res = await fetch('api.php?action=get_settings');
    const data = await res.json();
    const settings = data.settings || {};

    document.getElementById('libraryName').value = settings.library_name || 'College Library';
    document.getElementById('maxBooksPerStudent').value = settings.max_books_per_student || '3';
    document.getElementById('loanPeriodDays').value = settings.loan_period_days || '14';
    document.getElementById('finePerDay').value = settings.fine_per_day || '5';
    document.getElementById('academicYear').value = settings.academic_year || '2025–26';
    document.getElementById('librarianName').value = settings.librarian_name || 'Prof. Rahul Kumar';
  } catch (e) {
    console.error(e);
    showToast('Failed to load settings', 'error');
  }
}

function loadSettings() {
  fetchSettings();
  showToast('Settings reset to saved values.', 'success');
}

async function saveSettings() {
  try {
    const payload = {
      library_name: document.getElementById('libraryName').value.trim(),
      max_books_per_student: document.getElementById('maxBooksPerStudent').value.trim(),
      loan_period_days: document.getElementById('loanPeriodDays').value.trim(),
      fine_per_day: document.getElementById('finePerDay').value.trim(),
      academic_year: document.getElementById('academicYear').value.trim(),
      librarian_name: document.getElementById('librarianName').value.trim()
    };

    const res = await fetch('api.php?action=save_settings', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await res.json();

    if (result.success) {
      showToast(result.message || 'Settings saved!', 'success');
      fetchSettings();
    } else {
      showToast(result.error || 'Failed to save settings', 'error');
    }
  } catch (e) {
    console.error(e);
    showToast('Unable to save settings', 'error');
  }
}

/* ============================================================
   NAVIGATION
============================================================ */
function navigate(page, el) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.getElementById('page-' + page).classList.add('active');
  if (el) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
  }
  const titles = {
    dashboard:'Dashboard', books:'Books Catalogue', members:'Members',
    issue:'Issue Book', return:'Return Book', overdue:'Overdue Books',
    reports:'Reports', settings:'Settings'
  };
  document.getElementById('pageTitle').textContent = titles[page] || page;
  if (page === 'books')   renderBooks();
  if (page === 'members') renderMembers();
  if (page === 'overdue') renderOverdue();
  if (page === 'issue')   renderRecentIssues();
}

/* ============================================================
   BOOKS TABLE
============================================================ */
const catEmoji = { 'Computer Science':'💻', 'Mathematics':'📐', 'Physics':'⚛️', 'Electronics':'🔌', 'Management':'📋', 'General':'📚' };

function renderBooks() {
  const catF = document.getElementById('bookFilter').value;
  const stF  = document.getElementById('statusFilter').value;
  const filtered = books.filter(b => {
    if (catF && b.cat !== catF) return false;
    if (stF === 'Available' && b.available === 0) return false;
    if (stF === 'Issued' && b.available === b.copies) return false;
    return true;
  });
  const tbody = document.getElementById('booksTableBody');
  tbody.innerHTML = filtered.map(b => `
    <tr>
      <td><code style="background:var(--cream);padding:2px 7px;border-radius:4px;font-size:0.82rem">${b.id}</code></td>
      <td><strong>${b.title}</strong></td>
      <td>${b.author}</td>
      <td>${catEmoji[b.cat]||'📚'} ${b.cat}</td>
      <td>${b.copies}</td>
      <td>${b.available>0 ? `<span class="badge badge-available">✔ Available (${b.available})</span>` : `<span class="badge badge-issued">Fully Issued</span>`}</td>
      <td>
        <button class="action-btn" onclick="showToast('Editing ${b.id}…')">Edit</button>
        <button class="action-btn danger" onclick="deleteBook('${b.id}')">Delete</button>
      </td>
    </tr>`).join('');
}

async function deleteBook(id) {
  if (!confirm('Delete this book record?')) return;
  try {
    const res = await fetch('api.php?action=delete_book', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id}) }); // FIX: added Content-Type
    const result = await res.json();
    if (result.success) {
      showToast('Book deleted.', 'error');
      fetchData();
    } else showToast(result.error || 'Failed to delete', 'error');
  } catch (e) { showToast('Error', 'error'); }
}

/* ============================================================
   MEMBERS TABLE
============================================================ */
function renderMembers() {
  const tbody = document.getElementById('membersTableBody');
  tbody.innerHTML = members.map(m => `
    <tr>
      <td><code style="background:var(--cream);padding:2px 7px;border-radius:4px;font-size:0.82rem">${m.id}</code></td>
      <td><strong>${m.name}</strong></td>
      <td>${m.type === 'Student' ? '🎓' : '👨‍🏫'} ${m.type}</td>
      <td>${m.branch}</td>
      <td>${m.issued > 0 ? `<span class="badge badge-issued">${m.issued} issued</span>` : `<span class="badge badge-available">None</span>`}</td>
      <td>${m.fine > 0 ? `<span style="color:var(--rust);font-weight:600">₹${m.fine}</span>` : '—'}</td>
      <td>
        <button class="action-btn" onclick="showToast('Member ${m.id} details…')">View</button>
        <button class="action-btn danger" onclick="deleteMember('${m.id}')">Remove</button>
      </td>
    </tr>`).join('');
}

async function deleteMember(id) {
  if (!confirm('Remove this member?')) return;
  try {
    const res = await fetch('api.php?action=delete_member', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id}) }); // FIX: added Content-Type
    const result = await res.json();
    if (result.success) {
      showToast('Member removed.', 'error');
      fetchData();
    } else showToast(result.error || 'Failed to delete', 'error');
  } catch (e) { showToast('Error', 'error'); }
}

/* ============================================================
   OVERDUE
============================================================ */
function renderOverdue() {
  const today = new Date();
  const overdues = issuedBooks.filter(r => new Date(r.due_date) < today);
  const tbody = document.getElementById('overdueBody');
  tbody.innerHTML = overdues.length === 0
    ? '<tr><td colspan="6" style="text-align:center;color:#aaa;padding:24px">🎉 No overdue books!</td></tr>'
    : overdues.map(r => {
        const days = Math.floor((today - new Date(r.due_date)) / 86400000);
        const fine = days * 5;
        return `<tr>
          <td>${r.member_name}<br><small style="color:#aaa">${r.member_id}</small></td>
          <td>${r.book_title}<br><small style="color:#aaa">${r.book_id}</small></td>
          <td>${r.due_date}</td>
          <td><span style="color:var(--rust);font-weight:700">${days} days</span></td>
          <td><strong style="color:var(--rust)">₹${fine}</strong></td>
          <td><button class="action-btn" onclick="showToast('Sending reminder to ${r.member_name}','success')">📧 Remind</button></td>
        </tr>`;
      }).join('');
  document.getElementById('overdueCount').textContent = overdues.length;
  document.getElementById('stat-overdue').textContent = overdues.length;
}

/* ============================================================
   ISSUE BOOK
============================================================ */
async function issueBook() {
  const memId = document.getElementById('issueMemId').value.trim();
  const bookId = document.getElementById('issueBookId').value.trim();
  const issueDate = document.getElementById('issueDate').value;
  const dueDate = document.getElementById('issueReturn').value;

  if (!memId || !bookId || !issueDate || !dueDate) { showToast('Fill in all required fields.','error'); return; }

  try {
    const remarks = document.getElementById('issueRemarks').value.trim();
    const res = await fetch('api.php?action=issue_book', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({memberId: memId, bookId, issueDate, dueDate, remarks}) }); // FIX: added Content-Type
    const result = await res.json();
    if (result.success) {
      showToast('Book issued!', 'success');
      clearForm('issue');
      fetchData();
    } else showToast(result.error || 'Issue failed', 'error');
  } catch(e) { showToast('Error', 'error'); }
}

function renderRecentIssues() {
  const tbody = document.getElementById('recentIssues');
  const recent = [...issuedBooks].reverse().slice(0,5);
  tbody.innerHTML = recent.map(r => `
    <tr>
      <td>${r.member_name}<br><small style="color:#aaa">${r.member_id}</small></td>
      <td>${r.book_title}</td>
      <td>${r.issue_date}</td>
      <td>${r.due_date}</td>
    </tr>`).join('');
}

/* ============================================================
   RETURN BOOK
============================================================ */
function calcFine() {
  const due = issuedBooks.find(r => r.book_id === document.getElementById('retBookId').value.trim() && r.member_id === document.getElementById('retMemId').value.trim());
  const retDate = new Date(document.getElementById('retDate').value);
  if (!due) { showToast('No issued record found.','error'); return; }
  const days = Math.max(0, Math.floor((retDate - new Date(due.due_date)) / 86400000));
  const fine = days * 5;
  if (fine > 0) {
    document.getElementById('fineAmount').textContent = `₹${fine} (${days} days overdue)`;
    document.getElementById('fineBox').style.display = 'block';
  } else {
    document.getElementById('fineBox').style.display = 'none';
    showToast('No fine applicable!', 'success');
  }
}

async function returnBook() {
  const memId  = document.getElementById('retMemId').value.trim();
  const bookId = document.getElementById('retBookId').value.trim();
  if (!memId || !bookId) { showToast('Fill in Member ID and Book ID.','error'); return; }

  try {
    const returnDate = document.getElementById('retDate').value;
    const res = await fetch('api.php?action=return_book', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({memberId: memId, bookId, returnDate}) }); // FIX: added Content-Type
    const result = await res.json();
    if (result.success) {
      showToast('Book returned successfully!', 'success');
      document.getElementById('retMemId').value = '';
      document.getElementById('retBookId').value = '';
      document.getElementById('retDate').value = '';
      document.getElementById('fineBox').style.display = 'none';
      fetchData();
    } else showToast(result.error || 'Return failed', 'error');
  } catch(e) { showToast('Error', 'error'); }
}

/* ============================================================
   ADD BOOK MODAL
============================================================ */
function openAddBookModal() { document.getElementById('addBookModal').classList.add('open'); }
function openAddMemberModal() { document.getElementById('addMemberModal').classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

async function addBook() {
  const id = document.getElementById('nb-id').value.trim();
  const title = document.getElementById('nb-title').value.trim();
  const author = document.getElementById('nb-author').value.trim();
  const cat = document.getElementById('nb-cat').value;
  const copies = parseInt(document.getElementById('nb-copies').value) || 1;

  if (!id || !title || !author) { showToast('Fill in required fields.','error'); return; }

  try {
    // FIX: added Content-Type header (required for PHP to parse JSON body)
    // FIX: added missing isbn, publisher, year fields from the form
    const isbn      = document.getElementById('nb-isbn').value.trim();
    const publisher = document.getElementById('nb-publisher').value.trim();
    const year      = parseInt(document.getElementById('nb-year').value) || new Date().getFullYear();
    const res = await fetch('api.php?action=add_book', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({id, title, author, cat, copies, isbn, publisher, year})
    });
    const result = await res.json();
    if (result.success) {
      closeModal('addBookModal');
      showToast(`"${title}" added!`, 'success');
      fetchData();
    } else showToast(result.error || 'Failed to add book', 'error');
  } catch(e) { showToast('Error connecting to server', 'error'); }
}

async function addMember() {
  const id = document.getElementById('nm-id').value.trim();
  const name = document.getElementById('nm-name').value.trim();
  const type = document.getElementById('nm-type').value;
  const branch = document.getElementById('nm-branch').value.trim();
  const sem = document.getElementById('nm-sem').value;
  const phone = document.getElementById('nm-phone').value.trim();
  const email = document.getElementById('nm-email').value.trim(); // FIX: was missing

  if (!id || !name) { showToast('Fill in required fields.','error'); return; }

  try {
    const res = await fetch('api.php?action=add_member', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id, name, type, branch, sem, phone, email}) }); // FIX: added Content-Type + email
    const result = await res.json();
    if (result.success) {
      closeModal('addMemberModal');
      showToast(`${name} added as member!`, 'success');
      fetchData();
    } else showToast(result.error || 'Failed to add member', 'error');
  } catch(e) { showToast('Error', 'error'); }
}

/* ============================================================
   REPORTS
============================================================ */
function showReport(type) {
  const card = document.getElementById('reportOutput');
  const title = document.getElementById('reportTitle');
  const body = document.getElementById('reportBody');
  card.style.display = 'block';

  const reports = {
    circulation: {
      t: '📊 Circulation Report',
      html: `<table>
        <thead><tr><th>Book</th><th>Times Issued</th><th>Currently Out</th></tr></thead>
        <tbody>${books.map(b => `<tr><td>${b.title}</td><td>${b.copies - b.available}</td><td>${b.copies > b.available ? 'Yes' : 'No'}</td></tr>`).join('')}</tbody>
      </table>`
    },
    inventory: {
      t: '🗂️ Inventory by Category',
      html: (() => {
        const cats = {};
        books.forEach(b => { cats[b.cat] = cats[b.cat] || {total:0,avail:0}; cats[b.cat].total += b.copies; cats[b.cat].avail += b.available; });
        return `<table><thead><tr><th>Category</th><th>Total Copies</th><th>Available</th><th>Issued</th></tr></thead>
          <tbody>${Object.entries(cats).map(([c,v]) => `<tr><td>${catEmoji[c]||'📚'} ${c}</td><td>${v.total}</td><td>${v.avail}</td><td>${v.total-v.avail}</td></tr>`).join('')}</tbody></table>`;
      })()
    },
    fines: {
      t: '💰 Fine Collection',
      html: `<table><thead><tr><th>Member</th><th>Fine (₹)</th></tr></thead>
        <tbody>${members.filter(m=>m.fine>0).map(m => `<tr><td>${m.name} (${m.id})</td><td style="color:var(--rust);font-weight:600">₹${m.fine}</td></tr>`).join('')||'<tr><td colspan="2" style="text-align:center;color:#aaa">No pending fines 🎉</td></tr>'}</tbody>
        <tfoot><tr><td><strong>Total</strong></td><td><strong>₹${members.reduce((s,m)=>s+m.fine,0)}</strong></td></tr></tfoot></table>`
    },
    popular: {
      t: '⭐ Most Issued Books',
      html: `<table><thead><tr><th>Title</th><th>Category</th><th>Issued Out</th></tr></thead>
        <tbody>${[...books].sort((a,b)=>(b.copies-b.available)-(a.copies-a.available)).slice(0,6).map(b=>`<tr><td>${b.title}</td><td>${b.cat}</td><td><strong>${b.copies-b.available}</strong></td></tr>`).join('')}</tbody></table>`
    },
    members: {
      t: '🎓 Active Members',
      html: `<table><thead><tr><th>Name</th><th>ID</th><th>Branch</th><th>Books Held</th></tr></thead>
        <tbody>${members.filter(m=>m.issued>0).map(m=>`<tr><td>${m.name}</td><td>${m.id}</td><td>${m.branch}</td><td>${m.issued}</td></tr>`).join('')||'<tr><td colspan="4" style="text-align:center;color:#aaa">No active loans</td></tr>'}</tbody></table>`
    },
    monthly: {
      t: '📅 Monthly Summary',
      html: `<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
        ${[['Total Books',books.length,'📚'],['Total Members',members.length,'🎓'],['Books Issued',issuedBooks.length,'📤'],
           ['Available Now',books.reduce((s,b)=>s+b.available,0),'✅'],['Pending Fines','₹'+members.reduce((s,m)=>s+m.fine,0),'💰'],['Overdue',issuedBooks.filter(r=>new Date(r.due)<new Date()).length,'⏰']]
          .map(([l,v,i])=>`<div style="background:var(--paper);border-radius:8px;padding:16px;text-align:center">
            <div style="font-size:1.8rem">${i}</div>
            <div style="font-size:1.5rem;font-weight:700;font-family:'Playfair Display',serif">${v}</div>
            <div style="font-size:0.78rem;color:#888">${l}</div>
          </div>`).join('')}
      </div>`
    }
  };

  const r = reports[type];
  title.textContent = r.t;
  body.innerHTML = r.html;
  card.scrollIntoView({ behavior:'smooth', block:'nearest' });
}

/* ============================================================
   UTILITIES
============================================================ */
function updateStats() {
  const today = new Date();
  const thisMonth = today.getMonth();
  const thisYear  = today.getFullYear();

  // Total books (unique titles in DB)
  const totalBooks = books.length;

  // Books added this month (from added_on field)
  const addedThisMonth = books.filter(b => {
    if (!b.added_on) return false;
    const d = new Date(b.added_on);
    return d.getMonth() === thisMonth && d.getFullYear() === thisYear;
  }).length;

  // Currently issued (not returned)
  const totalIssued = issuedBooks.length;

  // Total members
  const totalMembers = members.length;

  // Overdue count
  const overdueCount = issuedBooks.filter(r => new Date(r.due_date) < today).length;

  // Update DOM — remove loading style once data arrives
  const set = (id, val) => {
    const el = document.getElementById(id);
    if (el) { el.textContent = val; el.classList.remove('stat-loading'); }
  };

  set('stat-books',   totalBooks);
  set('stat-issued',  totalIssued);
  set('stat-members', totalMembers);
  set('stat-overdue', overdueCount);

  // Update "added this month" sub-label
  const sub = document.getElementById('stat-books-sub');
  if (sub) sub.textContent = addedThisMonth > 0 ? `${addedThisMonth} added this month` : 'From database';
}

function clearForm(type) {
  if (type === 'issue') {
    ['issueMemId','issueBookId','issueRemarks'].forEach(id => document.getElementById(id).value = '');
    ['issueDate','issueReturn'].forEach(id => document.getElementById(id).value = '');
  }
}

function globalSearch(q) {
  if (!q) return;
  const ql = q.toLowerCase();
  const bMatch = books.filter(b => b.title.toLowerCase().includes(ql) || b.author.toLowerCase().includes(ql) || b.id.toLowerCase().includes(ql));
  const mMatch = members.filter(m => m.name.toLowerCase().includes(ql) || m.id.toLowerCase().includes(ql));
  if (bMatch.length > 0) {
    navigate('books', document.querySelectorAll('.nav-item')[1]);
    setTimeout(renderBooks, 50);
  } else if (mMatch.length > 0) {
    navigate('members', document.querySelectorAll('.nav-item')[2]);
    setTimeout(renderMembers, 50);
  }
}

function openQuickAdd() { openAddBookModal(); }

function showLandingModal(mode) {
  const title = document.getElementById('landingModalTitle');
  const note  = document.getElementById('landingModalNote');
  const body  = document.getElementById('landingModalBody');
  const email = document.getElementById('landingEmail');
  const pass  = document.getElementById('landingPassword');
  email.value = '';
  pass.value = '';

  if (mode === 'signup') {
    title.textContent = 'User Signup';
    note.textContent = 'Register a new library account. This is a demo UI placeholder.';
  } else if (mode === 'admin') {
    title.textContent = 'Admin Login';
    note.textContent = 'Admin access will be available after backend authentication is implemented.';
  } else {
    title.textContent = 'User Login';
    note.textContent = 'Enter your registered email and password to access the library dashboard.';
  }

  document.getElementById('landingModal').classList.add('open');
}

function hideLandingModal() { document.getElementById('landingModal').classList.remove('open'); }

function submitLandingModal() {
  hideLandingModal();
  showToast('This demo landing form is not connected yet.', 'success');
}

function showToast(msg, type = '') {
  const c = document.getElementById('toastContainer');
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  const icons = { success:'✅', error:'❌', '':'ℹ️' };
  t.innerHTML = `<span>${icons[type]}</span> ${msg}`;
  c.appendChild(t);
  setTimeout(() => t.remove(), 3500);
}

/* ============================================================
   RECENT ACTIVITY (dynamic — populated from database)
============================================================ */
function renderRecentActivity() {
  const feed = document.getElementById('recentActivityFeed');
  if (!feed) return;

  const today = new Date();

  // Build activity entries from issuedBooks (most recent first, max 8)
  const entries = [...issuedBooks].reverse().slice(0, 8).map(r => {
    const dueDate  = new Date(r.due_date);
    const isOverdue = dueDate < today;
    const daysOverdue = isOverdue ? Math.floor((today - dueDate) / 86400000) : 0;

    // Relative time label
    const issued   = new Date(r.issue_date);
    const diffDays = Math.floor((today - issued) / 86400000);
    const timeLabel = diffDays === 0 ? 'Today'
                    : diffDays === 1 ? 'Yesterday'
                    : `${diffDays} days ago`;

    if (isOverdue) {
      return `
        <div class="activity-item">
          <div class="activity-dot overdue">⏰</div>
          <div class="activity-text">
            <strong>${r.member_name} overdue on "${r.book_title}"</strong>
            <p>${daysOverdue} day${daysOverdue !== 1 ? 's' : ''} late · Fine: ₹${daysOverdue * 5} · Member: ${r.member_id}</p>
          </div>
          <span class="activity-time">${timeLabel}</span>
        </div>`;
    }
    return `
      <div class="activity-item">
        <div class="activity-dot issue">📤</div>
        <div class="activity-text">
          <strong>${r.member_name} issued "${r.book_title}"</strong>
          <p>Book ID: ${r.book_id} · Member: ${r.member_id}</p>
        </div>
        <span class="activity-time">${timeLabel}</span>
      </div>`;
  });

  if (entries.length === 0) {
    feed.innerHTML = `<div style="text-align:center;padding:32px;color:#bbb;font-size:0.9rem">No transactions yet. Issue a book to see activity here.</div>`;
  } else {
    feed.innerHTML = entries.join('');
  }
}

/* ============================================================
   CATEGORY BAR CHART
============================================================ */
function renderCategoryBars() {
  const cats = {};
  books.forEach(b => { cats[b.cat] = (cats[b.cat] || 0) + b.copies; });
  const max = Math.max(...Object.values(cats));
  const html = Object.entries(cats).map(([c,v]) => `
    <div style="margin-bottom:10px">
      <div style="display:flex;justify-content:space-between;font-size:0.8rem;margin-bottom:4px">
        <span>${catEmoji[c]||''} ${c}</span><span style="font-weight:600">${v}</span>
      </div>
      <div style="height:8px;background:var(--cream);border-radius:4px;overflow:hidden">
        <div style="height:100%;width:${(v/max*100).toFixed(1)}%;background:var(--gold);border-radius:4px;transition:width 0.5s ease"></div>
      </div>
    </div>`).join('');
  document.getElementById('categoryBars').innerHTML = html;
}

function logoutAdmin() {
  window.location.href = 'dashboard.php?logout=1';
}

/* ============================================================
   SET DEFAULT DATES
============================================================ */
function setDefaultDates() {
  const today = new Date();
  const fmt = d => d.toISOString().split('T')[0];
  const due = new Date(today); due.setDate(due.getDate() + 14);
  document.getElementById('issueDate').value = fmt(today);
  document.getElementById('issueReturn').value = fmt(due);
  document.getElementById('retDate').value = fmt(today);
}

/* ============================================================
   INIT
============================================================ */
window.addEventListener('DOMContentLoaded', () => {
  setDefaultDates();
  fetchData();
  fetchSettings();
});
</script>
</body>
</html>

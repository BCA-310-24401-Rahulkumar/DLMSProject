require('dotenv').config();
const express = require('express');
const mongoose = require('mongoose');
const cors = require('cors');
const session = require('express-session');
const bcrypt = require('bcryptjs');
const path = require('path');
const multer = require('multer');
const fs = require('fs');

const uploadDir = path.join(__dirname, '../frontend/public', 'uploads', 'books');
if (!fs.existsSync(uploadDir)) {
  fs.mkdirSync(uploadDir, { recursive: true });
}

const storage = multer.diskStorage({
  destination: function (req, file, cb) {
    cb(null, uploadDir);
  },
  filename: function (req, file, cb) {
    const ext = path.extname(file.originalname);
    cb(null, 'book_' + Date.now() + ext);
  }
});
const upload = multer({ storage: storage });

const Book = require('./models/Book');
const Member = require('./models/Member');
const IssuedBook = require('./models/IssuedBook');
const ActivityLog = require('./models/ActivityLog');
const Admin = require('./models/Admin');
const DashboardMetric = require('./models/DashboardMetric');
const LibrarySetting = require('./models/LibrarySetting');

const app = express();

app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
// Serve static assets (css, images, js files) but NOT index.html directly
app.use(express.static(path.join(__dirname, '../frontend/public'), { index: false }));
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, '../frontend/views'));

app.use(session({
  secret: 'library_secret_key_123',
  resave: false,
  saveUninitialized: true
}));

// MongoDB Connection
mongoose.connect(process.env.MONGODB_URI || 'mongodb://127.0.0.1:27017/digital_library')
  .then(() => {
    console.log('Connected to MongoDB');
    ensureSettings();
  })
  .catch(err => console.error('MongoDB connection error:', err));

// Log Activity Helper
async function logActivity(type, description, detail = '') {
  try {
    await ActivityLog.create({ type, description, detail });
  } catch (err) {
    console.error('Activity log failed:', err.message);
  }
}

// Ensure default settings exist
async function ensureSettings() {
  const settingsCount = await LibrarySetting.countDocuments();
  if (settingsCount === 0) {
    const defaultSettings = [
      { setting_key: 'library_name', setting_value: 'College Library' },
      { setting_key: 'max_books_per_student', setting_value: '3' },
      { setting_key: 'loan_period_days', setting_value: '14' },
      { setting_key: 'fine_per_day', setting_value: '5' },
      { setting_key: 'academic_year', setting_value: '2025–26' },
      { setting_key: 'librarian_name', setting_value: 'Prof. Rahul Kumar' }
    ];
    await LibrarySetting.insertMany(defaultSettings);
  }
}

// Helper to fetch recent activities for the login page
async function getRecentActivities() {
  try {
    const recentIssues = await IssuedBook.find({ status: { $in: ['Issued', 'Overdue'] } })
      .populate('member_id')
      .populate('book_id')
      .sort({ issue_date: -1 })
      .limit(6)
      .lean();

    return recentIssues.map(ib => ({
      member_name: ib.member_id ? ib.member_id.name : 'Unknown',
      book_title: ib.book_id ? ib.book_id.title : 'Unknown',
      issue_date: ib.issue_date ? ib.issue_date.toISOString().split('T')[0] : '',
      due_date: ib.due_date ? ib.due_date.toISOString().split('T')[0] : '',
      status: ib.status
    }));
  } catch (err) {
    console.error(err);
    return [];
  }
}

// ── ROOT: redirect to login if not authenticated, else to admin panel
app.get('/', (req, res) => {
  if (req.session.admin_logged_in) {
    return res.redirect('/admin');
  }
  return res.redirect('/login');
});

// ── LOGIN PAGE
app.get('/login', async (req, res) => {
  if (req.session.admin_logged_in) return res.redirect('/admin');
  res.render('dashboard', {
    loggedIn: false,
    loginError: '',
    statusMessage: '',
    errorMessage: '',
    stats: { books: 0, members: 0, issued: 0, overdue: 0, activities: await getRecentActivities() },
    adminName: ''
  });
});

// ── ADMIN PANEL (protected — only accessible when logged in)
app.get('/admin', (req, res) => {
  if (!req.session.admin_logged_in) return res.redirect('/login');
  res.sendFile(path.join(__dirname, '../frontend/public', 'index.html'));
});

// ── LOGIN FORM SUBMIT
app.post('/login', async (req, res) => {
  let loginError = '';
  const { email, password } = req.body;

  if (!email) loginError = 'Email is required.';
  else if (!password) loginError = 'Password is required.';
  else {
    try {
      const admin = await Admin.findOne({ email });
      if (admin && admin.status === 'Active' && await bcrypt.compare(password, admin.password)) {
        req.session.admin_logged_in = true;
        req.session.admin_email = admin.email;
        req.session.admin_name = admin.name;
        return res.redirect('/admin');
      } else if (email === 'rahul@gmail.com' && password === '12345') {
        req.session.admin_logged_in = true;
        req.session.admin_name = 'Admin';
        req.session.admin_email = email;
        return res.redirect('/admin');
      } else {
        loginError = 'Invalid credentials. Please try again.';
      }
    } catch (err) {
      loginError = 'Unable to authenticate. Database error.';
    }
  }

  // Login failed — re-render login with error
  res.render('dashboard', {
    loggedIn: false,
    loginError,
    userLoginError: '',
    statusMessage: '',
    errorMessage: '',
    stats: { books: 0, members: 0, issued: 0, overdue: 0, activities: await getRecentActivities() },
    adminName: ''
  });
});

// ── USER DASHBOARD (protected)
app.get('/user', async (req, res) => {
  if (!req.session.user_logged_in) return res.redirect('/login');
  
  try {
    const user = await Member.findById(req.session.user_id).lean();
    if (!user) return res.redirect('/user-logout');
    
    const issuedBooks = await IssuedBook.find({ member_id: user._id, status: { $in: ['Issued', 'Overdue'] } })
      .populate('book_id')
      .sort({ issue_date: -1 })
      .lean();
      
    res.render('user_dashboard', { user, issuedBooks });
  } catch (err) {
    console.error(err);
    res.status(500).send('Server Error');
  }
});

// ── USER LOGIN FORM SUBMIT
app.post('/user-login', async (req, res) => {
  let userLoginError = '';
  const { email, password } = req.body;

  if (!email || !password) {
    userLoginError = 'Email and password are required.';
  } else {
    try {
      const user = await Member.findOne({ email });
      if (user) {
        // If user doesn't have a password set, use default '123456' logic
        let isValid = false;
        if (user.password) {
          isValid = await bcrypt.compare(password, user.password);
        } else if (password === '123456') {
          // Temporarily allow 123456 for users without password, and hash it
          isValid = true;
          user.password = await bcrypt.hash('123456', 10);
          await Member.findByIdAndUpdate(user._id, { password: user.password });
        }

        if (isValid) {
          req.session.user_logged_in = true;
          req.session.user_id = user._id;
          return res.redirect('/user');
        } else {
          userLoginError = 'Invalid credentials.';
        }
      } else {
        userLoginError = 'Member not found.';
      }
    } catch (err) {
      console.error(err);
      userLoginError = 'Authentication error.';
    }
  }

  // Login failed
  res.render('dashboard', {
    loggedIn: false,
    loginError: '',
    userLoginError,
    statusMessage: '',
    errorMessage: '',
    stats: { books: 0, members: 0, issued: 0, overdue: 0, activities: await getRecentActivities() },
    adminName: ''
  });
});

// ── USER LOGOUT
app.get('/user-logout', (req, res) => {
  req.session.user_logged_in = false;
  delete req.session.user_id;
  return res.redirect('/login');
});

// ── LOGOUT (Admin)
app.get('/logout', (req, res) => {
  req.session.admin_logged_in = false;
  delete req.session.admin_email;
  delete req.session.admin_name;
  return res.redirect('/login');
});

// ── Legacy dashboard.php route (backwards compat)
app.all('/dashboard.php', async (req, res) => {
  let loginError = '';
  let statusMessage = '';
  let errorMessage = '';

  if (req.query.logout) {
    req.session.admin_logged_in = false;
    delete req.session.admin_email;
    delete req.session.admin_name;
    return res.redirect('/login');
  }

  if (req.method === 'POST' && req.body.login && !req.body.reset_password) {
    const { email, password } = req.body;
    if (!email) loginError = 'Email is required.';
    else if (!password) loginError = 'Password is required.';
    else {
      try {
        const admin = await Admin.findOne({ email });
        if (admin && admin.status === 'Active' && await bcrypt.compare(password, admin.password)) {
          req.session.admin_logged_in = true;
          req.session.admin_email = admin.email;
          req.session.admin_name = admin.name;
          return res.redirect('/admin');
        } else if (email === 'rahul@gmail.com' && password === '12345') {
          req.session.admin_logged_in = true;
          req.session.admin_name = 'Admin';
          req.session.admin_email = email;
          return res.redirect('/admin');
        } else {
          loginError = 'Invalid credentials. Please try again.';
        }
      } catch (err) {
        loginError = 'Unable to authenticate. Database error.';
      }
    }
  }

  const loggedIn = !!req.session.admin_logged_in;
  if (loggedIn) return res.redirect('/admin');

  res.render('dashboard', {
    loggedIn: false,
    loginError,
    statusMessage,
    errorMessage,
    stats: { books: 0, members: 0, issued: 0, overdue: 0, activities: await getRecentActivities() },
    adminName: ''
  });
});

// API Routes (Replaces api.php)
app.all('/api.php', upload.single('pdf'), async (req, res) => {
  const action = req.query.action || '';
  
  const json_ok = (data = {}) => res.json({ success: true, ...data });
  const json_err = (msg, code = 400) => res.status(code).json({ success: false, error: msg });

  try {
    switch (action) {
      case 'get_data': {
        const books = await Book.find().sort({ added_on: -1 }).lean();
        books.forEach(b => b.id = b._id); // map _id to id for frontend

        const members = await Member.find().sort({ joined_on: -1 }).lean();
        members.forEach(m => m.id = m._id);

        const issuedBooks = await IssuedBook.find({ status: { $in: ['Issued', 'Overdue'] } })
          .populate('member_id')
          .populate('book_id')
          .sort({ issue_date: -1 })
          .lean();
        
        const issued = issuedBooks.map(ib => ({
          id: ib._id,
          member_id: ib.member_id ? ib.member_id._id : '',
          member_name: ib.member_id ? ib.member_id.name : '',
          book_id: ib.book_id ? ib.book_id._id : '',
          book_title: ib.book_id ? ib.book_id.title : '',
          issue_date: ib.issue_date ? ib.issue_date.toISOString().split('T')[0] : '',
          due_date: ib.due_date ? ib.due_date.toISOString().split('T')[0] : '',
          remarks: ib.remarks,
          status: ib.status
        }));

        const activity = await ActivityLog.find().sort({ created_at: -1 }).limit(15).lean();

        return json_ok({ books, members, issuedBooks: issued, activity });
      }

      case 'get_settings': {
        const settings = await LibrarySetting.find().lean();
        const rows = {};
        settings.forEach(s => rows[s.setting_key] = s.setting_value);
        return json_ok({ settings: rows });
      }

      case 'save_settings': {
        if (req.method !== 'POST') return json_err('POST method required.', 405);
        const data = req.body;
        const allowed = ['library_name', 'max_books_per_student', 'loan_period_days', 'fine_per_day', 'academic_year', 'librarian_name'];
        for (const key of allowed) {
          const value = String(data[key] || '').trim();
          await LibrarySetting.findOneAndUpdate({ setting_key: key }, { setting_value: value }, { upsert: true });
        }
        return json_ok({ message: 'Settings saved successfully.' });
      }

      case 'add_book': {
        const { id, title, author, publisher, cat, copies, year } = req.body;
        if (!id || !title || !author) return json_err('Book ID, Title, and Author are required.');
        const exists = await Book.findById(id);
        if (exists) return json_err(`Book ID '${id}' already exists.`);
        
        let pdf_url = null;
        if (req.file) {
          pdf_url = '/uploads/books/' + req.file.filename;
        }

        await Book.create({
          _id: id, title, author, pdf_url, publisher, 
          cat: cat || 'General', 
          copies: Math.max(1, parseInt(copies) || 1),
          available: Math.max(1, parseInt(copies) || 1),
          year: parseInt(year) || new Date().getFullYear()
        });
        await logActivity('add_book', `New book added: "${title}"`, `ID: ${id} · Author: ${author}`);
        return json_ok({ message: `"${title}" added successfully.` });
      }

      case 'delete_book': {
        const { id } = req.body;
        if (!id) return json_err('Book ID required.');
        const isIssued = await IssuedBook.findOne({ book_id: id, status: { $in: ['Issued', 'Overdue'] } });
        if (isIssued) return json_err('Cannot delete: book is currently issued to a member.');
        
        const book = await Book.findById(id);
        if (!book) return json_err('Book not found.');
        const title = book.title;
        await Book.findByIdAndDelete(id);
        await logActivity('delete', `Book deleted: "${title}"`, `ID: ${id}`);
        return json_ok({ message: `Book '${id}' deleted.` });
      }

      case 'edit_book': {
        const { id, title, author, publisher, cat, copies, year } = req.body;
        if (!id || !title || !author) return json_err('Book ID, Title, and Author are required.');

        const book = await Book.findById(id);
        if (!book) return json_err('Book not found.');

        const newCopies = Math.max(1, parseInt(copies) || 1);
        const issuedCopies = Math.max(0, Number(book.copies || 0) - Number(book.available || 0));
        if (newCopies < issuedCopies) {
          return json_err(`Copies cannot be less than currently issued copies (${issuedCopies}).`);
        }

        const updateData = {
          title,
          author,
          publisher,
          cat: cat || 'General',
          copies: newCopies,
          available: newCopies - issuedCopies,
          year: parseInt(year) || new Date().getFullYear()
        };

        if (req.file) {
          updateData.pdf_url = '/uploads/books/' + req.file.filename;
        }

        await Book.findByIdAndUpdate(id, updateData);
        await logActivity('edit_book', `Book updated: "${title}"`, `ID: ${id} · Author: ${author}`);
        return json_ok({ message: `"${title}" updated successfully.` });
      }

      case 'add_member': {
        const { id, name, type, branch, sem, phone, email, password } = req.body;
        if (!id || !name) return json_err('Member ID and Name are required.');
        const exists = await Member.findById(id);
        if (exists) return json_err(`Member ID '${id}' already exists.`);

        const hashedPassword = await bcrypt.hash(password || '123456', 10);

        await Member.create({
          _id: id, name, type: type || 'Student', branch, sem, phone, email, password: hashedPassword
        });
        await logActivity('add_member', `${name} added as ${type || 'Student'}`, `ID: ${id} · Branch: ${branch}`);
        return json_ok({ message: `${name} added as member.` });
      }

      case 'edit_member': {
        const { id, name, type, branch, sem, phone, email, password } = req.body;
        if (!id || !name) return json_err('Member ID and Name are required.');

        const member = await Member.findById(id);
        if (!member) return json_err('Member not found.');

        const updateData = { name, type: type || 'Student', branch, sem, phone, email };
        if (password) {
          updateData.password = await bcrypt.hash(password, 10);
        }

        await Member.findByIdAndUpdate(id, updateData);
        await logActivity('edit_member', `${name}'s details updated`, `ID: ${id}`);
        return json_ok({ message: `Member '${name}' updated successfully.` });
      }

      case 'delete_member': {
        const { id } = req.body;
        if (!id) return json_err('Member ID required.');
        const isIssued = await IssuedBook.findOne({ member_id: id, status: { $in: ['Issued', 'Overdue'] } });
        if (isIssued) return json_err('Cannot remove: member has active book loans.');

        const member = await Member.findById(id);
        if (!member) return json_err('Member not found.');
        const name = member.name;
        await Member.findByIdAndDelete(id);
        await logActivity('delete', `Member removed: ${name}`, `ID: ${id}`);
        return json_ok({ message: `Member '${name}' removed.` });
      }

      case 'issue_book': {
        const { memberId, bookId, issueDate, dueDate, remarks } = req.body;
        if (!memberId || !bookId || !dueDate) return json_err('Member ID, Book ID, and Due Date are required.');

        const member = await Member.findById(memberId);
        if (!member) return json_err(`Member '${memberId}' not found.`);

        const book = await Book.findById(bookId);
        if (!book) return json_err(`Book '${bookId}' not found.`);
        if (book.available < 1) return json_err(`No copies of "${book.title}" available.`);

        const existingIssue = await IssuedBook.findOne({ member_id: memberId, book_id: bookId, status: 'Issued' });
        if (existingIssue) return json_err(`This member already has "${book.title}" issued.`);

        await IssuedBook.create({
          member_id: memberId, book_id: bookId,
          issue_date: new Date(issueDate || new Date()),
          due_date: new Date(dueDate),
          remarks: remarks,
          status: 'Issued'
        });

        await Book.findByIdAndUpdate(bookId, { $inc: { available: -1 } });
        await Member.findByIdAndUpdate(memberId, { $inc: { issued: 1 } });

        await logActivity('issue', `${member.name} issued "${book.title}"`, `Book: ${bookId} · Member: ${memberId} · Due: ${dueDate}`);
        return json_ok({ message: `"${book.title}" issued to ${member.name}.` });
      }

      case 'return_book': {
        const { memberId, bookId, returnDate } = req.body;
        if (!memberId || !bookId) return json_err('Member ID and Book ID are required.');

        const record = await IssuedBook.findOne({ member_id: memberId, book_id: bookId, status: { $in: ['Issued', 'Overdue'] } })
          .populate('member_id').populate('book_id');
        
        if (!record) return json_err(`No active issued record found for Member '${memberId}' / Book '${bookId}'.`);

        const retDateStr = returnDate || new Date().toISOString().split('T')[0];
        const due = new Date(record.due_date);
        const ret = new Date(retDateStr);
        let days = 0;
        if (ret > due) {
          days = Math.floor((ret - due) / (1000 * 60 * 60 * 24));
        }
        const fine = days * 5;

        record.status = 'Returned';
        record.return_date = ret;
        record.fine_paid = fine;
        await record.save();

        await Book.findByIdAndUpdate(bookId, { $inc: { available: 1 } });
        await Member.findByIdAndUpdate(memberId, { 
          $inc: { issued: -1, fine: fine }
        });

        const memberName = record.member_id ? record.member_id.name : memberId;
        const bookTitle = record.book_id ? record.book_id.title : bookId;

        await logActivity('return', `${memberName} returned "${bookTitle}"`, `Fine: ₹${fine} · Days late: ${days}`);
        return json_ok({ message: `"${bookTitle}" returned successfully.`, fine, days_late: days });
      }

      case 'register_admin': {
        const { name, email, password, dob } = req.body;
        if (!name || !email || !password) return json_err('Name, email and password are required.');
        const exists = await Admin.findOne({ email });
        if (exists) return json_err('Email already registered.');

        const hashedPassword = await bcrypt.hash(password, 10);
        await Admin.create({ name, email, password: hashedPassword, dob });
        return json_ok({ message: 'Admin registered successfully.' });
      }
      
      // We can implement 'search', 'get_overdue', 'send_otp', 'verify_otp' etc. if requested but index.php uses only basic ones for main functionality.
      default:
        return json_err(`Unknown or unimplemented action: ${action}`);
    }
  } catch (err) {
    console.error(err);
    return json_err(err.message, 500);
  }
});

// Start server
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Server running on port ${PORT}`);
  console.log(`Site link: http://localhost:${PORT}`);
});

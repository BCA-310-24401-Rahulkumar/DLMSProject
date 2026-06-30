const mongoose = require('mongoose');

const issuedBookSchema = new mongoose.Schema({
  member_id: { type: String, ref: 'Member', required: true },
  book_id: { type: String, ref: 'Book', required: true },
  issue_date: { type: Date, required: true },
  due_date: { type: Date, required: true },
  return_date: { type: Date, default: null },
  remarks: { type: String, default: null },
  status: { type: String, enum: ['Issued', 'Returned', 'Overdue'], required: true, default: 'Issued' },
  fine_paid: { type: Number, required: true, default: 0.00 },
  created_at: { type: Date, default: Date.now }
});

module.exports = mongoose.model('IssuedBook', issuedBookSchema);

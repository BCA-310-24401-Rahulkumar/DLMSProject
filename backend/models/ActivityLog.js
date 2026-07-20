const mongoose = require('mongoose');

const activityLogSchema = new mongoose.Schema({
  type: { type: String, enum: ['issue', 'return', 'add_book', 'edit_book', 'add_member', 'edit_member', 'delete', 'overdue'], required: true },
  description: { type: String, required: true },
  detail: { type: String, default: null },
  created_at: { type: Date, default: Date.now }
});

module.exports = mongoose.model('ActivityLog', activityLogSchema);

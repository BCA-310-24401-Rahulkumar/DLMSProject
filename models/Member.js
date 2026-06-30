const mongoose = require('mongoose');

const memberSchema = new mongoose.Schema({
  _id: { type: String, required: true }, // Replaces MySQL 'id', e.g., 'STU-01'
  name: { type: String, required: true },
  type: { type: String, enum: ['Student', 'Faculty', 'Staff'], required: true, default: 'Student' },
  branch: { type: String, default: null },
  sem: { type: String, default: null },
  phone: { type: String, default: null },
  email: { type: String, default: null },
  password: { type: String, default: null }, // Password for user login
  fine: { type: Number, required: true, default: 0.00 },
  issued: { type: Number, required: true, default: 0 },
  joined_on: { type: Date, default: Date.now }
});

module.exports = mongoose.model('Member', memberSchema);

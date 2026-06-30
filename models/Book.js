const mongoose = require('mongoose');

const bookSchema = new mongoose.Schema({
  _id: { type: String, required: true }, // Replaces MySQL 'id', e.g., 'B-01'
  title: { type: String, required: true },
  author: { type: String, required: true },
  pdf_url: { type: String, default: null },
  publisher: { type: String, default: null },
  cat: { type: String, required: true, default: 'General' },
  copies: { type: Number, required: true, default: 1, min: 0 },
  available: { type: Number, required: true, default: 1, min: 0 },
  year: { type: Number, default: null },
  added_on: { type: Date, default: Date.now }
});

module.exports = mongoose.model('Book', bookSchema);

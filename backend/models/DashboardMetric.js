const mongoose = require('mongoose');

const dashboardMetricSchema = new mongoose.Schema({
  metric_key: { type: String, required: true, unique: true },
  metric_label: { type: String, required: true },
  metric_value: { type: String, required: true, default: '' },
  details: { type: String, default: null },
  updated_at: { type: Date, default: Date.now }
});

dashboardMetricSchema.pre('save', function(next) {
  this.updated_at = Date.now();
  next();
});

module.exports = mongoose.model('DashboardMetric', dashboardMetricSchema);

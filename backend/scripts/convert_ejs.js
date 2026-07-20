const fs = require('fs');
const path = require('path');

const filePath = path.join(__dirname, 'views', 'dashboard.ejs');
let content = fs.readFileSync(filePath, 'utf8');

// Remove PHP blocks at the start (before <!DOCTYPE html>)
const doctypeIndex = content.indexOf('<!DOCTYPE html>');
if (doctypeIndex > -1) {
  content = content.substring(doctypeIndex);
}

// Replace <?php if (...) : ?> with <% if (...) { %>
content = content.replace(/<\?php\s+if\s*\((.*?)\)\s*:\s*\?>/g, '<% if ($1) { %>');

// Replace <?php elseif (...) : ?> with <% } else if (...) { %>
content = content.replace(/<\?php\s+elseif\s*\((.*?)\)\s*:\s*\?>/g, '<% } else if ($1) { %>');

// Replace <?php else : ?> with <% } else { %>
content = content.replace(/<\?php\s+else\s*:\s*\?>/g, '<% } else { %>');

// Replace <?php endif; ?> with <% } %>
content = content.replace(/<\?php\s+endif;\s*\?>/g, '<% } %>');

// Replace <?php foreach (...) : ?> with <% for (...) { %>
// Specially for: <?php foreach ($stats['activities'] as $item) : ?>
content = content.replace(/<\?php\s+foreach\s*\((.*?)\s+as\s+(.*?)\)\s*:\s*\?>/g, '<% for (let $2 of $1) { %>');

// Replace <?php endforeach; ?> with <% } %>
content = content.replace(/<\?php\s+endforeach;\s*\?>/g, '<% } %>');

// Replace <?= htmlspecialchars(...) ?> with <%= ... %>
content = content.replace(/<\?=\s*htmlspecialchars\((.*?)\)\s*\?>/g, '<%= $1 %>');

// Replace <?= ... ?> with <%- ... %> just in case
content = content.replace(/<\?=\s*(.*?)\s*\?>/g, '<%- $1 %>');

// Specific replacements for EJS context
content = content.replace(/\$loggedIn/g, 'loggedIn');
content = content.replace(/\$loginError/g, 'loginError');
content = content.replace(/\$statusMessage/g, 'statusMessage');
content = content.replace(/\$errorMessage/g, 'errorMessage');
content = content.replace(/\$stats\['books'\]/g, 'stats.books');
content = content.replace(/\$stats\['members'\]/g, 'stats.members');
content = content.replace(/\$stats\['issued'\]/g, 'stats.issued');
content = content.replace(/\$stats\['overdue'\]/g, 'stats.overdue');
content = content.replace(/\$stats\['activities'\]/g, 'stats.activities');
content = content.replace(/\$item\['member_name'\]/g, 'item.member_name');
content = content.replace(/\$item\['book_title'\]/g, 'item.book_title');
content = content.replace(/\$item\['issue_date'\]/g, 'item.issue_date');
content = content.replace(/\$item\['due_date'\]/g, 'item.due_date');
content = content.replace(/\$item\['status'\]/g, 'item.status');
content = content.replace(/\$_SESSION\['admin_name'\] \?\? \$_SESSION\['admin_email'\] \?\? 'Admin'/g, 'adminName');
content = content.replace(/empty\((.*?)\)/g, '(!$1 || $1.length === 0)');
content = content.replace(/\$item/g, 'item');

// Write back
fs.writeFileSync(filePath, content);
console.log('Conversion complete.');

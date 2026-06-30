const fs = require('fs');
let content = fs.readFileSync('views/dashboard.ejs', 'utf8');

const originalBlock = `  <% if (! loggedIn) { %>
    <div class="login-wrapper">
      <div class="card login-shell">
        <div class="login-sections">
        <div class="login-section">
          <h2 style="margin-top:0;">Admin Login</h2>
        <p style="color:var(--muted);margin-bottom:24px;">Sign in with the administrator account to view library statistics.</p>
        <% if (loginError) { %>
          <div class="alert"><%= loginError %></div>
        <% } %>
        <% if (statusMessage) { %>
          <div class="alert" style="background:#ecfdf5;color:#0f766e;border-color:rgba(15,118,110,0.22);">
            <%= statusMessage %>
          </div>
        <% } %>
        <form method="post" action="/login">
          <div class="form-group">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" placeholder="admin@gmail.com" required>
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
      
        <div class="login-section">
          <h2 style="margin-top:0;">User Login</h2>
          <p style="color:var(--muted);margin-bottom:24px;">Sign in with your member account to view your issued books.</p>
          <% if (typeof userLoginError !== 'undefined' && userLoginError) { %>
            <div class="alert"><%= userLoginError %></div>
          <% } %>
          <form method="post" action="/user-login">
            <div class="form-group">
              <label for="userEmail">Email address</label>
              <input id="userEmail" name="email" type="email" placeholder="user@gmail.com" required>
            </div>
            <div class="form-group">
              <label for="userPassword">Password</label>
              <input id="userPassword" name="password" type="password" placeholder="Enter password (default: 123456)" required>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:10px;">Sign In as User</button>
          </form>
        </div>
        </div>
      </div>
    </div>`;

const startTag = '<% if (! loggedIn) { %>';
const endTag = '<% } else { %>';
const startIndex = content.indexOf(startTag);
const endIndex = content.indexOf(endTag, startIndex);

if (startIndex !== -1 && endIndex !== -1) {
  content = content.substring(0, startIndex) + originalBlock + '\n  ' + endTag + content.substring(endIndex + endTag.length);
  fs.writeFileSync('views/dashboard.ejs', content);
  console.log('Successfully reverted dashboard.ejs to original layout');
} else {
  console.log('Failed to find tags', startIndex, endIndex);
}

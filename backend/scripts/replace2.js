const fs = require('fs');
let content = fs.readFileSync('views/dashboard.ejs', 'utf8');

const newBlock = `    <style>
      .login-centered-wrapper {
        display: flex; justify-content: center; align-items: flex-start;
        padding: 20px; min-height: 60vh;
      }
      .login-card {
        background: rgba(255, 255, 255, 0.98);
        border-radius: 24px;
        box-shadow: 0 20px 40px rgba(16,42,67,0.08);
        width: 100%; max-width: 500px;
        padding: 36px 40px;
        position: relative;
        overflow: hidden;
      }
      .login-tabs {
        display: flex;
        background: #f0f4f8;
        border-radius: 12px;
        padding: 4px;
        margin-bottom: 28px;
      }
      .login-tab {
        flex: 1;
        text-align: center;
        padding: 12px;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--muted);
        background: transparent;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s;
      }
      .login-tab.active {
        background: #fff;
        color: var(--navy);
        box-shadow: 0 4px 12px rgba(16,42,67,0.05);
      }
      .login-card h2 { margin: 0 0 8px; font-size: 1.6rem; color: var(--navy); }
      .login-card p { color: var(--muted); font-size: 0.95rem; margin: 0 0 24px; line-height: 1.5; }
      .login-form-group { margin-bottom: 20px; }
      .login-form-group label { display: block; font-size: 0.9rem; margin-bottom: 8px; color: var(--muted); font-weight: 600; }
      .login-input {
        width: 100%; padding: 14px 16px; border: 1px solid #d9dbe0; border-radius: 12px;
        background: #f9fafb; font-size: 1rem; color: var(--text); outline: none; transition: border-color 0.2s;
      }
      .login-input:focus { border-color: var(--navy); }
      .login-btn {
        background: var(--navy); color: #fff; border: none; border-radius: 12px;
        padding: 14px 20px; font-size: 1rem; font-weight: 700; cursor: pointer; width: 100%;
        transition: transform 0.2s, box-shadow 0.2s;
      }
      .login-btn:hover { transform: translateY(-1px); box-shadow: 0 10px 20px rgba(16,42,67,0.15); }
      .forgot-link { color: var(--navy); font-size: 0.9rem; text-decoration: none; font-weight: 600; cursor: pointer; background: none; border: none; padding: 0; }
      .forgot-link:hover { text-decoration: underline; }
      .forgot-panel, .reset-panel, .otp-section { display: none; margin-top: 14px; padding-top: 14px; border-top: 1px solid #eff3f6; }
      .forgot-panel.show, .reset-panel.show, .otp-section.show { display: block; }
      .password-requirements { background: #f0f4f8; border-radius: 8px; padding: 12px; margin-top: 8px; }
      .password-requirements h4 { margin: 0 0 8px; font-size: 0.8rem; color: var(--navy); }
      .requirement { font-size: 0.8rem; margin-bottom: 4px; display: flex; align-items: center; gap: 6px; }
      .requirement.unmet { color: var(--danger); }
      .requirement.met { color: #2e7d32; }
      .dummy-otp { margin-top: 14px; padding: 12px; background: #ecfdf5; border: 1px solid rgba(15,118,110,0.2); border-radius: 8px; text-align: center; }
      
      .password-toggle-wrap { position: relative; }
      .password-toggle-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 1.1rem; cursor: pointer; color: var(--muted); }
    </style>
    
    <div class="login-centered-wrapper">
      <div class="login-card">
        <div class="login-tabs">
          <button class="login-tab active" id="tabUser" onclick="switchTab('user')">User Login</button>
          <button class="login-tab" id="tabAdmin" onclick="switchTab('admin')">Admin Login</button>
        </div>

        <% if (typeof userLoginError !== 'undefined' && userLoginError) { %>
          <div class="alert" id="alertUser"><%= userLoginError %></div>
        <% } %>
        <% if (typeof loginError !== 'undefined' && loginError) { %>
          <div class="alert" id="alertAdmin"><%= loginError %></div>
        <% } %>
        <% if (typeof statusMessage !== 'undefined' && statusMessage) { %>
          <div class="alert" style="background:#ecfdf5;color:#0f766e;border-color:rgba(15,118,110,0.22);"><%= statusMessage %></div>
        <% } %>

        <div id="userLoginSection">
          <h2>User Login</h2>
          <p>Sign in with your member account to view your issued books.</p>
          <form method="post" action="/user-login">
            <div class="login-form-group">
              <label>Email address</label>
              <input type="email" name="email" class="login-input" placeholder="user@gmail.com" required>
            </div>
            <div class="login-form-group">
              <label>Password</label>
              <div class="password-toggle-wrap">
                <input type="password" name="password" id="loginUserPass" class="login-input" placeholder="Enter password (default: 123456)" required>
                <button type="button" class="password-toggle-btn" onclick="togglePass('loginUserPass')">👁️</button>
              </div>
            </div>
            <button type="submit" class="login-btn" style="margin-top: 10px;">Sign In as User</button>
          </form>
        </div>

        <div id="adminLoginSection" style="display:none;">
          <h2>Admin Login</h2>
          <p>Sign in with the administrator account to view library statistics.</p>
          <form method="post" action="/login">
            <div class="login-form-group">
              <label>Email address</label>
              <input type="email" name="email" class="login-input" placeholder="admin@gmail.com" required>
            </div>
            <div class="login-form-group">
              <label>Password</label>
              <div class="password-toggle-wrap">
                <input type="password" name="password" id="loginAdminPass" class="login-input" placeholder="Enter password" required>
                <button type="button" class="password-toggle-btn" onclick="togglePass('loginAdminPass')">👁️</button>
              </div>
            </div>
            <input type="hidden" id="otpVerified" name="otp_verified" value="0">
            <input type="hidden" name="login" value="1">
            
            <div style="display:flex; justify-content:space-between; margin-bottom: 20px; align-items: center;">
              <span style="font-size:0.9rem; font-weight:600; color:var(--text);">Forgot password?</span>
              <button type="button" class="forgot-link" id="forgotButton" onclick="toggleForgotPanel()">Forgot password?</button>
            </div>
            
            <button type="submit" class="login-btn">Sign In</button>
            
            <div id="forgotPanel" class="forgot-panel">
              <div id="emailSection">
                <div class="login-form-group">
                  <label>Email Address</label>
                  <input id="resetEmail" name="reset_email" type="email" class="login-input" placeholder="Enter your admin email">
                </div>
                <button type="button" class="login-btn" style="background:var(--teal);" onclick="sendOtp()">Send OTP</button>
              </div>
              
              <div id="otpSection" class="otp-section">
                <div class="login-form-group">
                  <label>Enter OTP</label>
                  <input id="otpCode" name="otp_code" type="text" class="login-input" placeholder="Enter 6-digit OTP" maxlength="6">
                  <p style="font-size:0.85rem; color:var(--muted); margin-top:8px;">An OTP has been sent to your registered email address.</p>
                  <div id="dummyOtpDisplay" class="dummy-otp" style="display: none;">
                    <p style="margin: 0 0 8px; font-size: 0.85rem; color: #0f766e; font-weight:600;">Test OTP (Demo):</p>
                    <div style="font-family: monospace; font-size: 1.2rem; font-weight:bold; color: var(--navy); letter-spacing: 2px;" id="otpValue"></div>
                  </div>
                </div>
                <button type="button" class="login-btn" style="background:var(--teal);" onclick="verifyOtp()">Verify OTP</button>
              </div>
              
              <div id="resetPanel" class="reset-panel">
                <div class="login-form-group">
                  <label>New Password *</label>
                  <input id="newPassword" name="new_password" type="password" class="login-input" placeholder="Create new password" oninput="validatePassword()">
                  <div class="password-requirements">
                    <h4>Password Requirements:</h4>
                    <div class="requirement unmet" id="req-length"><span>✓</span> At least 8 characters</div>
                    <div class="requirement unmet" id="req-upper"><span>✓</span> One uppercase letter (A-Z)</div>
                    <div class="requirement unmet" id="req-lower"><span>✓</span> One lowercase letter (a-z)</div>
                    <div class="requirement unmet" id="req-number"><span>✓</span> One number (0-9)</div>
                    <div class="requirement unmet" id="req-special"><span>✓</span> One special char (!@#$%^&*)</div>
                  </div>
                  <div id="passwordError" style="color:var(--danger); font-size:0.85rem; margin-top:8px; display:none;"></div>
                </div>
                <div class="login-form-group">
                  <label>Confirm Password *</label>
                  <input id="confirmPassword" name="confirm_password" type="password" class="login-input" placeholder="Re-enter password" oninput="validatePassword()">
                </div>
                <button type="submit" name="reset_password" class="login-btn" style="background:var(--teal);" id="setPasswordBtn" disabled>Reset Password</button>
                <p style="color:var(--muted); font-size:0.85rem; margin-top:8px;">After resetting, sign in above.</p>
              </div>
              <p id="forgotMessage" class="forgot-message"></p>
            </div>
          </form>
        </div>
      </div>
    </div>
    
    <script>
      function switchTab(tab) {
        document.getElementById('tabUser').classList.remove('active');
        document.getElementById('tabAdmin').classList.remove('active');
        document.getElementById('userLoginSection').style.display = 'none';
        document.getElementById('adminLoginSection').style.display = 'none';
        
        if(document.getElementById('alertUser')) document.getElementById('alertUser').style.display = 'none';
        if(document.getElementById('alertAdmin')) document.getElementById('alertAdmin').style.display = 'none';
        
        if (tab === 'user') {
          document.getElementById('tabUser').classList.add('active');
          document.getElementById('userLoginSection').style.display = 'block';
          if(document.getElementById('alertUser')) document.getElementById('alertUser').style.display = 'block';
        } else {
          document.getElementById('tabAdmin').classList.add('active');
          document.getElementById('adminLoginSection').style.display = 'block';
          if(document.getElementById('alertAdmin')) document.getElementById('alertAdmin').style.display = 'block';
        }
      }

      function togglePass(id) {
        const input = document.getElementById(id);
        const btn = input.nextElementSibling;
        if (input.type === 'password') {
          input.type = 'text';
          btn.textContent = '🙈';
        } else {
          input.type = 'password';
          btn.textContent = '👁️';
        }
      }

      <% if (typeof loginError !== 'undefined' && loginError) { %>
        switchTab('admin');
      <% } else if (typeof userLoginError !== 'undefined' && userLoginError) { %>
        switchTab('user');
      <% } else { %>
        switchTab('user');
      <% } %>
    </script>
`;

const startTag = '<style>';
const endTag = '<% } else { %>';
const ifIndex = content.indexOf('<% if (! loggedIn) { %>');
const startIndex = content.indexOf(startTag, ifIndex);
const endIndex = content.indexOf(endTag, startIndex);

if (startIndex !== -1 && endIndex !== -1) {
  content = content.substring(0, startIndex) + newBlock + '\n  ' + endTag + content.substring(endIndex + endTag.length);
  fs.writeFileSync('views/dashboard.ejs', content);
  console.log('Successfully reverted dashboard.ejs to light theme with tabs');
} else {
  console.log('Failed to find tags', startIndex, endIndex);
}

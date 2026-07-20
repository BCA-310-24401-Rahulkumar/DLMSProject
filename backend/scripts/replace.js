const fs = require('fs');
let content = fs.readFileSync('views/dashboard.ejs', 'utf8');
const newBlock = `    <style>
      .dark-login-wrapper {
        position: fixed; inset: 0; background: #13141c; color: #e5e7eb;
        display: flex; align-items: center; justify-content: center;
        font-family: 'DM Sans', sans-serif; z-index: 9999; padding: 20px; overflow-y: auto;
      }
      .dark-login-container { width: 100%; max-width: 420px; margin: auto; }
      .role-selector { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
      .role-card {
        background: #1a1b26; border: 1px solid #2d2e3e; border-radius: 12px;
        padding: 16px; text-align: center; cursor: pointer; transition: all 0.2s;
      }
      .role-card.active { background: rgba(107, 92, 231, 0.08); border-color: #6b5ce7; }
      .role-card .icon { font-size: 1.5rem; display: block; margin-bottom: 8px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.5)); }
      .role-card strong { display: block; font-size: 1rem; color: #fff; margin-bottom: 4px; }
      .role-card.active strong { color: #8c7bff; }
      .role-card p { font-size: 0.75rem; color: #8b8d9b; margin: 0; line-height: 1.3; }
      .dark-form-group { margin-bottom: 20px; text-align: left; }
      .dark-form-group label { display: block; font-size: 0.9rem; color: #a0a0ab; margin-bottom: 8px; }
      .dark-form-group label span { color: #ff6b6b; }
      .dark-input {
        width: 100%; background: #0f1015; border: 1px solid #2d2e3e; border-radius: 8px;
        padding: 12px 16px; color: #fff; font-size: 0.95rem; outline: none; transition: border-color 0.2s;
      }
      .dark-input:focus { border-color: #6b5ce7; }
      .dark-btn {
        width: 100%; background: #7a6dfa; color: #fff; border: none; border-radius: 8px;
        padding: 14px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background 0.2s; margin-top: 8px;
      }
      .dark-btn:hover { background: #6b5ce7; }
      .dark-btn:disabled { opacity: 0.6; cursor: not-allowed; }
      .dark-links { display: flex; justify-content: flex-end; margin-top: 16px; }
      .dark-links a, .dark-links button { color: #7a6dfa; font-size: 0.85rem; text-decoration: none; background: none; border: none; cursor: pointer; padding: 0; }
      .dark-links a:hover, .dark-links button:hover { text-decoration: underline; }
      .dark-footer { text-align: center; margin-top: 32px; font-size: 0.85rem; color: #8b8d9b; }
      .dark-footer a { color: #7a6dfa; text-decoration: none; }
      .dark-footer a:hover { text-decoration: underline; }
      .dark-alert {
        background: rgba(255, 107, 107, 0.1); border: 1px solid rgba(255, 107, 107, 0.2);
        color: #ff6b6b; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; text-align: center;
      }
      .dark-alert-success { background: rgba(46, 204, 113, 0.1); border: 1px solid rgba(46, 204, 113, 0.2); color: #2ecc71; }
      .dark-password-wrapper { position: relative; }
      .dark-password-toggle {
        position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
        background: none; border: none; color: #8b8d9b; cursor: pointer; font-size: 1.1rem; padding: 0;
      }
      .forgot-panel, .reset-panel, .otp-section { display: none; margin-top: 14px; padding-top: 14px; border-top: 1px solid #2d2e3e; }
      .forgot-panel.show, .reset-panel.show, .otp-section.show { display: block; }
      .forgot-message { font-size: 0.85rem; margin-top: 12px; }
      .password-requirements { background: #1a1b26; border: 1px solid #2d2e3e; border-radius: 8px; padding: 12px; margin-top: 8px; }
      .password-requirements h4 { margin: 0 0 8px; font-size: 0.8rem; color: #a0a0ab; }
      .requirement { font-size: 0.8rem; margin-bottom: 4px; display: flex; align-items: center; gap: 6px; }
      .requirement.unmet { color: #ff6b6b; }
      .requirement.met { color: #2ecc71; }
      .dummy-otp { margin-top: 14px; padding: 12px; background: rgba(46,204,113,0.1); border: 1px solid rgba(46,204,113,0.2); border-radius: 8px; text-align: center; }
    </style>
    
    <div class="dark-login-wrapper">
      <div class="dark-login-container">
        
        <div style="margin-bottom:20px; color:#a0a0ab; font-size:0.95rem;">Sign in as</div>
        
        <div class="role-selector">
          <div class="role-card active" id="roleStudent" onclick="selectRole('student')">
            <span class="icon">🎓</span>
            <strong>Student</strong>
            <p>Borrow books & view history</p>
          </div>
          <div class="role-card" id="roleAdmin" onclick="selectRole('admin')">
            <span class="icon">🔑</span>
            <strong>Admin</strong>
            <p>Manage books & members</p>
          </div>
        </div>

        <% if (typeof userLoginError !== 'undefined' && userLoginError) { %>
          <div class="dark-alert" id="studentAlert"><%= userLoginError %></div>
        <% } %>
        <% if (typeof loginError !== 'undefined' && loginError) { %>
          <div class="dark-alert" id="adminAlert"><%= loginError %></div>
        <% } %>
        <% if (typeof statusMessage !== 'undefined' && statusMessage) { %>
          <div class="dark-alert dark-alert-success"><%= statusMessage %></div>
        <% } %>

        <div id="studentFormContainer">
          <form method="post" action="/user-login">
            <div class="dark-form-group">
              <label>Email <span>*</span></label>
              <input type="email" name="email" id="userEmail" class="dark-input" placeholder="you@example.com" required>
            </div>
            <div class="dark-form-group">
              <label>Password <span>*</span></label>
              <div class="dark-password-wrapper">
                <input type="password" name="password" id="userPassword" class="dark-input" placeholder="Your password" required>
                <button type="button" class="dark-password-toggle" onclick="toggleDarkPassword('userPassword')">👁️</button>
              </div>
            </div>
            <button type="submit" class="dark-btn">Sign In</button>
            <div class="dark-links">
              <!-- placeholder for student forgot password -->
            </div>
          </form>
        </div>

        <div id="adminFormContainer" style="display:none;">
          <form method="post" action="/login">
            <div id="adminLoginMainFields">
              <div class="dark-form-group">
                <label>Email <span>*</span></label>
                <input type="email" name="email" id="email" class="dark-input" placeholder="you@example.com" required>
              </div>
              <div class="dark-form-group">
                <label>Password <span>*</span></label>
                <div class="dark-password-wrapper">
                  <input type="password" name="password" id="password" class="dark-input" placeholder="Your password" required>
                  <button type="button" class="dark-password-toggle" onclick="toggleDarkPassword('password')">👁️</button>
                </div>
              </div>
              <input type="hidden" id="otpVerified" name="otp_verified" value="0">
              <input type="hidden" name="login" value="1">
              <button type="submit" class="dark-btn">Sign In</button>
            </div>
            
            <div class="dark-links">
              <button type="button" id="forgotButton" onclick="toggleForgotPanel()">Forgot password?</button>
            </div>
            
            <div id="forgotPanel" class="forgot-panel">
              <div id="emailSection">
                <div class="dark-form-group">
                  <label>Email Address</label>
                  <input id="resetEmail" name="reset_email" type="email" class="dark-input" placeholder="Enter your admin email">
                </div>
                <button type="button" class="dark-btn" style="background:#4a4e69" onclick="sendOtp()">Send OTP</button>
              </div>
              
              <div id="otpSection" class="otp-section">
                <div class="dark-form-group">
                  <label>Enter OTP</label>
                  <input id="otpCode" name="otp_code" type="text" class="dark-input" placeholder="Enter 6-digit OTP" maxlength="6">
                  <p style="color:#8b8d9b; font-size:0.8rem; margin-top:8px;">An OTP has been sent to your registered email address.</p>
                  <div id="dummyOtpDisplay" class="dummy-otp" style="display: none;">
                    <p style="margin: 0 0 8px; font-size: 0.85rem; color: #2ecc71;">Test OTP (Demo):</p>
                    <div style="font-family: monospace; font-size: 1.2rem; color: #fff; letter-spacing: 2px;" id="otpValue"></div>
                  </div>
                </div>
                <button type="button" class="dark-btn" style="background:#4a4e69" onclick="verifyOtp()">Verify OTP</button>
              </div>
              
              <div id="resetPanel" class="reset-panel">
                <div class="dark-form-group">
                  <label>New Password <span>*</span></label>
                  <input id="newPassword" name="new_password" type="password" class="dark-input" placeholder="Create new password" oninput="validatePassword()">
                  <div class="password-requirements">
                    <h4>Password Requirements:</h4>
                    <div class="requirement unmet" id="req-length"><span>✓</span> At least 8 characters</div>
                    <div class="requirement unmet" id="req-upper"><span>✓</span> One uppercase letter</div>
                    <div class="requirement unmet" id="req-lower"><span>✓</span> One lowercase letter</div>
                    <div class="requirement unmet" id="req-number"><span>✓</span> One number</div>
                    <div class="requirement unmet" id="req-special"><span>✓</span> One special char (!@#$%^&*)</div>
                  </div>
                  <div id="passwordError" style="color:#ff6b6b; font-size:0.85rem; margin-top:8px; display:none;"></div>
                </div>
                <div class="dark-form-group">
                  <label>Confirm Password <span>*</span></label>
                  <input id="confirmPassword" name="confirm_password" type="password" class="dark-input" placeholder="Re-enter password" oninput="validatePassword()">
                </div>
                <button type="submit" name="reset_password" class="dark-btn" id="setPasswordBtn" disabled>Reset Password</button>
                <p style="color:#8b8d9b; font-size:0.8rem; margin-top:8px;">After resetting, sign in above.</p>
              </div>
              <p id="forgotMessage" class="forgot-message"></p>
            </div>
          </form>
        </div>

        <div class="dark-footer">
          Don't have an account? <a href="#" onclick="alert('Please contact the librarian to register.')">Register here</a>
        </div>
      </div>
    </div>
    
    <script>
      function selectRole(role) {
        document.getElementById('roleStudent').classList.remove('active');
        document.getElementById('roleAdmin').classList.remove('active');
        document.getElementById('studentFormContainer').style.display = 'none';
        document.getElementById('adminFormContainer').style.display = 'none';
        
        if(document.getElementById('studentAlert')) document.getElementById('studentAlert').style.display = 'none';
        if(document.getElementById('adminAlert')) document.getElementById('adminAlert').style.display = 'none';
        
        if (role === 'student') {
          document.getElementById('roleStudent').classList.add('active');
          document.getElementById('studentFormContainer').style.display = 'block';
          if(document.getElementById('studentAlert')) document.getElementById('studentAlert').style.display = 'block';
        } else {
          document.getElementById('roleAdmin').classList.add('active');
          document.getElementById('adminFormContainer').style.display = 'block';
          if(document.getElementById('adminAlert')) document.getElementById('adminAlert').style.display = 'block';
        }
      }

      function toggleDarkPassword(id) {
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
        selectRole('admin');
      <% } else if (typeof userLoginError !== 'undefined' && userLoginError) { %>
        selectRole('student');
      <% } else { %>
        selectRole('student');
      <% } %>
    </script>
`;

const startTag = '<div class="login-wrapper">';
const endTag = '<% } else { %>';
const startIndex = content.indexOf(startTag);
const endIndex = content.indexOf(endTag, startIndex);

if (startIndex !== -1 && endIndex !== -1) {
  content = content.substring(0, startIndex) + newBlock + '\n  ' + endTag + content.substring(endIndex + endTag.length);
  fs.writeFileSync('views/dashboard.ejs', content);
  console.log('Successfully updated dashboard.ejs');
} else {
  console.log('Failed to find tags', startIndex, endIndex);
}

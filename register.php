<?php
session_start();
$settingsFile = __DIR__ . '/admin_db.json';
$adminDb = json_decode(file_get_contents($settingsFile), true) ?? [];
$siteSettings = $adminDb['settings']['site'] ?? [];
$siteLogo = !empty($siteSettings['logoUrl']) ? str_replace('server://', '', $siteSettings['logoUrl']) : 'images/logo.png';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    require_once 'db.php';

    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($username) < 3) {
        echo json_encode(['status' => 'error', 'message' => 'Username must be at least 3 characters', 'field' => 'signupUsername']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Valid email is required', 'field' => 'signupEmail']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters', 'field' => 'signupPassword']);
        exit;
    }

    $stmt = mysqli_prepare($conn, 'SELECT username, email FROM users WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $existing = $result ? mysqli_fetch_assoc($result) : null;

    if ($existing) {
        if (strtolower($existing['username']) === strtolower($username)) {
            echo json_encode(['status' => 'error', 'message' => 'Username already taken', 'field' => 'signupUsername']);
            exit;
        }
        if (strtolower($existing['email']) === strtolower($email)) {
            echo json_encode(['status' => 'error', 'message' => 'Email already registered', 'field' => 'signupEmail']);
            exit;
        }
        echo json_encode(['status' => 'error', 'message' => 'User already exists']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $insert = mysqli_prepare($conn, 'INSERT INTO users (username, email, password, created_at) VALUES (?, ?, ?, NOW())');
    mysqli_stmt_bind_param($insert, 'sss', $username, $email, $passwordHash);

    if (mysqli_stmt_execute($insert)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Unable to create account']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" href="images/cs dream.png" type="image/png">
  <title>CS Dream - Register</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 50%, #3d3d3d 100%);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }

    .container {
      background: linear-gradient(135deg, rgba(26, 26, 26, 0.95) 0%, rgba(45, 45, 45, 0.95) 100%);
      border-radius: 20px;
      border: 2px solid rgba(212, 175, 55, 0.3);
      box-shadow: 0 0 50px rgba(212, 175, 55, 0.3), inset 0 1px 1px rgba(255, 255, 255, 0.1);
      width: 100%;
      max-width: 1000px;
      display: flex;
      position: relative;
      overflow: hidden;
    }

    .sign-in-section {
      flex: 1;
      padding: 50px 40px;
      display: flex;
      justify-content: center;
      align-items: center;
      border-right: 2px solid rgba(212, 175, 55, 0.2);
    }

    .sign-up-card {
      flex: 1;
      background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(240, 213, 126, 0.1) 100%);
      padding: 50px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .logo-container {
      position: relative;
      width: 100%;
      height: 100%;
      display: flex;
      justify-content: center;
      align-items: center;
      max-width: 350px;
      max-height: 350px;
    }

    .logo-container::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: linear-gradient(45deg, transparent 30%, rgba(212, 175, 55, 0.4) 50%, transparent 70%);
      animation: goldShimmerLogo 3s infinite;
      pointer-events: none;
    }

    .logo-img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      filter: drop-shadow(0 0 30px rgba(212, 175, 55, 0.5)) brightness(1.1);
      transition: all 0.3s ease;
      position: relative;
      z-index: 1;
    }

    .logo-img:hover {
      filter: drop-shadow(0 0 40px rgba(212, 175, 55, 0.8)) brightness(1.2);
      transform: scale(1.05);
    }

    .card-title {
      color: #d4af37;
      font-size: 32px;
      font-weight: 600;
      margin-bottom: 25px;
      text-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
    }

    .card-description {
      color: rgba(212, 175, 55, 0.8);
      font-size: 15px;
      margin-bottom: 35px;
      line-height: 1.6;
      max-width: 280px;
    }

    .sign-up-btn {
      background: transparent;
      color: #d4af37;
      border: 2px solid #d4af37;
      padding: 12px 40px;
      border-radius: 25px;
      font-size: 13px;
      font-weight: 600;
      letter-spacing: 1px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .sign-up-btn:hover {
      background: rgba(212, 175, 55, 0.2);
      transform: translateY(-2px);
      box-shadow: 0 10px 40px rgba(212, 175, 55, 0.5);
    }

    .sign-up-btn:active {
      transform: translateY(0);
    }

    form {
      background: transparent;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      width: 100%;
      text-align: center;
    }

    h1 {
      color: #d4af37;
      font-size: 28px;
      font-weight: 600;
      margin-bottom: 20px;
      text-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
      animation: goldGlow 2s ease-in-out infinite;
    }

    .social-icons {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin: 20px 0;
    }

    .social-icon {
      width: 40px;
      height: 40px;
      border: 2px solid #d4af37;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      text-decoration: none;
      color: #d4af37;
      transition: all 0.3s ease;
      background: rgba(212, 175, 55, 0.1);
    }

    .social-icon:hover {
      background: rgba(212, 175, 55, 0.25);
      transform: scale(1.1);
      box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
    }

    .email-text {
      color: rgba(212, 175, 55, 0.7);
      font-size: 13px;
      margin: 15px 0 20px 0;
      display: block;
    }

    input {
      background: rgba(212, 175, 55, 0.1);
      border: 2px solid rgba(212, 175, 55, 0.3);
      padding: 14px 16px;
      margin: 8px 0;
      width: 100%;
      border-radius: 8px;
      font-size: 14px;
      color: #fff;
      transition: all 0.3s ease;
    }

    input:focus {
      outline: none;
      background: rgba(212, 175, 55, 0.15);
      border-color: #d4af37;
      box-shadow: 0 0 20px rgba(212, 175, 55, 0.5);
    }

    input::placeholder {
      color: rgba(212, 175, 55, 0.5);
    }

    .register-btn {
      background: linear-gradient(135deg, #d4af37 0%, #f0d57e 100%);
      color: #1a1a1a;
      border: none;
      padding: 12px 50px;
      border-radius: 25px;
      font-size: 13px;
      font-weight: 600;
      letter-spacing: 1px;
      cursor: pointer;
      margin-top: 20px;
      transition: all 0.3s ease;
      box-shadow: 0 0 30px rgba(212, 175, 55, 0.5);
      position: relative;
      overflow: hidden;
    }

    .register-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
      animation: goldShimmer 2s infinite;
    }

    .register-btn:hover {
      background: linear-gradient(135deg, #f0d57e 0%, #ffd700 100%);
      transform: translateY(-2px);
      box-shadow: 0 10px 40px rgba(212, 175, 55, 0.7);
    }

    .register-btn:active {
      transform: translateY(0);
    }

    .form-switch {
      margin-top: 15px;
      font-size: 13px;
      color: rgba(212, 175, 55, 0.6);
    }

    .field-wrapper {
      position: relative;
      width: 100%;
      margin: 8px 0;
    }

    .field-error {
      font-size: 12px;
      color: #ff6b6b;
      margin-top: 4px;
      text-align: left;
      display: none;
      min-height: 16px;
    }

    .field-error.show {
      display: block;
    }

    .input-group {
      position: relative;
      display: flex;
      align-items: center;
    }

    .password-toggle {
      position: absolute;
      right: 12px;
      background: transparent;
      border: none;
      color: #d4af37;
      cursor: pointer;
      font-size: 16px;
      padding: 8px;
    }

    input.error {
      border-color: #ff6b6b !important;
      background: rgba(255, 107, 107, 0.08) !important;
    }

    input.success {
      border-color: #2ee07a !important;
    }

    .error-message {
      color: #ff6b6b;
      font-size: 13px;
      margin-top: 10px;
      text-align: center;
      display: none;
    }

    .error-message.show {
      display: block;
    }

    .success-message {
      color: #2ee07a;
      font-size: 13px;
      margin-top: 10px;
      text-align: center;
      display: none;
    }

    .success-message.show {
      display: block;
    }

    .register-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .sign-in-link {
      color: #d4af37;
      text-decoration: none;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .sign-in-link:hover {
      color: #f0d57e;
      text-shadow: 0 0 10px rgba(212, 175, 55, 0.6);
      text-decoration: underline;
    }

    .terms-container {
      display: flex;
      align-items: center;
      margin: 16px 0;
      gap: 8px;
      font-size: 13px;
      color: rgba(212, 175, 55, 0.8);
    }

    .terms-container input[type="checkbox"] {
      width: 18px;
      height: 18px;
      margin: 0;
      cursor: pointer;
    }

    .terms-error {
      color: #ff6b6b;
      font-size: 12px;
      display: none;
      margin-top: 4px;
    }

    .terms-error.show {
      display: block;
    }

    @media (max-width: 768px) {
      .container {
        max-width: 100%;
        flex-direction: column;
      }

      .sign-in-section {
        border-right: none;
        border-bottom: 2px solid rgba(212, 175, 55, 0.2);
        padding: 30px 20px;
      }

      .sign-up-card {
        padding: 30px 20px;
      }

      h1 {
        font-size: 24px;
      }

      .card-title {
        font-size: 24px;
      }
    }

    @keyframes goldGlow {
      0%, 100% {
        text-shadow: 0 0 10px rgba(212, 175, 55, 0.5);
      }
      50% {
        text-shadow: 0 0 30px rgba(212, 175, 55, 0.8);
      }
    }

    @keyframes goldShimmer {
      0% {
        left: -100%;
      }
      100% {
        left: 100%;
      }
    }

    @keyframes goldShimmerLogo {
      0% {
        transform: translate(-50%, -50%) rotate(0deg);
      }
      100% {
        transform: translate(-50%, -50%) rotate(360deg);
      }
    }
    /* Floating Back to Top Button */
    #backToTop {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #d4af37, #f0d500);
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #fff;
        box-shadow: 0 8px 30px rgba(212, 175, 55, 0.4);
        z-index: 999;
        transition: all 0.3s ease;
    }
    #backToTop:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 40px rgba(212, 175, 55, 0.6);
    }
    #backToTop.show {
        display: flex;
    }
    @media (max-width: 768px) {
        #backToTop {
            width: 45px;
            height: 45px;
            bottom: 20px;
            right: 20px;
            font-size: 20px;
        }
    }
  </style>
</head>
<body>

<div class="container">
  <div class="sign-in-section">
    <form id="signupForm" class="sign-up-form" onsubmit="event.preventDefault(); signup()">
      <h1>Create Account</h1>

      <div class="social-icons">
        <a href="#" class="social-icon"><i class="fab fa-google"></i></a>
        <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
      </div>

      <span class="email-text">or use your email for registration</span>
      
      <div class="field-wrapper">
        <input type="text" id="signupUsername" placeholder="Username" minlength="3" required />
        <div class="field-error" id="signupUsernameError"></div>
      </div>

      <div class="field-wrapper">
        <input type="text" id="signupName" placeholder="Full Name" required />
        <div class="field-error" id="signupNameError"></div>
      </div>

      <div class="field-wrapper">
        <input type="email" id="signupEmail" placeholder="Email" required />
        <div class="field-error" id="signupEmailError"></div>
      </div>

      <div class="field-wrapper">
        <div class="input-group">
          <input type="password" id="signupPassword" placeholder="Password" minlength="6" required />
          <button type="button" class="password-toggle" onclick="togglePasswordVisibility('signupPassword', this)">
            <i class="fas fa-eye"></i>
          </button>
        </div>
        <div class="field-error" id="signupPasswordError"></div>
      </div>

      <div class="terms-container">
        <input type="checkbox" id="termsCheckbox" required />
        <label for="termsCheckbox">I agree to the Terms and Conditions</label>
      </div>
      <div class="terms-error" id="termsError"></div>

      <div id="signupMessage"></div>
      <button type="submit" class="register-btn" id="signupBtn">REGISTER</button>
      <p class="form-switch"><span>Already have an account?</span> <a href="login.php" class="sign-in-link">Sign In</a></p>
    </form>

    <form id="loginForm" class="sign-up-form" onsubmit="event.preventDefault(); login()" style="display:none">
      <h1>Login</h1>

      <div class="social-icons">
        <a href="#" class="social-icon"><i class="fab fa-google"></i></a>
        <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
      </div>

      <span class="email-text">or use your email account</span>
      
      <div class="field-wrapper">
        <input type="text" id="loginUsername" placeholder="Email or Username" required />
        <div class="field-error" id="loginUsernameError"></div>
      </div>

      <div class="field-wrapper">
        <div class="input-group">
          <input type="password" id="loginPassword" placeholder="Password" required />
          <button type="button" class="password-toggle" onclick="togglePasswordVisibility('loginPassword', this)">
            <i class="fas fa-eye"></i>
          </button>
        </div>
        <div class="field-error" id="loginPasswordError"></div>
      </div>

      <div id="loginMessage"></div>
      <button type="submit" class="register-btn">LOGIN</button>
      <p class="form-switch"><span>Don't have an account?</span> <a href="#" class="sign-in-link" onclick="showForm('signupForm'); return false;">Create one</a></p>
    </form>

    <form id="forgotForm" class="sign-up-form" onsubmit="event.preventDefault(); requestReset()" style="display:none">
      <h1>Forgot Password</h1>

      <span class="email-text">Enter your account email</span>
      
      <div class="field-wrapper">
        <input type="email" id="forgotEmail" placeholder="you@example.com" required />
        <div class="field-error" id="forgotEmailError"></div>
      </div>

      <div id="forgotMessage"></div>
      <button type="submit" class="register-btn">SEND RESET CODE</button>
      <p class="form-switch"><a href="#" class="sign-in-link" onclick="showForm('signupForm'); return false;">Back to Register</a></p>
    </form>

    <form id="resetForm" class="sign-up-form" onsubmit="event.preventDefault(); resetPassword()" style="display:none">
      <h1>Reset Password</h1>

      <span class="email-text">Enter your reset details</span>
      
      <div class="field-wrapper">
        <input type="email" id="resetEmail" placeholder="Your email" required />
        <div class="field-error" id="resetEmailError"></div>
      </div>

      <div class="field-wrapper">
        <input type="text" id="resetCode" placeholder="6-digit code" required />
        <div class="field-error" id="resetCodeError"></div>
      </div>

      <div class="field-wrapper">
        <div class="input-group">
          <input type="password" id="newPassword" placeholder="New password" minlength="6" required />
          <button type="button" class="password-toggle" onclick="togglePasswordVisibility('newPassword', this)">
            <i class="fas fa-eye"></i>
          </button>
        </div>
        <div class="field-error" id="newPasswordError"></div>
      </div>

      <div id="resetMessage"></div>
      <button type="submit" class="register-btn">RESET PASSWORD</button>
      <p class="form-switch"><a href="#" class="sign-in-link" onclick="showForm('signupForm'); return false;">Back to Register</a></p>
    </form>
  </div>

  <div class="sign-up-card">
    <div class="logo-container">
      <img src="<?php echo htmlspecialchars($siteLogo); ?>" alt="CS Dream Logo" class="logo-img" />
    </div>
  </div>
</div>

  <script>
    function showForm(id){
      ['signupForm','loginForm','forgotForm','resetForm'].forEach(x=>{
        const el = document.getElementById(x);
        if(el) el.style.display = (x === id) ? 'block' : 'none';
      });
      ['signupMessage','loginMessage','forgotMessage','resetMessage'].forEach(m=>{
        const el = document.getElementById(m);
        if(el){ el.innerText=''; el.className=''; }
      });
    }

    function showFieldError(fieldId, message) {
      const field = document.getElementById(fieldId);
      const errorEl = document.getElementById(fieldId + 'Error');
      if(field) {
        field.classList.add('error');
        field.classList.remove('success');
      }
      if(errorEl) {
        errorEl.textContent = message;
        errorEl.classList.add('show');
      }
    }

    function showFieldSuccess(fieldId) {
      const field = document.getElementById(fieldId);
      const errorEl = document.getElementById(fieldId + 'Error');
      if(field) {
        field.classList.add('success');
        field.classList.remove('error');
      }
      if(errorEl) errorEl.classList.remove('show');
    }

    async function signup(){
      const username = document.getElementById('signupUsername').value.trim();
      const fullname = document.getElementById('signupName').value.trim();
      const email = document.getElementById('signupEmail').value.trim().toLowerCase();
      const pw = document.getElementById('signupPassword').value;
      const termsCheckbox = document.getElementById('termsCheckbox').checked;
      const msg = document.getElementById('signupMessage');
      const termsError = document.getElementById('termsError');

      msg.innerHTML = '';
      msg.className = '';
      if(termsError) termsError.classList.remove('show');

      if(username.length < 3){ msg.innerHTML = '<span style="color:#ff6b6b">Username too short</span>'; return; }
      if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){ msg.innerHTML = '<span style="color:#ff6b6b">Invalid email</span>'; return; }
      if(pw.length < 6){ msg.innerHTML = '<span style="color:#ff6b6b">Password must be 6+ chars</span>'; return; }
      if(!termsCheckbox){ if(termsError){ termsError.innerText='You must agree to the terms'; termsError.classList.add('show'); } return; }

      const formData = new FormData();
      formData.append('username', username);
      formData.append('fullname', fullname);
      formData.append('email', email);
      formData.append('password', pw);

      try {
        const response = await fetch('register.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        });
        const data = await response.json();

        if(data.status === 'success') {
          msg.innerHTML = '<span style="color:#2ee07a">Account created. Redirecting to login...</span>';
          setTimeout(()=> { location.href = 'login.php'; }, 900);
        } else {
          msg.innerHTML = '<span style="color:#ff6b6b">' + (data.message || 'Registration failed') + '</span>';
          if(data.field) showFieldError(data.field, data.message);
        }
      } catch (error) {
        msg.innerHTML = '<span style="color:#ff6b6b">Unable to reach server. Please try again.</span>';
      }
    }

    async function login(){
      const idOrEmail = document.getElementById('loginUsername').value.trim().toLowerCase();
      const pw = document.getElementById('loginPassword').value;
      const msg = document.getElementById('loginMessage');

      msg.innerHTML = '';
      msg.className = '';

      if(!idOrEmail || !pw){ msg.innerHTML = '<span style="color:#ff6b6b">Fill all fields</span>'; return; }

      const formData = new FormData();
      formData.append('email_or_username', idOrEmail);
      formData.append('password', pw);

      try {
        const response = await fetch('login.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        });
        const data = await response.json();

        if(data.status === 'success') {
          msg.innerHTML = '<span style="color:#2ee07a">Login successful. Redirecting...</span>';
          setTimeout(()=> { location.href = 'home.php'; }, 700);
        } else {
          msg.innerHTML = '<span style="color:#ff6b6b">' + (data.message || 'Login failed') + '</span>';
          if(data.field) showFieldError(data.field, data.message);
        }
      } catch (error) {
        msg.innerHTML = '<span style="color:#ff6b6b">Unable to reach server. Please try again.</span>';
      }
    }

    function requestReset() {
      const msg = document.getElementById('forgotMessage');
      if(msg) msg.innerHTML = '<span style="color:#ff6b6b">Password reset is not available in this version.</span>';
    }

    async function resetPassword() {
      const msg = document.getElementById('resetMessage');
      if(msg) msg.innerHTML = '<span style="color:#ff6b6b">Password reset is not available in this version.</span>';
    }

    (function init(){
      showForm('signupForm');
    })();
  </script>
  <script>
    // Global Keyboard Shortcuts
    (function(){
        document.addEventListener('keydown', (e) => {
            // Ctrl+K or / to focus search (if available)
            if ((e.ctrlKey && e.key === 'k') || e.key === '/') {
                e.preventDefault();
                const searchInput = document.getElementById('searchInput');
                if (searchInput) { searchInput.focus(); searchInput.select(); }
            }
            // Ctrl+Shift+D to toggle dark mode (if available)
            if (e.ctrlKey && e.shiftKey && e.key === 'D') {
                e.preventDefault();
                const modeToggle = document.getElementById('ModeToggle');
                if (modeToggle) { modeToggle.click(); }
            }
            // Alt+H to go home
            if (e.altKey && e.key === 'h') {
              e.preventDefault();
              window.location.href = 'home.php';
            }
            // Ctrl+B to open admin
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
              e.preventDefault();
              window.location.href = 'admin.php';
            }

            // History navigation: '<' => back, '>' => forward
            // Skip when user is typing in an input/textarea or contenteditable
            const active = document.activeElement;
            const isTyping = active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.isContentEditable);
            if (!isTyping) {
              if (e.key === '<') {
                e.preventDefault();
                window.history.back();
              }
              if (e.key === '>') {
                e.preventDefault();
                window.history.forward();
              }
            }
        });
    })();
        // Navigation hint (dismissible)
        (function(){
          try { if (localStorage.getItem('historyHintDismissed')) return; } catch(e) {}
          const hint = document.createElement('div');
          hint.className = 'fixed bottom-4 left-4 bg-gray-900 text-white px-4 py-2 rounded shadow z-50';
          hint.style.opacity = '0';
          hint.style.transition = 'opacity 200ms ease';
          hint.innerHTML = `<span>Press '<' to go back, '>' to go forward</span>`;
          const btn = document.createElement('button');
          btn.className = 'ml-3 bg-gray-700 px-2 py-1 rounded text-sm';
          btn.innerText = 'Got it';
          btn.addEventListener('click', () => { try{ localStorage.setItem('historyHintDismissed','1'); }catch(e){}; hint.remove(); });
          hint.appendChild(btn);
          document.addEventListener('DOMContentLoaded', () => { document.body.appendChild(hint); setTimeout(()=> hint.style.opacity='1', 120); });
          if (document.readyState === 'complete' || document.readyState === 'interactive') { document.body.appendChild(hint); setTimeout(()=> hint.style.opacity='1', 120); }
        })();
  </script>
<script src="clock.js" defer></script>
    <!-- Back to Top Button -->
    <button id="backToTop" aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        // Back to Top Button
        (function(){
            const backToTopBtn = document.getElementById('backToTop');
            
            const scrollToTop = () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            };
            
            // Show button when scrolled down
            window.addEventListener('scroll', () => {
                if (window.pageYOffset > 300) {
                    backToTopBtn.classList.add('show');
                } else {
                    backToTopBtn.classList.remove('show');
                }
            });
            
            // Smooth scroll to top on button click
            backToTopBtn.addEventListener('click', scrollToTop);
            
            // Home key to scroll to top
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Home') {
                    e.preventDefault();
                    scrollToTop();
                }
            });
        })();
    </script>
</body>
</html>


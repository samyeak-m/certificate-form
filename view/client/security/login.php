<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login - NCC</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/static/css/index.css">
    <link rel="stylesheet" href="/static/css/notification.css">
    <link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            padding-top: 20px;
        }

        .login-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 2.5rem;
            background: var(--background-card);
            border-radius: 12px;
            box-shadow: 0 10px 25px var(--shadow-color);
            width: 100%;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-header h2 {
            color: var(--text-dark);
            margin: 0 0 0.5rem 0;
            font-size: 1.8rem;
            border: none;
            padding: 0;
        }

        .login-header p {
            color: var(--text-medium);
            margin: 0;
            font-size: 0.95rem;
        }

        .type-option {
            flex: 1;
            padding: 15px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .type-option:hover {
            border-color: var(--primary-color);
        }

        .type-option.selected {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover-color));
            color: white;
        }

        .type-icon {
            font-size: 2rem;
            margin-bottom: 8px;
        }

        .type-label {
            font-weight: 600;
            font-size: 0.95rem;
        }

        .otp-sent-message {
            display: none;
            padding: 12px;
            background: linear-gradient(135deg, #d4edda, #a8e6cf);
            color: #155724;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
            font-weight: 500;
        }

        .otp-sent-message.show {
            display: block;
        }

        .btn-group {
            display: flex;
            gap: 10px;
        }

        .btn-full {
            width: 100%;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-medium);
        }

        .form-group input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(54, 117, 136, 0.1);
        }

        .required-star {
            color: var(--error-color);
        }

        .login-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .login-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .login-footer a:hover {
            color: var(--primary-hover-color);
            text-decoration: underline;
        }

        .btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-hover-color);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }

        .btn-secondary:hover {
            background: var(--secondary-hover-color);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2>🔐 User Login</h2>
            <p>Sign in to view your certificates</p>
        </div>

        <div class="otp-sent-message" id="otpSentMessage">
            ✅ OTP sent! Check your email
        </div>

        <form id="otp-login-form" onsubmit="event.preventDefault(); sendOtp();">
            <div class="form-group" id="emailGroup">
                <label for="email">Email Address <span class="required-star">*</span></label>
                <input type="email" id="email" name="email" required placeholder="your@email.com" autocomplete="email">
            </div>

            <div class="form-group" id="otpGroup" style="display: none;">
                <label for="otp">Enter OTP <span class="required-star">*</span></label>
                <input type="text" id="otp" name="otp" maxlength="6" placeholder="Enter 6-digit code" autocomplete="one-time-code">
            </div>

            <button type="submit" class="btn btn-primary" id="loginBtn">Send OTP</button>
            
            <button type="button" class="btn btn-secondary" id="resendBtn" style="display: none;" onclick="resendOtp()">
                Resend OTP
            </button>
        </form>

        <div class="login-footer">
            <a href="/">← Back to Home</a>
            <span style="margin: 0 10px;">|</span>
            <a href="/adminlogin">Admin Login</a>
        </div>
    </div>

    <script src="/static/js/notification.js"></script>
    <script src="/static/js/service/apiService.js"></script>
    <script>
        let url = new URLSearchParams(window.location.search).get('type') || 'individual';
        let selectedType = url;
        let currentEmail = '';
        let otpSent = false;

        function selectType(type) {
            selectedType = type;
            
            document.querySelectorAll('.type-option').forEach(opt => {
                opt.classList.toggle('selected', opt.dataset.type === type);
            });
            resetForm();
        }

        function resetForm() {
            document.getElementById('email').value = '';
            document.getElementById('otp').value = '';
            document.getElementById('emailGroup').style.display = 'block';
            document.getElementById('otpGroup').style.display = 'none';
            document.getElementById('loginBtn').textContent = 'Send OTP';
            document.getElementById('resendBtn').style.display = 'none';
            document.getElementById('otpSentMessage').classList.remove('show');
            otpSent = false;
        }

        async function sendOtp() {
            const email = document.getElementById('email').value.trim();
            
            if (!otpSent) {
                if (!email) {
                    showNotification({ type: 'error', message: 'Please enter your email' });
                    return;
                }
                
                if (!validateEmail(email)) {
                    showNotification({ type: 'error', message: 'Please enter a valid email' });
                    return;
                }
                
                const btn = document.getElementById('loginBtn');
                btn.disabled = true;
                btn.textContent = 'Sending...';
                
                try {
                    const response = await ApiService.create('otp', { 
                        email: email,
                        type: selectedType
                    });
                    
                    if (response.status === 'success') {
                        currentEmail = email;
                        otpSent = true;
                        document.getElementById('emailGroup').style.display = 'none';
                        document.getElementById('otpGroup').style.display = 'block';
                        document.getElementById('loginBtn').textContent = 'Verify OTP';
                        document.getElementById('resendBtn').style.display = 'block';
                        document.getElementById('otpSentMessage').classList.add('show');
                        document.getElementById('otp').focus();
                        showNotification({ type: 'success', message: 'OTP sent to your email!' });
                    }
                } catch (error) {
                    showNotification({ type: 'error', message: error.message || 'Failed to send OTP' });
                } finally {
                    btn.disabled = false;
                }
            } else {

                verifyOtp();
            }
        }
        
        function validateEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }
        
        async function verifyOtp() {
            const otp = document.getElementById('otp').value.trim();
            
            if (!otp || otp.length !== 6) {
                showNotification({ type: 'error', message: 'Please enter the 6-digit OTP' });
                return;
            }
            
            const btn = document.getElementById('loginBtn');
            btn.disabled = true;
            btn.textContent = 'Verifying...';
            
            try {
                const response = await ApiService.update('otp', null, {
                    email: currentEmail,
                    otp: otp,
                    type: selectedType
                });
                
                if (response.status === 'success') {
                    showNotification({ type: 'success', message: 'Login successful! Redirecting...' });
                    setTimeout(() => {
                        window.location.href = response.redirect || '/';
                    }, 1000);
                }
            } catch (error) {
                showNotification({ type: 'error', message: error.message || 'Invalid OTP' });
                document.getElementById('otp').value = '';
                document.getElementById('otp').focus();
            } finally {
                btn.disabled = false;
                btn.textContent = 'Verify OTP';
            }
        }
        
        function resendOtp() {
            otpSent = false;
            document.getElementById('emailGroup').style.display = 'block';
            document.getElementById('otpGroup').style.display = 'none';
            document.getElementById('loginBtn').textContent = 'Send OTP';
            document.getElementById('resendBtn').style.display = 'none';
            document.getElementById('otpSentMessage').classList.remove('show');
            sendOtp();
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('otp').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    verifyOtp();
                }
            });
            

            document.getElementById('otp').addEventListener('input', function(e) {
                if (e.target.value.length === 6) {
                    verifyOtp();
                }
            });
        });
    </script>
</body>
</html>
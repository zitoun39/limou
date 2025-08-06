<?php
session_start();

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة المختبر</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/enhanced-style.css">
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧪</text></svg>">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1 class="login-title">نظام إدارة المختبر</h1>
                <p class="login-subtitle">تسجيل الدخول إلى حسابك</p>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="loginForm" novalidate>
                <div class="form-group">
                    <label for="username" class="form-label">
                        <span>اسم المستخدم أو البريد الإلكتروني</span>
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="username" 
                        name="username" 
                        required 
                        autocomplete="username"
                        placeholder="أدخل بريدك الإلكتروني"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <span>كلمة المرور</span>
                    </label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password" 
                        required 
                        autocomplete="current-password"
                        placeholder="أدخل كلمة المرور"
                    >
                </div>
                
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <button type="submit" class="btn btn-primary" id="loginBtn">
                    <span id="loginBtnText">تسجيل الدخول</span>
                </button>
            </form>
            
            <div class="help-text">
                <strong>للاختبار:</strong><br>
                البريد الإلكتروني: ahmed@lab.com<br>
                كلمة المرور: password123
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced login form with better UX
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');
            const loginBtnText = document.getElementById('loginBtnText');
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');

            // Add input validation and styling
            function validateInput(input) {
                const value = input.value.trim();
                const isValid = value.length > 0;
                
                if (isValid) {
                    input.style.borderColor = 'var(--success-color)';
                } else {
                    input.style.borderColor = 'var(--danger-color)';
                }
                
                return isValid;
            }

            // Real-time validation
            usernameInput.addEventListener('blur', () => validateInput(usernameInput));
            passwordInput.addEventListener('blur', () => validateInput(passwordInput));

            // Enhanced form submission
            loginForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                // Validate inputs
                const isUsernameValid = validateInput(usernameInput);
                const isPasswordValid = validateInput(passwordInput);
                
                if (!isUsernameValid || !isPasswordValid) {
                    showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
                    return;
                }
                
                // Show loading state
                setLoadingState(true);
                
                const formData = new FormData(this);
                const data = {
                    username: formData.get('username'),
                    password: formData.get('password'),
                    csrf_token: formData.get('csrf_token')
                };

                try {
                    const response = await fetch('requests/login.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    });

                    const result = await response.json();
                    
                    if (result.success) {
                        showAlert('تم تسجيل الدخول بنجاح! جاري التحويل...', 'success');
                        
                        // Add success animation
                        loginBtn.style.background = 'linear-gradient(135deg, var(--success-color), #059669)';
                        
                        setTimeout(() => {
                            window.location.href = 'pages/dashboard.php';
                        }, 1500);
                    } else {
                        showAlert(result.message || 'خطأ في تسجيل الدخول', 'danger');
                        setLoadingState(false);
                        
                        // Shake animation for error
                        loginForm.style.animation = 'shake 0.5s ease-in-out';
                        setTimeout(() => {
                            loginForm.style.animation = '';
                        }, 500);
                    }
                } catch (error) {
                    console.error('Login error:', error);
                    showAlert('خطأ في الاتصال بالخادم. يرجى المحاولة مرة أخرى.', 'danger');
                    setLoadingState(false);
                }
            });

            function setLoadingState(loading) {
                if (loading) {
                    loginBtn.classList.add('btn-loading');
                    loginBtn.disabled = true;
                    loginBtnText.textContent = 'جاري تسجيل الدخول...';
                } else {
                    loginBtn.classList.remove('btn-loading');
                    loginBtn.disabled = false;
                    loginBtnText.textContent = 'تسجيل الدخول';
                    loginBtn.style.background = '';
                }
            }

            function showAlert(message, type) {
                const alertContainer = document.getElementById('alert-container');
                const alertId = 'alert-' + Date.now();
                
                alertContainer.innerHTML = `
                    <div class="alert alert-${type}" role="alert" id="${alertId}">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span>${message}</span>
                            <button type="button" class="btn-close" onclick="closeAlert('${alertId}')" aria-label="إغلاق">
                                ✕
                            </button>
                        </div>
                    </div>
                `;
                
                // Auto-hide success messages
                if (type === 'success') {
                    setTimeout(() => {
                        closeAlert(alertId);
                    }, 3000);
                }
            }

            // Global function for closing alerts
            window.closeAlert = function(alertId) {
                const alert = document.getElementById(alertId);
                if (alert) {
                    alert.style.animation = 'slideOut 0.3s ease-in';
                    setTimeout(() => {
                        alert.remove();
                    }, 300);
                }
            };

            // Add shake animation CSS
            const style = document.createElement('style');
            style.textContent = `
                @keyframes shake {
                    0%, 100% { transform: translateX(0); }
                    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                    20%, 40%, 60%, 80% { transform: translateX(5px); }
                }
                
                @keyframes slideOut {
                    from {
                        opacity: 1;
                        transform: translateY(0);
                    }
                    to {
                        opacity: 0;
                        transform: translateY(-10px);
                    }
                }
            `;
            document.head.appendChild(style);

            // Add keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && (e.target === usernameInput || e.target === passwordInput)) {
                    e.preventDefault();
                    loginForm.dispatchEvent(new Event('submit'));
                }
            });

            // Focus first input on load
            usernameInput.focus();
        });
    </script>
</body>
</html>


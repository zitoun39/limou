<?php
session_start();
if (isset($_SESSION["user_id"])) {
    header("Location: pages/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة المختبر</title>
    <link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="assets/css/enhanced-style.css">
</head>
<body>
    <div class="container">
        <div class="login-card">
            <div class="card-header">
                <h1>نظام إدارة المختبر</h1>
                <p>تسجيل الدخول إلى حسابك</p>
            </div>
            <div class="card-body">
                <div id="alertMessage" class="alert" style="display: none;"></div>
                <div class="mb-3">
                    <label for="username" class="form-label">اسم المستخدم أو البريد الإلكتروني</label>
                    <input type="text" class="form-control" id="username" placeholder="أدخل بريدك الإلكتروني">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <input type="password" class="form-control" id="password" placeholder="أدخل كلمة المرور">
                </div>
                <button type="submit" class="btn btn-primary w-100" id="loginButton">تسجيل الدخول</button>
                <div class="test-credentials mt-3">
                    <p>للاختبار:</p>
                    <p>البريد الإلكتروني: ahmed@lab.com</p>
                    <p>كلمة المرور: password123</p>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("loginButton").addEventListener("click", async () => {
            const username = document.getElementById("username").value;
            const password = document.getElementById("password").value;
            const alertMessage = document.getElementById("alertMessage");

            try {
                const response = await fetch("requests/login.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                    },
                    body: JSON.stringify({ username, password }),
                });

                const data = await response.json();

                if (data.success) {
                    alertMessage.className = "alert alert-success";
                    alertMessage.textContent = data.message;
                    alertMessage.style.display = "block";
                    window.location.href = "pages/dashboard.php";
                } else {
                    alertMessage.className = "alert alert-danger";
                    alertMessage.textContent = data.message;
                    alertMessage.style.display = "block";
                }
            } catch (error) {
                alertMessage.className = "alert alert-danger";
                alertMessage.textContent = "خطأ في الاتصال بالخادم. يرجى المحاولة مرة أخرى.";
                alertMessage.style.display = "block";
                console.error("Error:", error);
            }
        });
    </script>
</body>
</html>


<?php
session_start();
require_once 'config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];
    $full_name = $_POST['full_name'];
    
    // ثغرة: لا يوجد تحقق من صحة المدخلات
    // ثغرة: كلمات المرور غير مشفرة
    $sql = "INSERT INTO users (username, password, email, full_name) 
            VALUES ('$username', '$password', '$email', '$full_name')";
    
    if (mysqli_query($conn, $sql)) {
        $message = "تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول.";
    } else {
        $message = "حدث خطأ: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التسجيل - المستشفى العام</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">المستشفى العام</div>
            <ul>
                <li><a href="index.php">الرئيسية</a></li>
                <li><a href="login.php">تسجيل الدخول</a></li>
                <li><a href="register.php">التسجيل</a></li>
            </ul>
        </nav>
    </header>

    <main class="auth-container">
        <div class="auth-box">
            <h2>إنشاء حساب جديد</h2>
            
            <?php if($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="full_name">الاسم الكامل:</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">البريد الإلكتروني:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="username">اسم المستخدم:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">كلمة المرور:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn-primary">تسجيل</button>
            </form>
        </div>
    </main>
</body>
</html>
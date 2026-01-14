<?php
session_start();
require_once 'config/database.php';
// ❌ عرض مسارات النظام
if(isset($_GET['debug'])) {
    echo "<div class='debug-info'>";
    echo "المسار: " . __FILE__ . "<br>";
    echo "المجلد: " . __DIR__ . "<br>";
    echo "إصدار PHP: " . phpversion() . "<br>";
    echo "معلومات الخادم: <pre>" . print_r($_SERVER, true) . "</pre>";
    echo "</div>";
}

// ❌ يمكن تعديل أي مستخدم عن طريق تغيير ID في الرابط
$edit_user_id = $_GET['user_id']; // يأخذ مباشرة من URL

if(isset($_POST['update_profile'])) {
    $new_email = $_POST['email'];
    // ❌ يمكن تحديث أي مستخدم
    $sql = "UPDATE users SET email = '$new_email' WHERE id = $edit_user_id";
    mysqli_query($conn, $sql);
}

// عرض معلومات المستخدم
$sql = "SELECT * FROM users WHERE id = $edit_user_id";
// ❌ يمكن عرض معلومات أي مستخدم

// ثغرة: IDOR (Insecure Direct Object Reference)
$user_id = isset($_GET['id']) ? $_GET['id'] : ($_SESSION['user_id'] ?? 1);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    // ثغرة: تحديث أي مستخدم بدون تحقق
    $sql = "UPDATE users SET full_name = '$full_name', email = '$email' WHERE id = $user_id";
    
    // ثغرة: تحديث كلمة المرور بدون تشفير
    if(!empty($new_password)) {
        $sql = "UPDATE users SET full_name = '$full_name', email = '$email', password = '$new_password' WHERE id = $user_id";
    }
    
    if(mysqli_query($conn, $sql)) {
        $message = "تم تحديث الملف الشخصي بنجاح!";
    } else {
        $message = "خطأ: " . mysqli_error($conn);
    }
}

// ثغرة: جلب بيانات أي مستخدم
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - المستشفى العام</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">المستشفى العام</div>
            <ul>
                <li><a href="index.php">الرئيسية</a></li>
                <li><a href="dashboard.php">لوحة التحكم</a></li>
                <li><a href="patients.php">المرضى</a></li>
                <li><a href="appointments.php">المواعيد</a></li>
                <li><a href="prescriptions.php">الوصفات</a></li>
                <li><a href="profile.php">الملف الشخصي</a></li>
                <li><a href="logout.php">تسجيل الخروج</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <h1>الملف الشخصي - المستشفى العام</h1>
        
        <?php if(isset($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- ثغرة: IDOR - يمكن تغيير ID في الرابط -->
        <p>عرض ملف المستخدم رقم: <?php echo $user_id; ?></p>
        
        <div class="profile-form">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="full_name">الاسم الكامل:</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo $user['full_name'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">البريد الإلكتروني:</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo $user['email'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="username">اسم المستخدم:</label>
                    <input type="text" id="username" value="<?php echo $user['username'] ?? ''; ?>" disabled>
                </div>
                
                <h3>تغيير كلمة المرور</h3>
                <div class="form-group">
                    <label for="current_password">كلمة المرور الحالية:</label>
                    <input type="password" id="current_password" name="current_password">
                </div>
                
                <div class="form-group">
                    <label for="new_password">كلمة المرور الجديدة:</label>
                    <input type="password" id="new_password" name="new_password">
                </div>
                
                <button type="submit" class="btn-primary">حفظ التغييرات</button>
            </form>
        </div>
        
        <!-- ثغرة: عرض معلومات حساسة -->
        <div class="debug-section">
            <h3>معلومات التصحيح (يجب إخفاؤها في الإنتاج)</h3>
            <pre>
رقم المستخدم: <?php echo $user_id; ?>
الجلسة: <?php print_r($_SESSION); ?>
طلب POST الأخير: <?php print_r($_POST); ?>
            </pre>
        </div>
    </main>
</body>
</html>
<?php
session_start();
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المستشفى العام - الرئيسية</title>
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
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="dashboard.php">لوحة التحكم</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main>
        <section class="hero">
            <h1>مرحبًا بكم في المستشفى العام</h1>
            <p>نقدم لكم أفضل الخدمات الطبية والرعاية الصحية المتكاملة</p>
            
            <!-- ثغرة: XSS Reflected -->
            <div class="search-box">
                <h3>ابحث عن معلومات طبية</h3>
                <form method="GET">
                    <input type="text" name="search" placeholder="أدخل كلمة البحث..." 
                           value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                    <button type="submit">بحث</button>
                </form>
                
                <?php
                // ثغرة XSS: عرض المدخلات بدون تنقية
                if(isset($_GET['search'])) {
                    echo "<p>نتائج البحث عن: " . $_GET['search'] . "</p>";
                    // محاكاة نتائج البحث
                    echo "<ul>";
                    echo "<li>معلومات عن " . $_GET['search'] . "</li>";
                    echo "<li>علاج " . $_GET['search'] . "</li>";
                    echo "<li>أعراض " . $_GET['search'] . "</li>";
                    echo "</ul>";
                }
                ?>
            </div>
        </section>

        <section class="features">
            <h2>خدمات المستشفى</h2>
            <div class="features-grid">
                <div class="feature">
                    <h3>الطوارئ</h3>
                    <p>خدمة طوارئ على مدار 24 ساعة</p>
                </div>
                <div class="feature">
                    <h3>المختبرات</h3>
                    <p>تحاليل طبية دقيقة ومتطورة</p>
                </div>
                <div class="feature">
                    <h3>الأقسام المتخصصة</h3>
                    <p>أقسام طبية متخصصة بشتى التخصصات</p>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <p>© 2023 المستشفى العام. جميع الحقوق محفوظة.</p>
        <!-- ثغرة: معلومات حساسة -->
        <div style="display:none;" id="debug-info">
            إصدار النظام: 1.0.0<br>
            مسار الملفات: <?php echo __FILE__; ?><br>
            معلومات الاتصال بقاعدة البيانات: localhost, root, (كلمة سر فارغة)
        </div>
    </footer>
</body>
</html>
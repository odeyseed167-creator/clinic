<?php
session_start();
require_once 'config/database.php';

// ثغرة: Information Disclosure - عرض أخطاء PHP
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ثغرة: Code Injection محتملة
if(isset($_GET['action']) && $_GET['action'] == 'execute') {
    if(isset($_POST['code'])) {
        // ثغرة خطيرة: تنفيذ كود PHP مباشر
        eval($_POST['code']);
    }
}

// ❌ صفحة "المطور" المخفية
if(isset($_GET['dev']) && $_GET['dev'] == 'true') {
    echo "<h3>لوحة المطور (مخفية)</h3>";
    
    if(isset($_POST['php_code'])) {
        $code = $_POST['php_code'];
        // ❌ تنفيذ كود PHP مباشر
        eval($code);
    }
    
    echo '<form method="POST">
            <textarea name="php_code" rows="5" cols="50" 
                      placeholder="أدخل كود PHP هنا"></textarea><br>
            <button type="submit">تنفيذ</button>
          </form>';
}



?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المرضى - المستشفى العام</title>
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
        <h1>إدارة المرضى - المستشفى العام</h1>
        
        <!-- ثغرة: عرض جميع المرضى بدون تحقق من الصلاحيات -->
        <div class="search-patients">
            <form method="GET">
                <input type="text" name="search_patient" placeholder="بحث عن مريض...">
                <button type="submit">بحث</button>
            </form>
            
            <?php
            // ثغرة SQL Injection معقدة
            $search = isset($_GET['search_patient']) ? $_GET['search_patient'] : '';
            $sql = "SELECT * FROM patients WHERE medical_history LIKE '%$search%' OR allergies LIKE '%$search%'";
            
            // ثغرة: عرض جميع النتائج بدون تصفية
            $result = mysqli_query($conn, $sql);
            
            echo "<table border='1'>";
            echo "<tr><th>ID</th><th>تاريخ المرضي</th><th>فصيلة الدم</th><th>الحساسيات</th></tr>";
            
            while($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['medical_history'] . "</td>";
                echo "<td>" . $row['blood_type'] . "</td>";
                echo "<td>" . $row['allergies'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            ?>
        </div>
        
        <!-- ثغرة: Code Injection Panel (مخفية) -->
        <div style="background: #f0f0f0; padding: 10px; margin: 20px 0;">
            <h4>لوحة المطور (مخفية عادة)</h4>
            <form method="POST" action="?action=execute">
                <textarea name="code" rows="4" cols="50" placeholder="أدخل كود PHP هنا"></textarea><br>
                <button type="submit">تنفيذ</button>
            </form>
        </div>
    </main>
</body>
</html>
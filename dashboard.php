<?php
session_start();
require_once 'config/database.php';

// ثغرة: Broken Access Control - لا يوجد تحقق من تسجيل الدخول
// if(!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - المستشفى العام</title>
    <link rel="stylesheet" href="css/style.css">
    <script>
    // ثغرة: DOM-Based XSS
    function showWelcome() {
        var name = document.getElementById('welcome-name').value;
        document.getElementById('welcome-message').innerHTML = 'مرحبًا، ' + name;
    }
    </script>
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
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <li><a href="admin.php">لوحة الإدارة</a></li>
                <?php endif; ?>
                <li><a href="logout.php">تسجيل الخروج</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <h1>لوحة التحكم - المستشفى العام</h1>
        
        <div class="dashboard-cards">
            <div class="card">
                <h3>مرحبًا <?php echo $_SESSION['username'] ?? 'زائر'; ?></h3>
                <p>دورك: <?php echo $_SESSION['role'] ?? 'غير معروف'; ?></p>
                
                <!-- ثغرة XSS DOM-Based -->
                <div class="xss-test">
                    <input type="text" id="welcome-name" placeholder="أدخل اسمك">
                    <button onclick="showWelcome()">ترحيب</button>
                    <div id="welcome-message"></div>
                </div>
            </div>
            
            <div class="card">
                <h3>إحصائيات سريعة</h3>
                <?php
                // ثغرة SQL Injection في الاستعلامات
                $user_id = $_SESSION['user_id'] ?? 0;
                
                // استعلام غير آمن
                $sql = "SELECT COUNT(*) as count FROM appointments WHERE patient_id = $user_id";
                $result = mysqli_query($conn, $sql);
                $appointments = mysqli_fetch_assoc($result);
                
                $sql2 = "SELECT * FROM patients WHERE user_id = $user_id";
                $result2 = mysqli_query($conn, $sql2);
                $patient_info = mysqli_fetch_assoc($result2);
                ?>
                <p>عدد المواعيد: <?php echo $appointments['count']; ?></p>
                <?php if($patient_info): ?>
                    <p>فصيلة الدم: <?php echo $patient_info['blood_type']; ?></p>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h3>آخر المواعيد</h3>
                <ul>
                <?php
                // ثغرة: SQL Injection أخرى
                $sql = "SELECT * FROM appointments WHERE patient_id = $user_id ORDER BY appointment_date DESC LIMIT 3";
                $result = mysqli_query($conn, $sql);
                
                while($row = mysqli_fetch_assoc($result)) {
                    echo "<li>" . $row['appointment_date'] . " - " . $row['status'] . "</li>";
                }
                ?>
                </ul>
            </div>
        </div>
        
        <!-- ثغرة: File Inclusion -->
        <div class="file-inclusion">
            <h3>تحميل التقارير</h3>
            <form method="GET">
                <select name="report">
                    <option value="report1.txt">تقرير 1</option>
                    <option value="report2.txt">تقرير 2</option>
                </select>
                <button type="submit">تحميل</button>
            </form>
            
            <?php
            // ثغرة Local File Inclusion
            if(isset($_GET['report'])) {
                $file = $_GET['report'];
                echo "<h4>محتوى التقرير:</h4>";
                echo "<pre>";
                // ثغرة: لا يوجد تحقق من المسار
                include($file);
                echo "</pre>";
            }
            ?>
        </div>
    </main>
</body>
</html>
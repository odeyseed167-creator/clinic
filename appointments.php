<?php
session_start();
require_once 'config/database.php';

// ثغرة: CSRF - لا يوجد تحقق من Token
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $appointment_date = $_POST['appointment_date'];
    $symptoms = $_POST['symptoms'];
    
    // ثغرة SQL Injection
    $sql = "INSERT INTO appointments (patient_id, doctor_id, appointment_date, symptoms) 
            VALUES ($patient_id, 2, '$appointment_date', '$symptoms')";
    
    if(mysqli_query($conn, $sql)) {
        $message = "تم حجز الموعد بنجاح!";
    } else {
        $message = "خطأ: " . mysqli_error($conn);
    }
}

// ❌ تخزين وعرض HTML بدون تنقية
if(isset($_POST['comment'])) {
    $comment = $_POST['comment'];
    // حفظ في قاعدة البيانات
    $sql = "INSERT INTO comments (comment, user_id) VALUES ('$comment', $user_id)";
    mysqli_query($conn, $sql);
    
    // عرض التعليقات
    $sql = "SELECT comment FROM comments";
    $result = mysqli_query($conn, $sql);
    while($row = mysqli_fetch_assoc($result)) {
        echo "<div class='comment'>" . $row['comment'] . "</div>";
        // ❌ يعرض HTML كما هو بدون تنقية
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المواعيد - المستشفى العام</title>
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
        <h1>إدارة المواعيد - المستشفى العام</h1>
        
        <?php if(isset($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="appointment-form">
            <h3>حجز موعد جديد</h3>
            <form method="POST" action="">
                <!-- ثغرة CSRF: لا يوجد token -->
                <div class="form-group">
                    <label for="patient_id">رقم المريض:</label>
                    <input type="text" id="patient_id" name="patient_id" value="<?php echo $_SESSION['user_id'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="appointment_date">تاريخ ووقت الموعد:</label>
                    <input type="datetime-local" id="appointment_date" name="appointment_date" required>
                </div>
                
                <div class="form-group">
                    <label for="symptoms">الأعراض:</label>
                    <textarea id="symptoms" name="symptoms" rows="4" required></textarea>
                </div>
                
                <button type="submit" class="btn-primary">حجز الموعد</button>
            </form>
        </div>
        
        <div class="appointments-list">
            <h3>المواعيد القادمة</h3>
            <?php
            // ثغرة: عرض مواعيد جميع المرضى
            $sql = "SELECT a.*, u.full_name FROM appointments a 
                    JOIN users u ON a.patient_id = u.id 
                    ORDER BY a.appointment_date DESC";
            $result = mysqli_query($conn, $sql);
            
            echo "<table border='1'>";
            echo "<tr><th>المريض</th><th>التاريخ</th><th>الأعراض</th><th>الحالة</th></tr>";
            
            while($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td>" . $row['full_name'] . "</td>";
                echo "<td>" . $row['appointment_date'] . "</td>";
                echo "<td>" . $row['symptoms'] . "</td>";
                echo "<td>" . $row['status'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            ?>
        </div>
        
        <!-- ثغرة: HTML Injection -->
        <div class="comments-section">
            <h3>ملاحظات المواعيد</h3>
            <form method="POST" action="">
                <textarea name="comment" placeholder="أضف ملاحظة..."></textarea>
                <button type="submit">إضافة</button>
            </form>
            
            <?php
            if(isset($_POST['comment'])) {
                // ثغرة: تخزين وعرض HTML دون تنقية
                $comment = $_POST['comment'];
                echo "<div class='comment'>" . $comment . "</div>";
                
                // محاكاة حفظ في قاعدة البيانات
                file_put_contents('comments.txt', $comment . "\n", FILE_APPEND);
            }
            
            // عرض التعليقات السابقة
            if(file_exists('comments.txt')) {
                $comments = file('comments.txt');
                foreach($comments as $comment) {
                    echo "<div class='comment'>" . htmlspecialchars($comment) . "</div>";
                }
            }
            ?>
        </div>
    </main>
</body>
</html>
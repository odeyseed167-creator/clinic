<?php
// ثغرة: معلومات الاتصال بقاعدة البيانات في ملف يمكن الوصول إليه
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clinic_db');


//echo "Host: " . DB_HOST . "<br>";
//echo "User: " . DB_USER . "<br>";
//echo "Database: " . DB_NAME . "<br>";

//  عرض أخطاء مفصلة
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//  عرض معلومات الاتصال
echo "<!-- معلومات الاتصال: " . DB_HOST . ", " . DB_USER . ", " . DB_PASS . " -->";

// اتصال غير آمن بقاعدة البيانات
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("فشل الاتصال بقاعدة البيانات: " . mysqli_connect_error());
}

// ثغرة: لا يتم تعيين الترميز
// mysqli_set_charset($conn, "utf8");
?>
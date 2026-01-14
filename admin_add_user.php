<?php
session_start();
require_once 'config/database.php';

// معالجة إضافة مستخدم جديد
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name'] ?? '');
    $role = mysqli_real_escape_string($conn, $_POST['role'] ?? 'patient');
    
    // إضافة المستخدم إلى قاعدة البيانات
    $sql = "INSERT INTO users (username, password, email, full_name, role, created_at) 
            VALUES ('$username', '$password', '$email', '$full_name', '$role', NOW())";
    
    if(mysqli_query($conn, $sql)) {
        $_SESSION['success_msg'] = "تم إضافة المستخدم $username بنجاح";
    } else {
        $_SESSION['error_msg'] = "خطأ في إضافة المستخدم: " . mysqli_error($conn);
    }
    
    header("Location: admin.php");
    exit();
}
?>
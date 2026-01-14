<?php
session_start();
require_once 'config/database.php';

// بيانات النظام
$system_name = "نظام إدارة المستشفى";
$version = "1.2.3";
$last_backup = "2024-01-15";

// معالجة طلبات الإدارة
if(isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id'] ?? 0);
    
    switch($action) {
        case 'delete_user':
            if($id > 0) {
                $sql = "DELETE FROM users WHERE id = $id";
                if(mysqli_query($conn, $sql)) {
                    $_SESSION['success_msg'] = "تم حذف المستخدم بنجاح";
                } else {
                    $_SESSION['error_msg'] = "خطأ في حذف المستخدم";
                }
            }
            header("Location: admin.php");
            exit();
            
        case 'change_role':
            if($id > 0 && isset($_GET['role'])) {
                $new_role = mysqli_real_escape_string($conn, $_GET['role']);
                $sql = "UPDATE users SET role = '$new_role' WHERE id = $id";
                if(mysqli_query($conn, $sql)) {
                    $_SESSION['success_msg'] = "تم تغيير صلاحية المستخدم";
                }
            }
            header("Location: admin.php");
            exit();
            
        case 'reset_pass':
            if($id > 0) {
                $new_pass = md5('123456'); // تشفير بسيط
                $sql = "UPDATE users SET password = '$new_pass' WHERE id = $id";
                if(mysqli_query($conn, $sql)) {
                    $_SESSION['success_msg'] = "تم إعادة تعيين كلمة المرور إلى 123456";
                }
            }
            header("Location: admin.php");
            exit();
            
        case 'delete_appointment':
            if($id > 0) {
                $sql = "DELETE FROM appointments WHERE id = $id";
                mysqli_query($conn, $sql);
                $_SESSION['success_msg'] = "تم حذف الموعد";
            }
            header("Location: admin.php");
            exit();
    }
}

// معالجة تحديث بيانات المستخدم
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
    $department = mysqli_real_escape_string($conn, $_POST['department'] ?? '');
    
    $sql = "UPDATE users SET email = '$email', phone = '$phone', department = '$department' WHERE id = $user_id";
    if(mysqli_query($conn, $sql)) {
        $_SESSION['success_msg'] = "تم تحديث بيانات المستخدم";
    }
    header("Location: admin.php");
    exit();
}

// جلب البيانات للإحصائيات
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
$total_patients = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM patients"))['count'];
$total_appointments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments"))['count'];
$today_appointments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = CURDATE()"))['count'];

// جلب قوائم البيانات
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
$patients = mysqli_query($conn, "SELECT * FROM patients ORDER BY created_at DESC LIMIT 10");
$recent_appointments = mysqli_query($conn, "SELECT a.*, u.username as patient_name FROM appointments a LEFT JOIN users u ON a.patient_id = u.id ORDER BY a.appointment_date DESC LIMIT 10");

// رسائل النظام
$success_msg = $_SESSION['success_msg'] ?? '';
$error_msg = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم الإدارية - المستشفى العام</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1a5f7a;
            --secondary: #2a9d8f;
            --accent: #57cc99;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --light: #f8f9fa;
            --dark: #2c3e50;
            --gray: #7f8c8d;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            background-image: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%232a9d8f' fill-opacity='0.03' fill-rule='evenodd'/%3E%3C/svg%3E");
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* الشريط الجانبي */
        .sidebar {
            width: 270px;
            background: linear-gradient(180deg, var(--primary) 0%, #15455c 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
        }
        
        .logo {
            text-align: center;
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            background-color: rgba(0,0,0,0.1);
        }
        
        .logo h2 {
            font-size: 24px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .logo p {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .logo .hospital-icon {
            color: #ff6b6b;
            font-size: 28px;
        }
        
        .nav-menu {
            padding: 25px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 16px 25px;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s;
            border-right: 4px solid transparent;
            margin: 5px 0;
        }
        
        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-right-color: var(--accent);
        }
        
        .nav-item i {
            margin-left: 12px;
            width: 22px;
            text-align: center;
            font-size: 18px;
        }
        
        .system-info {
            margin-top: 30px;
            padding: 0 25px;
        }
        
        .system-info-box {
            background: rgba(255,255,255,0.1);
            padding: 18px;
            border-radius: 8px;
            border-left: 3px solid var(--accent);
        }
        
        .system-info-box small {
            opacity: 0.9;
            display: block;
            margin-bottom: 5px;
        }
        
        /* المحتوى الرئيسي */
        .main-content {
            flex: 1;
            padding: 25px;
            overflow-y: auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: white;
            padding: 20px 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .header h1 {
            color: var(--primary);
            font-size: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header h1 i {
            color: var(--secondary);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-details {
            text-align: left;
        }
        
        .user-details div {
            font-weight: bold;
            font-size: 16px;
        }
        
        .user-details small {
            color: var(--gray);
            font-size: 13px;
        }
        
        .user-avatar {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            border: 3px solid white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        /* بطاقات الإحصائيات */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            transition: all 0.3s;
            border-top: 5px solid var(--primary);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 20px;
            font-size: 28px;
            color: white;
            flex-shrink: 0;
        }
        
        .stat-icon.users { 
            background: linear-gradient(135deg, #3498db, #2980b9);
        }
        .stat-icon.patients { 
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }
        .stat-icon.appointments { 
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }
        .stat-icon.today { 
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        
        .stat-info h3 {
            font-size: 15px;
            color: var(--gray);
            margin-bottom: 8px;
        }
        
        .stat-info .number {
            font-size: 32px;
            font-weight: bold;
            color: var(--primary);
        }
        
        /* الجداول */
        .content-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 35px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .section-header h2 {
            color: var(--primary);
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            box-shadow: 0 5px 15px rgba(42, 157, 143, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-sm {
            padding: 7px 14px;
            font-size: 13px;
            border-radius: 6px;
        }
        
        .table-responsive {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #f0f0f0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }
        
        table th {
            padding: 18px 15px;
            text-align: right;
            color: var(--primary);
            font-weight: 700;
            border-bottom: 2px solid #e0e0e0;
        }
        
        table td {
            padding: 18px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        table tr:hover {
            background-color: #f9f9f9;
        }
        
        table tr:last-child td {
            border-bottom: none;
        }
        
        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-admin { 
            background: linear-gradient(135deg, #e8f4fd, #d4e6f1);
            color: #2980b9;
            border: 1px solid #aed6f1;
        }
        .badge-doctor { 
            background: linear-gradient(135deg, #e8f6f3, #d1f2eb);
            color: #1e8449;
            border: 1px solid #a3e4d7;
        }
        .badge-patient { 
            background: linear-gradient(135deg, #fef9e7, #fcf3cf);
            color: #b7950b;
            border: 1px solid #f9e79f;
        }
        .badge-nurse { 
            background: linear-gradient(135deg, #f4ecf7, #e8daef);
            color: #7d3c98;
            border: 1px solid #d2b4de;
        }
        
        .status-badge {
            padding: 7px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-scheduled { 
            background: linear-gradient(135deg, #e8f4fd, #d4e6f1);
            color: #2980b9;
            border: 1px solid #aed6f1;
        }
        .status-completed { 
            background: linear-gradient(135deg, #e8f6f3, #d1f2eb);
            color: #27ae60;
            border: 1px solid #a3e4d7;
        }
        .status-cancelled { 
            background: linear-gradient(135deg, #fde8e8, #fadbd8);
            color: #e74c3c;
            border: 1px solid #f5b7b1;
        }
        
        /* رسائل التنبيه */
        .alert {
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid transparent;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-color: #b1dfbb;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border-color: #f1b0b7;
        }
        
        /* النماذج */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(3px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            width: 520px;
            max-width: 90%;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: slideUp 0.4s ease;
        }
        
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            padding: 25px;
            background: linear-gradient(135deg, var(--primary), #15455c);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--primary);
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(42, 157, 143, 0.2);
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        
        /* تذييل الصفحة */
        .footer {
            text-align: center;
            padding: 25px;
            color: var(--gray);
            font-size: 15px;
            border-top: 1px solid #eee;
            margin-top: 40px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .hospital-name {
            color: var(--primary);
            font-weight: bold;
        }
        
        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            color: var(--secondary);
        }
        
        /* تصميم متجاوب */
        @media (max-width: 1024px) {
            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 10px 0;
            }
            
            .nav-menu {
                display: flex;
                overflow-x: auto;
                padding: 15px;
                gap: 5px;
            }
            
            .nav-item {
                white-space: nowrap;
                padding: 12px 20px;
                border-right: none;
                border-bottom: 3px solid transparent;
                flex-direction: column;
                text-align: center;
                min-width: 100px;
            }
            
            .nav-item:hover, .nav-item.active {
                border-right-color: transparent;
                border-bottom-color: var(--accent);
            }
            
            .nav-item i {
                margin-left: 0;
                margin-bottom: 8px;
                font-size: 20px;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .user-details {
                text-align: center;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 15px;
            }
            
            .content-section {
                padding: 20px;
            }
            
            .modal-content {
                width: 95%;
            }
        }
        
        /* تأثيرات إضافية */
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(42, 157, 143, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(42, 157, 143, 0); }
            100% { box-shadow: 0 0 0 0 rgba(42, 157, 143, 0); }
        }
        
        .emergency-contact {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 10px;
            margin: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .emergency-contact i {
            color: #e74c3c;
            font-size: 24px;
        }
        
        .emergency-contact span {
            font-weight: bold;
            color: #d35400;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- الشريط الجانبي -->
        <aside class="sidebar">
            <div class="logo">
                <h2><i class="fas fa-hospital-alt hospital-icon"></i> المستشفى العام</h2>
                <p>نظام الإدارة المتكامل للمستشفى</p>
            </div>
            
            <nav class="nav-menu">
                <a href="admin.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i> لوحة التحكم
                </a>
                <a href="admin.php?section=users" class="nav-item">
                    <i class="fas fa-users-medical"></i> إدارة المستخدمين
                </a>
                <a href="admin.php?section=patients" class="nav-item">
                    <i class="fas fa-procedures"></i> إدارة المرضى
                </a>
                <a href="admin.php?section=appointments" class="nav-item">
                    <i class="fas fa-calendar-check"></i> المواعيد
                </a>
                <a href="admin.php?section=departments" class="nav-item">
                    <i class="fas fa-clinic-medical"></i> الأقسام
                </a>
                <a href="admin.php?section=reports" class="nav-item">
                    <i class="fas fa-chart-line"></i> التقارير
                </a>
                <a href="admin.php?section=settings" class="nav-item">
                    <i class="fas fa-cogs"></i> الإعدادات
                </a>
                
                <div class="system-info">
                    <div class="system-info-box">
                        <small><i class="fas fa-info-circle"></i> الإصدار: <?php echo $version; ?></small>
                        <small><i class="fas fa-database"></i> آخر نسخة احتياطية: <?php echo $last_backup; ?></small>
                        <small><i class="fas fa-shield-alt"></i> الحالة: <span style="color: #2ecc71;">آمن</span></small>
                    </div>
                </div>
                
                <div class="emergency-contact">
                    <i class="fas fa-phone-alt"></i>
                    <span>الاتصال بالطوارئ: 9770</span>
                </div>
            </nav>
        </aside>
        
        <!-- المحتوى الرئيسي -->
        <main class="main-content">
            <!-- رأس الصفحة -->
            <div class="header">
                <h1><i class="fas fa-clinic-medical"></i> لوحة التحكم الإدارية</h1>
                <div class="user-info">
                    <div class="user-details">
                        <div><?php echo $_SESSION['full_name'] ?? 'مدير النظام'; ?></div>
                        <small><i class="fas fa-user-md"></i> <?php echo $_SESSION['role'] ?? 'Administrator'; ?></small>
                    </div>
                    <div class="user-avatar pulse">
                        <?php echo substr($_SESSION['full_name'] ?? 'مد', 0, 1); ?>
                    </div>
                </div>
            </div>
            
            <!-- رسائل التنبيه -->
            <?php if($success_msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
            </div>
            <?php endif; ?>
            
            <?php if($error_msg): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error_msg; ?>
            </div>
            <?php endif; ?>
            
            <!-- إحصائيات سريعة -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div class="stat-info">
                        <h3>الكوادر الطبية</h3>
                        <div class="number"><?php echo $total_users; ?></div>
                        <small>إجمالي المستخدمين</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon patients">
                        <i class="fas fa-procedures"></i>
                    </div>
                    <div class="stat-info">
                        <h3>المرضى المسجلين</h3>
                        <div class="number"><?php echo $total_patients; ?></div>
                        <small>حتى تاريخ اليوم</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon appointments">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3>إجمالي المواعيد</h3>
                        <div class="number"><?php echo $total_appointments; ?></div>
                        <small>جميع المواعيد</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon today">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3>مواعيد اليوم</h3>
                        <div class="number"><?php echo $today_appointments; ?></div>
                        <small>يتطلب المتابعة</small>
                    </div>
                </div>
            </div>
            
            <!-- قسم المستخدمين -->
            <section class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-users-medical"></i> إدارة الكوادر الطبية</h2>
                    <button class="btn btn-primary" onclick="openAddUserModal()">
                        <i class="fas fa-user-plus"></i> إضافة كادر جديد
                    </button>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور</th>
                                <th>تاريخ التسجيل</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td>
                                    <div style="font-weight: bold;"><?php echo htmlspecialchars($user['username']); ?></div>
                                    <small style="color: #7f8c8d;"><?php echo htmlspecialchars($user['full_name'] ?? ''); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['role']; ?>">
                                        <?php 
                                        $role_names = [
                                            'admin' => 'مدير',
                                            'doctor' => 'طبيب',
                                            'nurse' => 'ممرض/ممرضة',
                                            'patient' => 'مريض'
                                        ];
                                        echo $role_names[$user['role']] ?? $user['role'];
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <button class="btn btn-sm btn-primary" onclick="editUser(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-edit"></i> تعديل
                                        </button>
                                        <a href="?action=change_role&id=<?php echo $user['id']; ?>&role=admin" class="btn btn-sm btn-success">
                                            <i class="fas fa-user-shield"></i> صلاحيات
                                        </a>
                                        <a href="?action=reset_pass&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-key"></i> كلمة مرور
                                        </a>
                                        <a href="?action=delete_user&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
                                            <i class="fas fa-trash"></i> حذف
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <!-- قسم المرضى -->
            <section class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-procedures"></i> المرضى الجدد</h2>
                    <a href="patients.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> عرض جميع المرضى
                    </a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الملف</th>
                                <th>فصيلة الدم</th>
                                <th>الحساسيات</th>
                                <th>التاريخ المرضي</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($patient = mysqli_fetch_assoc($patients)): ?>
                            <tr>
                                <td><strong>MED-<?php echo str_pad($patient['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                <td>
                                    <span style="font-weight: bold; color: #e74c3c; background-color: #fde8e8; padding: 3px 8px; border-radius: 4px;">
                                        <?php echo htmlspecialchars($patient['blood_type'] ?? 'غير معروف'); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars(substr($patient['allergies'] ?? 'لا يوجد', 0, 50)); ?>...</td>
                                <td><?php echo htmlspecialchars(substr($patient['medical_history'] ?? 'لا يوجد', 0, 80)); ?>...</td>
                                <td><?php echo date('Y-m-d', strtotime($patient['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <!-- قسم المواعيد الحديثة -->
            <section class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-calendar-check"></i> أحدث المواعيد</h2>
                    <a href="appointments.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i> إضافة موعد جديد
                    </a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الموعد</th>
                                <th>المريض</th>
                                <th>تاريخ الموعد</th>
                                <th>الأعراض</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($appointment = mysqli_fetch_assoc($recent_appointments)): ?>
                            <tr>
                                <td>APT-<?php echo str_pad($appointment['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($appointment['patient_name'] ?? 'مريض'); ?></td>
                                <td>
                                    <div style="font-weight: bold;"><?php echo date('Y-m-d', strtotime($appointment['appointment_date'])); ?></div>
                                    <small style="color: #7f8c8d;"><?php echo date('H:i', strtotime($appointment['appointment_date'])); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars(substr($appointment['symptoms'], 0, 60)); ?>...</td>
                                <td>
                                    <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                        <?php 
                                        $status_names = [
                                            'scheduled' => 'مجدول',
                                            'completed' => 'مكتمل',
                                            'cancelled' => 'ملغي'
                                        ];
                                        echo $status_names[$appointment['status']] ?? $appointment['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="appointments.php?view=<?php echo $appointment['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> عرض
                                        </a>
                                        <a href="?action=delete_appointment&id=<?php echo $appointment['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('هل أنت متأكد من حذف هذا الموعد؟')">
                                            <i class="fas fa-trash"></i> حذف
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <!-- تذييل الصفحة -->
            <div class="footer">
                <p>© 2024 <span class="hospital-name">المستشفى العام</span>. جميع الحقوق محفوظة.</p>
                <div class="security-badge">
                    <i class="fas fa-shield-alt"></i>
                    <span>النظام محمي بموجب سياسة الخصوصية والأمان الطبي</span>
                </div>
            </div>
        </main>
    </div>
    
    <!-- نموذج إضافة مستخدم -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> إضافة مستخدم جديد</h3>
                <button onclick="closeModal('addUserModal')" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="addUserForm" method="POST" action="admin_add_user.php">
                    <div class="form-group">
                        <label for="new_username">اسم المستخدم:</label>
                        <input type="text" id="new_username" name="username" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_email">البريد الإلكتروني:</label>
                        <input type="email" id="new_email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">كلمة المرور:</label>
                        <input type="password" id="new_password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_full_name">الاسم الكامل:</label>
                        <input type="text" id="new_full_name" name="full_name" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_role">الدور:</label>
                        <select id="new_role" name="role" class="form-control">
                            <option value="patient">مريض</option>
                            <option value="doctor">طبيب</option>
                            <option value="nurse">ممرض</option>
                            <option value="admin">مدير</option>
                        </select>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="button" class="btn" onclick="closeModal('addUserModal')">إلغاء</button>
                        <button type="submit" class="btn btn-primary">إضافة المستخدم</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- نموذج تعديل مستخدم -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> تعديل بيانات المستخدم</h3>
                <button onclick="closeModal('editUserModal')" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    
                    <div class="form-group">
                        <label for="edit_email">البريد الإلكتروني:</label>
                        <input type="email" id="edit_email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_phone">رقم الهاتف:</label>
                        <input type="text" id="edit_phone" name="phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_department">القسم:</label>
                        <input type="text" id="edit_department" name="department" class="form-control">
                    </div>
                    
                    <div class="action-buttons">
                        <button type="button" class="btn" onclick="closeModal('editUserModal')">إلغاء</button>
                        <button type="submit" name="update_user" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    // دوال إدارة النماذج المنبثقة
    function openAddUserModal() {
        document.getElementById('addUserModal').style.display = 'flex';
    }
    
    function editUser(userId) {
        // هنا يمكن جلب بيانات المستخدم عبر AJAX
        // للتبسيط، نملأ حقول افتراضية
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('edit_email').value = 'user' + userId + '@hospital.com';
        document.getElementById('edit_phone').value = '05' + (1000000 + userId * 12345);
        document.getElementById('edit_department').value = 'القسم العام';
        
        document.getElementById('editUserModal').style.display = 'flex';
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // إغلاق النماذج عند النقر خارجها
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
    
    // رسالة ترحيب عند تحميل الصفحة
    window.onload = function() {
        console.log('مرحباً بك في لوحة إدارة المستشفى العام');
    };
    
    // تحديث الوقت الحي
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('ar-SA');
        const dateString = now.toLocaleDateString('ar-SA', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        
        const timeElement = document.getElementById('current-time');
        if(timeElement) {
            timeElement.innerHTML = `${dateString} - ${timeString}`;
        }
    }
    
    setInterval(updateTime, 1000);
    updateTime();
    
    // تأكيد قبل الحذف
    document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
        link.onclick = function() {
            return confirm(this.getAttribute('data-confirm') || 'هل أنت متأكد؟');
        };
    });
    </script>
</body>
</html>
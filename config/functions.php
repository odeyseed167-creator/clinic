<?php
// ثغرة: وظائف غير آمنة
function sanitize_input($input) {
    // ثغرة: هذه الوظيفة لا تقوم بتنظيف المدخلات بشكل كافٍ
    return trim($input);
}

function is_logged_in() {
    // ثغرة: التحقق من تسجيل الدخول غير آمن
    return isset($_SESSION['user_id']);
}

function has_role($role) {
    // ثغرة: التحقق من الصلاحيات ضعيف
    if(isset($_SESSION['role']) && $_SESSION['role'] == $role) {
        return true;
    }
    return false;
}

// ثغرة: وظيفة غير محمية من CSRF
function generate_token() {
    return md5(rand());
}
?>
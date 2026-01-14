<?php
session_start();

// ثغرة: لا يتم تدمير الجلسة بشكل صحيح
// session_destroy();

// ثغرة: إعادة التوجيه مفتوحة
if(isset($_GET['redirect'])) {
    header('Location: ' . $_GET['redirect']);
} else {
    header('Location: index.php');
}
exit();
?>
<?php
// بدء الجلسة
session_start();

// تضمين ملف الإعدادات
require_once 'includes/config.php';

// حذف متغيرات الجلسة
$_SESSION = array();

// إذا كانت هناك كوكيز للجلسة، قم بحذفها
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// إنهاء الجلسة
session_destroy();

// إعادة التوجيه إلى صفحة تسجيل الدخول
header("Location: " . BASE_URL . "login.php");
exit;

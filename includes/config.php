<?php
// معلومات الاتصال بقاعدة البيانات
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'alkashef_db');

// محاولة الاتصال بقاعدة البيانات
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD);

// التحقق من الاتصال
if (!$conn) {
    die("فشل الاتصال: " . mysqli_connect_error());
}

// إنشاء قاعدة البيانات إذا لم تكن موجودة
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if (mysqli_query($conn, $sql)) {
    // اختيار قاعدة البيانات
    mysqli_select_db($conn, DB_NAME);
} else {
    die("خطأ في إنشاء قاعدة البيانات: " . mysqli_error($conn));
}

// تعيين ترميز الاتصال إلى UTF-8
mysqli_set_charset($conn, "utf8");

// تعريف ثوابت للمسارات
define('BASE_URL', 'http://localhost/alkashef_net/');
define('ADMIN_URL', BASE_URL . 'admin/');
define('UPLOADS_PATH', $_SERVER['DOCUMENT_ROOT'] . '/alkashef_net/uploads/');
define('UPLOADS_URL', BASE_URL . 'uploads/');

// تعريف أنواع المستخدمين
define('USER_ADMIN', 1);
define('USER_MODERATOR', 2);
define('USER_NORMAL', 3);

// تعريف أنواع المحتوى
define('CONTENT_MOVIES', 1);
define('CONTENT_MUSIC', 2);
define('CONTENT_SOFTWARE', 3);
define('CONTENT_MOBILE_APPS', 4);
define('CONTENT_ISLAMIC', 5);
define('CONTENT_GAMES', 6);
define('CONTENT_ARTICLES', 7);
?>
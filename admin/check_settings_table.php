<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'includes/config.php';

// التحقق من وجود جدول الإعدادات
$sql = "SHOW TABLES LIKE 'settings'";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>جدول الإعدادات موجود</h2>";

    // عرض محتويات جدول الإعدادات
    $sql = "SELECT * FROM settings";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "<table border='1'>";
        echo "<tr><th>المعرف</th><th>المفتاح</th><th>القيمة</th><th>الوصف</th><th>تاريخ الإنشاء</th><th>تاريخ التحديث</th></tr>";

        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['setting_key'] . "</td>";
            echo "<td>" . $row['setting_value'] . "</td>";
            echo "<td>" . (isset($row['setting_description']) ? $row['setting_description'] : '') . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td>" . $row['updated_at'] . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<p>لا توجد إعدادات في الجدول</p>";
    }
} else {
    echo "<h2>جدول الإعدادات غير موجود</h2>";

    // إنشاء جدول الإعدادات
    $sql_create_table = "CREATE TABLE IF NOT EXISTS settings (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) NOT NULL UNIQUE,
        setting_value TEXT,
        setting_description VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (mysqli_query($conn, $sql_create_table)) {
        echo "<p>تم إنشاء جدول الإعدادات بنجاح</p>";

        // إدخال البيانات الافتراضية
        $default_settings = [
            ['site_name', 'الكاشف نت', 'اسم الموقع'],
            ['site_description', 'موقع متخصص في تقديم محتوى متنوع من أفلام، أغاني، برامج، تطبيقات، إسلاميات، ألعاب ومقالات', 'وصف الموقع'],
            ['site_email', 'info@alkashef.net', 'البريد الإلكتروني للموقع'],
            ['site_phone', '+123456789', 'رقم هاتف الموقع'],
            ['site_address', '123 شارع الرئيسي، المدينة، البلد', 'عنوان الموقع'],
            ['facebook_url', 'https://facebook.com/', 'رابط صفحة الفيسبوك'],
            ['twitter_url', 'https://twitter.com/', 'رابط حساب تويتر'],
            ['instagram_url', 'https://instagram.com/', 'رابط حساب انستغرام'],
            ['youtube_url', 'https://youtube.com/', 'رابط قناة يوتيوب'],
            ['items_per_page', '12', 'عدد العناصر في الصفحة الواحدة'],
            ['allow_comments', '1', 'السماح بالتعليقات (0: لا، 1: نعم)'],
            ['auto_approve_comments', '0', 'الموافقة التلقائية على التعليقات (0: لا، 1: نعم)'],
            ['maintenance_mode', '0', 'وضع الصيانة (0: معطل، 1: مفعل)'],
            ['maintenance_message', 'الموقع قيد الصيانة حاليًا، يرجى المحاولة لاحقًا.', 'رسالة وضع الصيانة']
        ];

        $sql_insert = "INSERT INTO settings (setting_key, setting_value, setting_description) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql_insert);

        foreach ($default_settings as $setting) {
            mysqli_stmt_bind_param($stmt, "sss", $setting[0], $setting[1], $setting[2]);
            mysqli_stmt_execute($stmt);
        }

        echo "<p>تم إدخال الإعدادات الافتراضية بنجاح</p>";
    } else {
        echo "<p>فشل في إنشاء جدول الإعدادات: " . mysqli_error($conn) . "</p>";
    }
}

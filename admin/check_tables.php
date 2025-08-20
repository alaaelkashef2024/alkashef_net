<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'includes/config.php';

// استعلام لعرض جميع الجداول في قاعدة البيانات
$sql = "SHOW TABLES";
$result = mysqli_query($conn, $sql);

echo "<h2>جداول قاعدة البيانات</h2>";
echo "<table border='1'>";
echo "<tr><th>اسم الجدول</th></tr>";

if ($result) {
    while ($row = mysqli_fetch_row($result)) {
        echo "<tr>";
        echo "<td>" . $row[0] . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td>خطأ: " . mysqli_error($conn) . "</td></tr>";
}

echo "</table>";

// التحقق من وجود جداول محددة
$tables_to_check = ['messages', 'notifications', 'permissions', 'admin_menu'];
echo "<h2>التحقق من وجود الجداول المطلوبة</h2>";
echo "<table border='1'>";
echo "<tr><th>اسم الجدول</th><th>الحالة</th></tr>";

foreach ($tables_to_check as $table) {
    $sql = "SHOW TABLES LIKE '$table'";
    $result = mysqli_query($conn, $sql);
    $exists = mysqli_num_rows($result) > 0;

    echo "<tr>";
    echo "<td>" . $table . "</td>";
    echo "<td>" . ($exists ? 'موجود' : 'غير موجود') . "</td>";
    echo "</tr>";
}

echo "</table>";

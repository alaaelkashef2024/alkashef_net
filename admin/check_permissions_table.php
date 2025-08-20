<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'includes/config.php';

// التحقق من وجود جدول الصلاحيات
$sql = "SHOW TABLES LIKE 'user_permissions'";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>جدول صلاحيات المستخدمين موجود</h2>";

    // عرض هيكل الجدول
    $sql = "DESCRIBE user_permissions";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>هيكل الجدول:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>الحقل</th><th>النوع</th><th>Null</th><th>المفتاح</th><th>الافتراضي</th><th>إضافي</th></tr>";

        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "<td>" . $row['Extra'] . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    }

    // عرض محتويات الجدول
    $sql = "SELECT * FROM user_permissions";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>محتويات الجدول:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>المعرف</th><th>معرف المستخدم</th><th>اسم الصلاحية</th><th>تاريخ الإنشاء</th><th>تاريخ التحديث</th></tr>";

        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['permission_name'] . "</td>";
            echo "<td>" . (isset($row['created_at']) ? $row['created_at'] : '') . "</td>";
            echo "<td>" . (isset($row['updated_at']) ? $row['updated_at'] : '') . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<p>لا توجد صلاحيات في الجدول</p>";
    }
} else {
    echo "<h2>جدول صلاحيات المستخدمين غير موجود</h2>";
}

// التحقق من وجود جدول الصلاحيات
$sql = "SHOW TABLES LIKE 'permissions'";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>جدول الصلاحيات موجود</h2>";

    // عرض هيكل الجدول
    $sql = "DESCRIBE permissions";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>هيكل الجدول:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>الحقل</th><th>النوع</th><th>Null</th><th>المفتاح</th><th>الافتراضي</th><th>إضافي</th></tr>";

        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "<td>" . $row['Extra'] . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    }

    // عرض محتويات الجدول
    $sql = "SELECT * FROM permissions";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>محتويات الجدول:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>المعرف</th><th>الاسم</th><th>الوصف</th><th>الفئة</th><th>تاريخ الإنشاء</th><th>تاريخ التحديث</th></tr>";

        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . (isset($row['name']) ? $row['name'] : '') . "</td>";
            echo "<td>" . (isset($row['description']) ? $row['description'] : '') . "</td>";
            echo "<td>" . (isset($row['category']) ? $row['category'] : '') . "</td>";
            echo "<td>" . (isset($row['created_at']) ? $row['created_at'] : '') . "</td>";
            echo "<td>" . (isset($row['updated_at']) ? $row['updated_at'] : '') . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<p>لا توجد صلاحيات في الجدول</p>";
    }
} else {
    echo "<h2>جدول الصلاحيات غير موجود</h2>";
}

<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'includes/config.php';

// التحقق من وجود جدول الصلاحيات
$sql_check_table = "SHOW TABLES LIKE 'user_permissions'";
$result_check = mysqli_query($conn, $sql_check_table);

if (!$result_check || mysqli_num_rows($result_check) === 0) {
    // إنشاء جدول الصلاحيات
    $sql_create_table = "CREATE TABLE IF NOT EXISTS `user_permissions` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `permission_name` varchar(50) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        KEY `permission_name` (`permission_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    if (mysqli_query($conn, $sql_create_table)) {
        echo "<p>تم إنشاء جدول الصلاحيات بنجاح.</p>";
    } else {
        echo "<p>فشل في إنشاء جدول الصلاحيات: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p>جدول الصلاحيات موجود بالفعل.</p>";
}

// التحقق من وجود عمود status في جدول users
$sql_check_column = "SHOW COLUMNS FROM users LIKE 'status'";
$result_check_column = mysqli_query($conn, $sql_check_column);

if (!$result_check_column || mysqli_num_rows($result_check_column) === 0) {
    // إضافة عمود status إلى جدول users
    $sql_add_column = "ALTER TABLE `users` ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1 AFTER `user_type`";

    if (mysqli_query($conn, $sql_add_column)) {
        echo "<p>تم إضافة عمود status إلى جدول المستخدمين بنجاح.</p>";
    } else {
        echo "<p>فشل في إضافة عمود status إلى جدول المستخدمين: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p>عمود status موجود بالفعل في جدول المستخدمين.</p>";
}

// إضافة صلاحيات افتراضية للمدير الرئيسي (المستخدم رقم 1)
$admin_id = 1;

// التحقق من وجود المدير الرئيسي
$sql_check_admin = "SELECT id FROM users WHERE id = ? AND user_type = ?";
$stmt = mysqli_prepare($conn, $sql_check_admin);
$admin_type = USER_ADMIN;
mysqli_stmt_bind_param($stmt, "ii", $admin_id, $admin_type);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    // حذف الصلاحيات الحالية للمدير الرئيسي
    $sql_delete_permissions = "DELETE FROM user_permissions WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql_delete_permissions);
    mysqli_stmt_bind_param($stmt, "i", $admin_id);
    mysqli_stmt_execute($stmt);

    // إضافة جميع الصلاحيات للمدير الرئيسي
    $permissions = [
        // صلاحيات المستخدمين
        'user_view',
        'user_add',
        'user_edit',
        'user_delete',
        'user_disable',
        // صلاحيات المحتوى
        'content_view',
        'content_add',
        'content_edit',
        'content_delete',
        'content_publish',
        // صلاحيات التعليقات
        'comment_view',
        'comment_approve',
        'comment_edit',
        'comment_delete',
        // صلاحيات الأقسام
        'category_view',
        'category_add',
        'category_edit',
        'category_delete',
        // صلاحيات الإعدادات
        'settings_view',
        'settings_edit',
        // صلاحيات الصيانة
        'maintenance_view',
        'maintenance_edit',
        // صلاحيات الملفات
        'file_view',
        'file_upload',
        'file_delete'
    ];

    $sql_insert_permission = "INSERT INTO user_permissions (user_id, permission_name) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $sql_insert_permission);

    foreach ($permissions as $permission) {
        mysqli_stmt_bind_param($stmt, "is", $admin_id, $permission);
        mysqli_stmt_execute($stmt);
    }

    echo "<p>تم إضافة الصلاحيات الافتراضية للمدير الرئيسي بنجاح.</p>";
} else {
    echo "<p>المدير الرئيسي غير موجود.</p>";
}

echo "<p><a href='index.php'>العودة إلى لوحة التحكم</a></p>";

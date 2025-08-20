<?php
// تعيين عنوان الصفحة
$page_title = 'حذف نظام الرسائل والإشعارات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

$success = true;
$messages = [];

// حذف الجداول
$tables_to_drop = ['messages', 'notifications', 'global_notifications'];

foreach ($tables_to_drop as $table) {
    $sql = "DROP TABLE IF EXISTS `$table`";
    if (mysqli_query($conn, $sql)) {
        $messages[] = "تم حذف جدول $table بنجاح";
    } else {
        $success = false;
        $messages[] = "فشل في حذف جدول $table: " . mysqli_error($conn);
    }
}

// حذف عناصر القائمة المرتبطة بالرسائل والإشعارات
$menu_items_to_remove = ['messages.php', 'manage_messages.php', 'notifications.php'];

foreach ($menu_items_to_remove as $item) {
    $sql = "DELETE FROM admin_menu WHERE url = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $item);

    if (mysqli_stmt_execute($stmt)) {
        $messages[] = "تم حذف عنصر القائمة $item بنجاح";
    } else {
        $success = false;
        $messages[] = "فشل في حذف عنصر القائمة $item: " . mysqli_error($conn);
    }
}

// حذف الصلاحيات المرتبطة بالرسائل والإشعارات
$permissions_to_remove = ['manage_messages', 'send_notifications', 'send_messages'];

foreach ($permissions_to_remove as $permission) {
    $sql = "DELETE FROM permissions WHERE permission_key = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $permission);

    if (mysqli_stmt_execute($stmt)) {
        $messages[] = "تم حذف صلاحية $permission بنجاح";
    } else {
        $success = false;
        $messages[] = "فشل في حذف صلاحية $permission: " . mysqli_error($conn);
    }

    // حذف صلاحيات المستخدمين المرتبطة
    $sql = "DELETE FROM user_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE permission_key = ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $permission);
    mysqli_stmt_execute($stmt);
}

// عرض النتائج
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">نتائج حذف نظام الرسائل والإشعارات</h3>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            تم حذف نظام الرسائل والإشعارات بنجاح!
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            تم تنفيذ العملية مع بعض التحذيرات.
                        </div>
                    <?php endif; ?>

                    <h4>تفاصيل العملية:</h4>
                    <ul class="list-group">
                        <?php foreach ($messages as $message): ?>
                            <li class="list-group-item"><?php echo $message; ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="mt-4">
                        <a href="<?php echo ADMIN_URL; ?>" class="btn btn-primary">العودة إلى لوحة التحكم</a>
                        <a href="<?php echo ADMIN_URL; ?>check_tables.php" class="btn btn-info">التحقق من الجداول</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
include 'includes/footer.php';
?>
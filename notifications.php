<?php
// تضمين ملف التكوين أولاً
require_once 'includes/config.php';

// تعيين عنوان الصفحة
$page_title = 'الإشعارات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    $_SESSION['alert_message'] = 'يجب تسجيل الدخول للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL . 'login.php');
}
?>

<div class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">نظام الإشعارات</h5>
                </div>
                <div class="card-body text-center py-5">
                    <i class="fas fa-bell-slash fa-5x text-muted mb-3"></i>
                    <h3>نظام الإشعارات غير متاح</h3>
                    <p class="lead">تم إيقاف نظام الإشعارات في الموقع.</p>
                    <p>يمكنك متابعة أخبار الموقع من خلال الصفحة الرئيسية.</p>
                    <a href="<?php echo BASE_URL; ?>" class="btn btn-primary mt-3">العودة إلى الصفحة الرئيسية</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
include 'includes/footer.php';
exit; // توقف تنفيذ باقي الكود

// معالجة تحديد الإشعارات كمقروءة
if ($action === 'mark_read' && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];

    // التحقق من أن الإشعار للمستخدم الحالي
    $sql = "SELECT * FROM notifications WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $notification_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'الإشعار غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(BASE_URL . 'notifications.php');
    }

    // تحديث حالة الإشعار
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $notification_id);

    if (mysqli_stmt_execute($stmt)) {
        // إذا كان هناك رابط، قم بالتوجيه إليه
        $notification = mysqli_fetch_assoc($result);
        if (!empty($notification['link'])) {
            redirect($notification['link']);
        } else {
            $_SESSION['alert_message'] = 'تم تحديد الإشعار كمقروء';
            $_SESSION['alert_type'] = 'success';
            redirect(BASE_URL . 'notifications.php');
        }
    } else {
        $_SESSION['alert_message'] = 'فشل في تحديث حالة الإشعار';
        $_SESSION['alert_type'] = 'danger';
        redirect(BASE_URL . 'notifications.php');
    }
}

// معالجة تحديد جميع الإشعارات كمقروءة
if ($action === 'mark_all_read') {
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم تحديد جميع الإشعارات كمقروءة';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في تحديث حالة الإشعارات';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(BASE_URL . 'notifications.php');
}

// معالجة حذف الإشعار
if ($action === 'delete' && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];

    // التحقق من أن الإشعار للمستخدم الحالي
    $sql = "SELECT * FROM notifications WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $notification_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'الإشعار غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(BASE_URL . 'notifications.php');
    }

    // حذف الإشعار
    $sql = "DELETE FROM notifications WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $notification_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم حذف الإشعار بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف الإشعار';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(BASE_URL . 'notifications.php');
}

// معالجة حذف جميع الإشعارات
if ($action === 'delete_all') {
    $sql = "DELETE FROM notifications WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم حذف جميع الإشعارات بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف الإشعارات';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(BASE_URL . 'notifications.php');
}

// عرض قائمة الإشعارات
if ($action === 'list') {
    // الحصول على قائمة الإشعارات الشخصية
    $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // الحصول على الإشعارات العامة النشطة
    $sql = "SELECT * FROM global_notifications 
            WHERE status = 1 
            AND (expires_at IS NULL OR expires_at > NOW()) 
            ORDER BY created_at DESC";
    $global_result = mysqli_query($conn, $sql);

    // عدد الإشعارات غير المقروءة
    $sql = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $unread_result = mysqli_stmt_get_result($stmt);
    $unread_count = mysqli_fetch_assoc($unread_result)['unread_count'];
?>

    <div class="container py-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">الإشعارات</h5>
                        <div>
                            <?php if ($unread_count > 0): ?>
                                <a href="<?php echo BASE_URL; ?>notifications.php?action=mark_all_read" class="btn btn-light btn-sm me-2">
                                    <i class="fas fa-check-double"></i> تحديد الكل كمقروء
                                </a>
                            <?php endif; ?>
                            <a href="<?php echo BASE_URL; ?>notifications.php?action=delete_all" class="btn btn-danger btn-sm" onclick="return confirm('هل أنت متأكد من رغبتك في حذف جميع الإشعارات؟')">
                                <i class="fas fa-trash"></i> حذف الكل
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (mysqli_num_rows($result) > 0 || mysqli_num_rows($global_result) > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php if (mysqli_num_rows($global_result) > 0): ?>
                                    <div class="p-3 bg-light">
                                        <h6 class="mb-0">الإشعارات العامة</h6>
                                    </div>
                                    <?php while ($notification = mysqli_fetch_assoc($global_result)): ?>
                                        <div class="list-group-item notification-item">
                                            <div class="d-flex">
                                                <div class="notification-icon <?php echo $notification['type']; ?>">
                                                    <?php
                                                    switch ($notification['type']) {
                                                        case 'info':
                                                            echo '<i class="fas fa-info"></i>';
                                                            break;
                                                        case 'success':
                                                            echo '<i class="fas fa-check"></i>';
                                                            break;
                                                        case 'warning':
                                                            echo '<i class="fas fa-exclamation"></i>';
                                                            break;
                                                        case 'danger':
                                                            echo '<i class="fas fa-times"></i>';
                                                            break;
                                                        default:
                                                            echo '<i class="fas fa-bell"></i>';
                                                    }
                                                    ?>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between">
                                                        <h6 class="mb-1"><?php echo $notification['title']; ?></h6>
                                                        <small class="notification-time"><?php echo formatDate($notification['created_at']); ?></small>
                                                    </div>
                                                    <p class="mb-1"><?php echo $notification['content']; ?></p>
                                                    <?php if (!empty($notification['link'])): ?>
                                                        <a href="<?php echo $notification['link']; ?>" class="btn btn-sm btn-outline-primary mt-2">
                                                            <i class="fas fa-external-link-alt"></i> عرض التفاصيل
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php endif; ?>

                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <div class="p-3 bg-light">
                                        <h6 class="mb-0">الإشعارات الشخصية</h6>
                                    </div>
                                    <?php while ($notification = mysqli_fetch_assoc($result)): ?>
                                        <div class="list-group-item notification-item <?php echo $notification['is_read'] == 0 ? 'unread' : ''; ?>">
                                            <div class="d-flex">
                                                <div class="notification-icon <?php echo $notification['type']; ?>">
                                                    <?php
                                                    switch ($notification['type']) {
                                                        case 'message':
                                                            echo '<i class="fas fa-envelope"></i>';
                                                            break;
                                                        case 'info':
                                                            echo '<i class="fas fa-info"></i>';
                                                            break;
                                                        case 'success':
                                                            echo '<i class="fas fa-check"></i>';
                                                            break;
                                                        case 'warning':
                                                            echo '<i class="fas fa-exclamation"></i>';
                                                            break;
                                                        case 'danger':
                                                            echo '<i class="fas fa-times"></i>';
                                                            break;
                                                        default:
                                                            echo '<i class="fas fa-bell"></i>';
                                                    }
                                                    ?>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between">
                                                        <h6 class="mb-1"><?php echo $notification['title']; ?></h6>
                                                        <small class="notification-time"><?php echo formatDate($notification['created_at']); ?></small>
                                                    </div>
                                                    <p class="mb-1"><?php echo $notification['content']; ?></p>
                                                    <div class="d-flex mt-2">
                                                        <?php if (!empty($notification['link'])): ?>
                                                            <a href="<?php echo BASE_URL; ?>notifications.php?action=mark_read&id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-outline-primary me-2">
                                                                <i class="fas fa-external-link-alt"></i> عرض التفاصيل
                                                            </a>
                                                        <?php elseif ($notification['is_read'] == 0): ?>
                                                            <a href="<?php echo BASE_URL; ?>notifications.php?action=mark_read&id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-outline-primary me-2">
                                                                <i class="fas fa-check"></i> تحديد كمقروء
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="<?php echo BASE_URL; ?>notifications.php?action=delete&id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا الإشعار؟')">
                                                            <i class="fas fa-trash"></i> حذف
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center p-4">
                                <p class="mb-0">لا توجد إشعارات.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
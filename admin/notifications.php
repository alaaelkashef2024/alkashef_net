<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة الإشعارات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('send_notifications')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد الإجراء المطلوب
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// معالجة حذف الإشعار
if ($action === 'delete' && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];

    // حذف الإشعار
    $sql = "DELETE FROM global_notifications WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $notification_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم حذف الإشعار بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف الإشعار';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'notifications.php');
}

// معالجة تغيير حالة الإشعار
if ($action === 'toggle_status' && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];

    // الحصول على الحالة الحالية
    $sql = "SELECT status FROM global_notifications WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $notification_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $notification = mysqli_fetch_assoc($result);

    // تغيير الحالة
    $new_status = $notification['status'] == 1 ? 0 : 1;
    $sql = "UPDATE global_notifications SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $new_status, $notification_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم تغيير حالة الإشعار بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في تغيير حالة الإشعار';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'notifications.php');
}

// معالجة إرسال إشعار جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'send') {
    $title = cleanInput($_POST['title']);
    $content = cleanInput($_POST['content']);
    $type = cleanInput($_POST['type']);
    $link = cleanInput($_POST['link']);
    $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    $send_to = $_POST['send_to'];
    $user_ids = isset($_POST['user_ids']) ? $_POST['user_ids'] : [];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($title)) {
        $errors[] = 'عنوان الإشعار مطلوب';
    }

    if (empty($content)) {
        $errors[] = 'محتوى الإشعار مطلوب';
    }

    if (empty($type)) {
        $errors[] = 'نوع الإشعار مطلوب';
    }

    // إذا لم تكن هناك أخطاء، قم بإرسال الإشعار
    if (empty($errors)) {
        if ($send_to === 'all' || $send_to === 'global') {
            // إشعار عام
            $sql = "INSERT INTO global_notifications (title, content, type, link, expires_at) VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssss", $title, $content, $type, $link, $expires_at);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['alert_message'] = 'تم إضافة الإشعار العام بنجاح';
                $_SESSION['alert_type'] = 'success';
            } else {
                $errors[] = 'فشل في إضافة الإشعار العام: ' . mysqli_error($conn);
            }
        }

        if ($send_to === 'all' || $send_to === 'users') {
            // إشعار لجميع المستخدمين
            if ($send_to === 'all') {
                $sql = "SELECT id FROM users WHERE status = 1";
                $result = mysqli_query($conn, $sql);
                $user_ids = [];
                while ($user = mysqli_fetch_assoc($result)) {
                    $user_ids[] = $user['id'];
                }
            }

            // إرسال إشعارات للمستخدمين المحددين
            foreach ($user_ids as $user_id) {
                $sql = "INSERT INTO notifications (user_id, title, content, type, link) VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "issss", $user_id, $title, $content, $type, $link);
                mysqli_stmt_execute($stmt);
            }

            $_SESSION['alert_message'] = 'تم إرسال الإشعارات للمستخدمين بنجاح';
            $_SESSION['alert_type'] = 'success';
        }

        redirect(ADMIN_URL . 'notifications.php');
    }
}

// عرض قائمة الإشعارات
if ($action === 'list') {
    // الحصول على قائمة الإشعارات العامة
    $sql = "SELECT * FROM global_notifications ORDER BY created_at DESC";
    $result = mysqli_query($conn, $sql);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إدارة الإشعارات</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>notifications.php?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> إضافة إشعار جديد
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>العنوان</th>
                    <th>النوع</th>
                    <th>تاريخ الإنشاء</th>
                    <th>تاريخ الانتهاء</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($notification = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $notification['id']; ?></td>
                        <td><?php echo $notification['title']; ?></td>
                        <td>
                            <?php
                            switch ($notification['type']) {
                                case 'info':
                                    echo '<span class="badge bg-info">معلومات</span>';
                                    break;
                                case 'success':
                                    echo '<span class="badge bg-success">نجاح</span>';
                                    break;
                                case 'warning':
                                    echo '<span class="badge bg-warning">تحذير</span>';
                                    break;
                                case 'danger':
                                    echo '<span class="badge bg-danger">خطر</span>';
                                    break;
                                default:
                                    echo '<span class="badge bg-secondary">' . $notification['type'] . '</span>';
                            }
                            ?>
                        </td>
                        <td><?php echo formatDate($notification['created_at']); ?></td>
                        <td><?php echo $notification['expires_at'] ? formatDate($notification['expires_at']) : 'غير محدد'; ?></td>
                        <td>
                            <?php if ($notification['status'] == 1): ?>
                                <span class="badge bg-success">نشط</span>
                            <?php else: ?>
                                <span class="badge bg-danger">غير نشط</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo ADMIN_URL; ?>notifications.php?action=view&id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-info" title="عرض">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?php echo ADMIN_URL; ?>notifications.php?action=edit&id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?php echo ADMIN_URL; ?>notifications.php?action=toggle_status&id=<?php echo $notification['id']; ?>" class="btn btn-sm <?php echo $notification['status'] == 1 ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $notification['status'] == 1 ? 'تعطيل' : 'تنشيط'; ?>">
                                <i class="fas <?php echo $notification['status'] == 1 ? 'fa-ban' : 'fa-check'; ?>"></i>
                            </a>
                            <a href="<?php echo ADMIN_URL; ?>notifications.php?action=delete&id=<?php echo $notification['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا الإشعار؟')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr>
                        <td colspan="7" class="text-center">لا توجد إشعارات.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php
} elseif ($action === 'view' && isset($_GET['id'])) {
    // عرض إشعار
    $notification_id = (int)$_GET['id'];

    // الحصول على بيانات الإشعار
    $sql = "SELECT * FROM global_notifications WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $notification_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'الإشعار غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'notifications.php');
    }

    $notification = mysqli_fetch_assoc($result);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">عرض الإشعار</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>notifications.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة إلى الإشعارات
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo $notification['title']; ?></h5>
            <span class="badge bg-<?php echo $notification['status'] == 1 ? 'success' : 'danger'; ?>">
                <?php echo $notification['status'] == 1 ? 'نشط' : 'غير نشط'; ?>
            </span>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <strong>النوع:</strong>
                <?php
                switch ($notification['type']) {
                    case 'info':
                        echo '<span class="badge bg-info">معلومات</span>';
                        break;
                    case 'success':
                        echo '<span class="badge bg-success">نجاح</span>';
                        break;
                    case 'warning':
                        echo '<span class="badge bg-warning">تحذير</span>';
                        break;
                    case 'danger':
                        echo '<span class="badge bg-danger">خطر</span>';
                        break;
                    default:
                        echo '<span class="badge bg-secondary">' . $notification['type'] . '</span>';
                }
                ?>
            </div>
            <div class="mb-3">
                <strong>تاريخ الإنشاء:</strong> <?php echo formatDate($notification['created_at']); ?>
            </div>
            <div class="mb-3">
                <strong>تاريخ الانتهاء:</strong> <?php echo $notification['expires_at'] ? formatDate($notification['expires_at']) : 'غير محدد'; ?>
            </div>
            <?php if (!empty($notification['link'])): ?>
                <div class="mb-3">
                    <strong>الرابط:</strong> <a href="<?php echo $notification['link']; ?>" target="_blank"><?php echo $notification['link']; ?></a>
                </div>
            <?php endif; ?>
            <hr>
            <div class="notification-content">
                <?php echo nl2br($notification['content']); ?>
            </div>
        </div>
    </div>

<?php
} elseif (($action === 'add' || $action === 'edit') && ($action === 'add' || isset($_GET['id']))) {
    // إضافة أو تعديل إشعار
    $notification_id = 0;
    $title = '';
    $content = '';
    $type = 'info';
    $link = '';
    $expires_at = '';
    $status = 1;

    if ($action === 'edit') {
        $notification_id = (int)$_GET['id'];

        // الحصول على بيانات الإشعار
        $sql = "SELECT * FROM global_notifications WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $notification_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            $_SESSION['alert_message'] = 'الإشعار غير موجود';
            $_SESSION['alert_type'] = 'danger';
            redirect(ADMIN_URL . 'notifications.php');
        }

        $notification = mysqli_fetch_assoc($result);
        $title = $notification['title'];
        $content = $notification['content'];
        $type = $notification['type'];
        $link = $notification['link'];
        $expires_at = $notification['expires_at'] ? date('Y-m-d\TH:i', strtotime($notification['expires_at'])) : '';
        $status = $notification['status'];
    }

    // الحصول على قائمة المستخدمين
    $sql = "SELECT id, username, full_name FROM users WHERE status = 1 ORDER BY full_name";
    $users_result = mysqli_query($conn, $sql);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?php echo $action === 'add' ? 'إضافة إشعار جديد' : 'تعديل الإشعار'; ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>notifications.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة إلى الإشعارات
            </a>
        </div>
    </div>

    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $action === 'add' ? 'إضافة إشعار' : 'تعديل الإشعار'; ?></h5>
        </div>
        <div class="card-body">
            <form method="post" action="<?php echo ADMIN_URL; ?>notifications.php?action=<?php echo $action === 'add' ? 'send' : 'update&id=' . $notification_id; ?>">
                <div class="mb-3">
                    <label for="title" class="form-label">عنوان الإشعار</label>
                    <input type="text" class="form-control" id="title" name="title" value="<?php echo $title; ?>" required>
                </div>
                <div class="mb-3">
                    <label for="content" class="form-label">محتوى الإشعار</label>
                    <textarea class="form-control" id="content" name="content" rows="4" required><?php echo $content; ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="type" class="form-label">نوع الإشعار</label>
                    <select class="form-select" id="type" name="type" required>
                        <option value="info" <?php echo $type === 'info' ? 'selected' : ''; ?>>معلومات</option>
                        <option value="success" <?php echo $type === 'success' ? 'selected' : ''; ?>>نجاح</option>
                        <option value="warning" <?php echo $type === 'warning' ? 'selected' : ''; ?>>تحذير</option>
                        <option value="danger" <?php echo $type === 'danger' ? 'selected' : ''; ?>>خطر</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="link" class="form-label">الرابط (اختياري)</label>
                    <input type="url" class="form-control" id="link" name="link" value="<?php echo $link; ?>">
                </div>
                <div class="mb-3">
                    <label for="expires_at" class="form-label">تاريخ الانتهاء (اختياري)</label>
                    <input type="datetime-local" class="form-control" id="expires_at" name="expires_at" value="<?php echo $expires_at; ?>">
                </div>

                <?php if ($action === 'add'): ?>
                    <div class="mb-3">
                        <label class="form-label">إرسال إلى</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="send_to" id="send_to_global" value="global" checked>
                            <label class="form-check-label" for="send_to_global">
                                إشعار عام (يظهر للجميع)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="send_to" id="send_to_all" value="all">
                            <label class="form-check-label" for="send_to_all">
                                جميع المستخدمين (إشعار عام + إشعارات شخصية)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="send_to" id="send_to_users" value="users">
                            <label class="form-check-label" for="send_to_users">
                                مستخدمين محددين
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" id="users_selection" style="display: none;">
                        <label for="user_ids" class="form-label">اختر المستخدمين</label>
                        <select class="form-select" id="user_ids" name="user_ids[]" multiple size="10">
                            <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo $user['full_name']; ?> (<?php echo $user['username']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="form-text">اضغط Ctrl أو Cmd للاختيار المتعدد</div>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="status" name="status" value="1" <?php echo $status == 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="status">
                                نشط
                            </label>
                        </div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'إرسال' : 'حفظ التغييرات'; ?>
                </button>
            </form>
        </div>
    </div>

    <?php if ($action === 'add'): ?>
        <script>
            // إظهار/إخفاء قائمة المستخدمين حسب اختيار المرسل إليه
            document.addEventListener('DOMContentLoaded', function() {
                const sendToRadios = document.querySelectorAll('input[name="send_to"]');
                const usersSelection = document.getElementById('users_selection');

                sendToRadios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.value === 'users') {
                            usersSelection.style.display = 'block';
                        } else {
                            usersSelection.style.display = 'none';
                        }
                    });
                });
            });
        </script>
    <?php endif; ?>

<?php
} elseif ($action === 'update' && isset($_GET['id'])) {
    // تحديث إشعار موجود
    $notification_id = (int)$_GET['id'];
    $title = cleanInput($_POST['title']);
    $content = cleanInput($_POST['content']);
    $type = cleanInput($_POST['type']);
    $link = cleanInput($_POST['link']);
    $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    $status = isset($_POST['status']) ? 1 : 0;

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($title)) {
        $errors[] = 'عنوان الإشعار مطلوب';
    }

    if (empty($content)) {
        $errors[] = 'محتوى الإشعار مطلوب';
    }

    if (empty($type)) {
        $errors[] = 'نوع الإشعار مطلوب';
    }

    // إذا لم تكن هناك أخطاء، قم بتحديث الإشعار
    if (empty($errors)) {
        $sql = "UPDATE global_notifications SET title = ?, content = ?, type = ?, link = ?, expires_at = ?, status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssii", $title, $content, $type, $link, $expires_at, $status, $notification_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['alert_message'] = 'تم تحديث الإشعار بنجاح';
            $_SESSION['alert_type'] = 'success';
            redirect(ADMIN_URL . 'notifications.php');
        } else {
            $errors[] = 'فشل في تحديث الإشعار: ' . mysqli_error($conn);

            // عرض نموذج التعديل مرة أخرى مع الأخطاء
            $action = 'edit';
            include __FILE__;
            exit;
        }
    } else {
        // عرض نموذج التعديل مرة أخرى مع الأخطاء
        $action = 'edit';
        include __FILE__;
        exit;
    }
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة الرسائل';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('manage_messages')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد الإجراء المطلوب
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// معالجة حذف الرسالة
if ($action === 'delete' && isset($_GET['id'])) {
    $message_id = (int)$_GET['id'];

    // حذف الرسالة
    $sql = "DELETE FROM messages WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $message_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم حذف الرسالة بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف الرسالة';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'messages.php');
}

// معالجة إرسال رسالة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'send') {
    $receiver_id = (int)$_POST['receiver_id'];
    $subject = cleanInput($_POST['subject']);
    $message = cleanInput($_POST['message']);
    $sender_id = $_SESSION['user_id'];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($receiver_id)) {
        $errors[] = 'يجب اختيار المستلم';
    }

    if (empty($subject)) {
        $errors[] = 'عنوان الرسالة مطلوب';
    }

    if (empty($message)) {
        $errors[] = 'نص الرسالة مطلوب';
    }

    // إذا لم تكن هناك أخطاء، قم بإرسال الرسالة
    if (empty($errors)) {
        $sql = "INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iiss", $sender_id, $receiver_id, $subject, $message);

        if (mysqli_stmt_execute($stmt)) {
            // إنشاء إشعار للمستلم
            $notification_title = 'رسالة جديدة';
            $notification_content = 'لديك رسالة جديدة من: ' . $_SESSION['full_name'];
            $notification_type = 'message';
            $notification_link = BASE_URL . 'messages.php?action=view&id=' . mysqli_insert_id($conn);

            $sql = "INSERT INTO notifications (user_id, title, content, type, link) VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "issss", $receiver_id, $notification_title, $notification_content, $notification_type, $notification_link);
            mysqli_stmt_execute($stmt);

            $_SESSION['alert_message'] = 'تم إرسال الرسالة بنجاح';
            $_SESSION['alert_type'] = 'success';
            redirect(ADMIN_URL . 'messages.php');
        } else {
            $errors[] = 'فشل في إرسال الرسالة: ' . mysqli_error($conn);
        }
    }
}

// عرض قائمة الرسائل
if ($action === 'list') {
    // تحديد نوع الرسائل (الواردة أو المرسلة)
    $type = isset($_GET['type']) ? $_GET['type'] : 'inbox';

    if ($type === 'inbox') {
        // الرسائل الواردة
        $sql = "SELECT m.*, u.username, u.full_name 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE m.receiver_id = ? 
                ORDER BY m.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    } else {
        // الرسائل المرسلة
        $sql = "SELECT m.*, u.username, u.full_name 
                FROM messages m 
                JOIN users u ON m.receiver_id = u.id 
                WHERE m.sender_id = ? 
                ORDER BY m.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إدارة الرسائل</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>messages.php?action=compose" class="btn btn-sm btn-primary">
                <i class="fas fa-paper-plane"></i> إرسال رسالة جديدة
            </a>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?php echo $type === 'inbox' ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>messages.php?type=inbox">
                <i class="fas fa-inbox"></i> الرسائل الواردة
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $type === 'sent' ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>messages.php?type=sent">
                <i class="fas fa-paper-plane"></i> الرسائل المرسلة
            </a>
        </li>
    </ul>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?php echo $type === 'inbox' ? 'المرسل' : 'المستلم'; ?></th>
                    <th>العنوان</th>
                    <th>التاريخ</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($message = mysqli_fetch_assoc($result)): ?>
                    <tr class="<?php echo ($type === 'inbox' && $message['is_read'] == 0) ? 'table-primary' : ''; ?>">
                        <td><?php echo $message['id']; ?></td>
                        <td><?php echo $message['full_name']; ?> (<?php echo $message['username']; ?>)</td>
                        <td><?php echo $message['subject']; ?></td>
                        <td><?php echo formatDate($message['created_at']); ?></td>
                        <td>
                            <?php if ($type === 'inbox'): ?>
                                <?php if ($message['is_read'] == 1): ?>
                                    <span class="badge bg-secondary">مقروءة</span>
                                <?php else: ?>
                                    <span class="badge bg-primary">جديدة</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($message['is_read'] == 1): ?>
                                    <span class="badge bg-success">تمت قراءتها</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">لم تقرأ بعد</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo ADMIN_URL; ?>messages.php?action=view&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-info" title="عرض">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?php echo ADMIN_URL; ?>messages.php?action=delete&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذه الرسالة؟')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr>
                        <td colspan="6" class="text-center">لا توجد رسائل.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php
} elseif ($action === 'view' && isset($_GET['id'])) {
    // عرض رسالة
    $message_id = (int)$_GET['id'];

    // الحصول على بيانات الرسالة
    $sql = "SELECT m.*, 
            sender.username as sender_username, sender.full_name as sender_name,
            receiver.username as receiver_username, receiver.full_name as receiver_name
            FROM messages m 
            JOIN users sender ON m.sender_id = sender.id 
            JOIN users receiver ON m.receiver_id = receiver.id 
            WHERE m.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $message_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'الرسالة غير موجودة';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'messages.php');
    }

    $message = mysqli_fetch_assoc($result);

    // التحقق من أن المستخدم هو المرسل أو المستلم
    if ($message['sender_id'] != $_SESSION['user_id'] && $message['receiver_id'] != $_SESSION['user_id'] && $_SESSION['user_type'] != USER_ADMIN) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لعرض هذه الرسالة';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'messages.php');
    }

    // تحديث حالة القراءة إذا كان المستخدم هو المستلم
    if ($message['receiver_id'] == $_SESSION['user_id'] && $message['is_read'] == 0) {
        $sql = "UPDATE messages SET is_read = 1 WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $message_id);
        mysqli_stmt_execute($stmt);

        // تحديث الرسالة بعد تغيير حالة القراءة
        $message['is_read'] = 1;
    }
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">عرض الرسالة</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>messages.php" class="btn btn-sm btn-secondary me-2">
                <i class="fas fa-arrow-right"></i> العودة إلى الرسائل
            </a>
            <?php if ($message['receiver_id'] == $_SESSION['user_id']): ?>
                <a href="<?php echo ADMIN_URL; ?>messages.php?action=compose&reply_to=<?php echo $message['id']; ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-reply"></i> الرد
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo $message['subject']; ?></h5>
            <span class="badge bg-secondary"><?php echo formatDate($message['created_at']); ?></span>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <strong>المرسل:</strong> <?php echo $message['sender_name']; ?> (<?php echo $message['sender_username']; ?>)
            </div>
            <div class="mb-3">
                <strong>المستلم:</strong> <?php echo $message['receiver_name']; ?> (<?php echo $message['receiver_username']; ?>)
            </div>
            <hr>
            <div class="message-content">
                <?php echo nl2br($message['message']); ?>
            </div>
        </div>
    </div>

<?php
} elseif ($action === 'compose') {
    // إرسال رسالة جديدة
    $receiver_id = '';
    $subject = '';
    $message_text = '';

    // إذا كانت رسالة رد
    if (isset($_GET['reply_to'])) {
        $reply_to_id = (int)$_GET['reply_to'];

        // الحصول على بيانات الرسالة الأصلية
        $sql = "SELECT m.*, u.id as user_id, u.username, u.full_name 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE m.id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $reply_to_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $original_message = mysqli_fetch_assoc($result);
            $receiver_id = $original_message['user_id'];
            $subject = 'رد: ' . $original_message['subject'];
            $message_text = "\n\n\n--- الرسالة الأصلية ---\n" . $original_message['message'];
        }
    }

    // الحصول على قائمة المستخدمين حسب صلاحيات المستخدم الحالي
    if ($_SESSION['user_type'] == USER_ADMIN) {
        // المدير يمكنه إرسال رسائل لأي مستخدم
        $sql = "SELECT id, username, full_name, user_type FROM users WHERE status = 1 ORDER BY user_type, full_name";
    } elseif ($_SESSION['user_type'] == USER_MODERATOR) {
        // المشرف يمكنه إرسال رسائل للمستخدمين العاديين فقط
        $sql = "SELECT id, username, full_name, user_type FROM users WHERE status = 1 AND user_type > " . USER_MODERATOR . " ORDER BY full_name";
    } else {
        // المستخدم العادي لا يمكنه إرسال رسائل إلا إذا كان لديه صلاحية
        if (hasPermission('send_messages')) {
            $sql = "SELECT id, username, full_name, user_type FROM users WHERE status = 1 AND user_type > " . USER_MODERATOR . " ORDER BY full_name";
        } else {
            $sql = "SELECT id, username, full_name, user_type FROM users WHERE id = 0"; // لا يوجد مستخدمين
        }
    }
    $users_result = mysqli_query($conn, $sql);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إرسال رسالة جديدة</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>messages.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة إلى الرسائل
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
            <h5 class="mb-0">إرسال رسالة</h5>
        </div>
        <div class="card-body">
            <form method="post" action="<?php echo ADMIN_URL; ?>messages.php?action=send">
                <div class="mb-3">
                    <label for="receiver_id" class="form-label">المستلم</label>
                    <select class="form-select" id="receiver_id" name="receiver_id" required>
                        <option value="">اختر المستلم</option>
                        <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo $receiver_id == $user['id'] ? 'selected' : ''; ?>>
                                    <?php
                                    $user_type_text = '';
                                    if ($user['user_type'] == USER_ADMIN) {
                                        $user_type_text = ' [مدير]';
                                    } elseif ($user['user_type'] == USER_MODERATOR) {
                                        $user_type_text = ' [مشرف]';
                                    }
                                    echo $user['full_name'] . $user_type_text . ' (' . $user['username'] . ')';
                                    ?>
                                </option>
                            <?php endif; ?>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="subject" class="form-label">عنوان الرسالة</label>
                    <input type="text" class="form-control" id="subject" name="subject" value="<?php echo $subject; ?>" required>
                </div>
                <div class="mb-3">
                    <label for="message" class="form-label">نص الرسالة</label>
                    <textarea class="form-control" id="message" name="message" rows="6" required><?php echo $message_text; ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> إرسال
                </button>
            </form>
        </div>
    </div>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
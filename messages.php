<?php
// تضمين ملف التكوين أولاً
require_once 'includes/config.php';

// تعيين عنوان الصفحة
$page_title = 'الرسائل الخاصة';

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
                    <h5 class="mb-0">نظام الرسائل</h5>
                </div>
                <div class="card-body text-center py-5">
                    <i class="fas fa-envelope-open-text fa-5x text-muted mb-3"></i>
                    <h3>نظام الرسائل غير متاح</h3>
                    <p class="lead">تم إيقاف نظام الرسائل الخاصة في الموقع.</p>
                    <p>يمكنك التواصل مع إدارة الموقع عبر صفحة <a href="<?php echo BASE_URL; ?>contact.php">اتصل بنا</a>.</p>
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

// معالجة حذف الرسالة
if ($action === 'delete' && isset($_GET['id'])) {
    $message_id = (int)$_GET['id'];

    // التحقق من أن المستخدم هو المرسل أو المستلم
    $sql = "SELECT * FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iii", $message_id, $_SESSION['user_id'], $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لحذف هذه الرسالة';
        $_SESSION['alert_type'] = 'danger';
        redirect(BASE_URL . 'messages.php');
    }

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

    redirect(BASE_URL . 'messages.php');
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
            // إنشاء إشعار للمستلم إذا كان جدول الإشعارات موجودًا
            if (tableExists($conn, 'notifications')) {
                $notification_title = 'رسالة جديدة';
                $notification_content = 'لديك رسالة جديدة من: ' . $_SESSION['username'];
                $notification_type = 'message';
                $notification_link = BASE_URL . 'messages.php?action=view&id=' . mysqli_insert_id($conn);

                $sql = "INSERT INTO notifications (user_id, title, content, type, link) VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "issss", $receiver_id, $notification_title, $notification_content, $notification_type, $notification_link);
                mysqli_stmt_execute($stmt);
            }

            $_SESSION['alert_message'] = 'تم إرسال الرسالة بنجاح';
            $_SESSION['alert_type'] = 'success';
            redirect(BASE_URL . 'messages.php');
        } else {
            $errors[] = 'فشل في إرسال الرسالة: ' . mysqli_error($conn);
        }
    }
}

// عرض قائمة الرسائل
if ($action === 'list') {
    // تحديد نوع الرسائل (الواردة أو المرسلة)
    $type = isset($_GET['type']) ? $_GET['type'] : 'inbox';

    // التحقق من وجود جدول الرسائل
    if (!tableExists($conn, 'messages')) {
        // إذا لم يكن جدول الرسائل موجودًا، عرض رسالة للمستخدم
        echo '<div class="alert alert-warning">نظام الرسائل غير متاح حاليًا. يرجى التواصل مع إدارة الموقع.</div>';
        include 'includes/footer.php';
        exit;
    }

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

    // عدد الرسائل غير المقروءة
    $unread_count = getUnreadMessagesCount($_SESSION['user_id']);
?>

    <div class="container py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">الرسائل الخاصة</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <a href="<?php echo BASE_URL; ?>messages.php?type=inbox" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo $type === 'inbox' ? 'active' : ''; ?>">
                            <span><i class="fas fa-inbox me-2"></i> الرسائل الواردة</span>
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger rounded-pill"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?php echo BASE_URL; ?>messages.php?type=sent" class="list-group-item list-group-item-action <?php echo $type === 'sent' ? 'active' : ''; ?>">
                            <i class="fas fa-paper-plane me-2"></i> الرسائل المرسلة
                        </a>
                        <a href="<?php echo BASE_URL; ?>messages.php?action=compose" class="list-group-item list-group-item-action">
                            <i class="fas fa-edit me-2"></i> إرسال رسالة جديدة
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?php echo $type === 'inbox' ? 'الرسائل الواردة' : 'الرسائل المرسلة'; ?></h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($message = mysqli_fetch_assoc($result)): ?>
                                    <a href="<?php echo BASE_URL; ?>messages.php?action=view&id=<?php echo $message['id']; ?>" class="list-group-item list-group-item-action <?php echo ($type === 'inbox' && $message['is_read'] == 0) ? 'unread' : ''; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1"><?php echo $message['subject']; ?></h5>
                                            <small><?php echo formatDate($message['created_at']); ?></small>
                                        </div>
                                        <div class="d-flex w-100 justify-content-between">
                                            <p class="mb-1">
                                                <?php if ($type === 'inbox'): ?>
                                                    <strong>من:</strong> <?php echo $message['full_name']; ?>
                                                <?php else: ?>
                                                    <strong>إلى:</strong> <?php echo $message['full_name']; ?>
                                                <?php endif; ?>
                                            </p>
                                            <?php if ($type === 'inbox' && $message['is_read'] == 0): ?>
                                                <span class="badge bg-primary">جديدة</span>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center p-4">
                                <p class="mb-0">لا توجد رسائل.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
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
        redirect(BASE_URL . 'messages.php');
    }

    $message = mysqli_fetch_assoc($result);

    // التحقق من أن المستخدم هو المرسل أو المستلم
    if ($message['sender_id'] != $_SESSION['user_id'] && $message['receiver_id'] != $_SESSION['user_id']) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لعرض هذه الرسالة';
        $_SESSION['alert_type'] = 'danger';
        redirect(BASE_URL . 'messages.php');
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

    <div class="container py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">الرسائل الخاصة</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <a href="<?php echo BASE_URL; ?>messages.php?type=inbox" class="list-group-item list-group-item-action">
                            <i class="fas fa-inbox me-2"></i> الرسائل الواردة
                        </a>
                        <a href="<?php echo BASE_URL; ?>messages.php?type=sent" class="list-group-item list-group-item-action">
                            <i class="fas fa-paper-plane me-2"></i> الرسائل المرسلة
                        </a>
                        <a href="<?php echo BASE_URL; ?>messages.php?action=compose" class="list-group-item list-group-item-action">
                            <i class="fas fa-edit me-2"></i> إرسال رسالة جديدة
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">عرض الرسالة</h5>
                        <div>
                            <?php if ($message['receiver_id'] == $_SESSION['user_id']): ?>
                                <a href="<?php echo BASE_URL; ?>messages.php?action=compose&reply_to=<?php echo $message['id']; ?>" class="btn btn-light btn-sm">
                                    <i class="fas fa-reply"></i> الرد
                                </a>
                            <?php endif; ?>
                            <a href="<?php echo BASE_URL; ?>messages.php?action=delete&id=<?php echo $message['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذه الرسالة؟')">
                                <i class="fas fa-trash"></i> حذف
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="message-header mb-4">
                            <h4><?php echo $message['subject']; ?></h4>
                            <div class="message-meta">
                                <div><strong>من:</strong> <?php echo $message['sender_name']; ?> (<?php echo $message['sender_username']; ?>)</div>
                                <div><strong>إلى:</strong> <?php echo $message['receiver_name']; ?> (<?php echo $message['receiver_username']; ?>)</div>
                                <div><strong>التاريخ:</strong> <?php echo formatDate($message['created_at']); ?></div>
                            </div>
                        </div>
                        <hr>
                        <div class="message-content">
                            <?php echo nl2br($message['message']); ?>
                        </div>
                    </div>
                </div>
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

    // التحقق من صلاحية إرسال الرسائل
    $can_send_messages = false;

    // المدير يمكنه إرسال رسائل لأي مستخدم
    if ($_SESSION['user_type'] == USER_ADMIN) {
        $can_send_messages = true;
        $sql = "SELECT id, username, full_name, user_type FROM users WHERE status = 1 ORDER BY user_type, full_name";
    }
    // المشرف يمكنه إرسال رسائل للمستخدمين العاديين فقط
    elseif ($_SESSION['user_type'] == USER_MODERATOR) {
        $can_send_messages = true;
        $sql = "SELECT id, username, full_name, user_type FROM users WHERE status = 1 AND user_type > " . USER_MODERATOR . " ORDER BY full_name";
    }
    // المستخدم العادي يمكنه الرد فقط على الرسائل المرسلة إليه أو إذا كان لديه صلاحية خاصة
    else {
        // التحقق من وجود صلاحية إرسال رسائل
        if (hasPermission('send_messages')) {
            $can_send_messages = true;
            // المستخدم العادي الذي لديه صلاحية يمكنه إرسال رسائل للمشرفين والمدراء فقط
            $sql = "SELECT id, username, full_name, user_type FROM users WHERE status = 1 AND user_type <= " . USER_MODERATOR . " ORDER BY user_type, full_name";
        }
        // إذا كانت رسالة رد، يمكنه الرد بغض النظر عن الصلاحيات
        elseif (isset($_GET['reply_to']) && !empty($receiver_id)) {
            $can_send_messages = true;
            $sql = "SELECT id, username, full_name, user_type FROM users WHERE id = ? AND status = 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $receiver_id);
            mysqli_stmt_execute($stmt);
            $users_result = mysqli_stmt_get_result($stmt);
        } else {
            // المستخدم العادي لا يمكنه إرسال رسائل جديدة
            $_SESSION['alert_message'] = 'ليس لديك صلاحية لإرسال رسائل جديدة، يمكنك فقط الرد على الرسائل المرسلة إليك';
            $_SESSION['alert_type'] = 'warning';
            redirect(BASE_URL . 'messages.php');
        }
    }

    // إذا لم يتم تعيين $users_result بعد (في حالة المستخدم العادي الذي يرد على رسالة)
    if (!isset($users_result) && $can_send_messages) {
        $users_result = mysqli_query($conn, $sql);
    }
?>

    <div class="container py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">الرسائل الخاصة</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <a href="<?php echo BASE_URL; ?>messages.php?type=inbox" class="list-group-item list-group-item-action">
                            <i class="fas fa-inbox me-2"></i> الرسائل الواردة
                        </a>
                        <a href="<?php echo BASE_URL; ?>messages.php?type=sent" class="list-group-item list-group-item-action">
                            <i class="fas fa-paper-plane me-2"></i> الرسائل المرسلة
                        </a>
                        <a href="<?php echo BASE_URL; ?>messages.php?action=compose" class="list-group-item list-group-item-action active">
                            <i class="fas fa-edit me-2"></i> إرسال رسالة جديدة
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">إرسال رسالة جديدة</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($errors) && !empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo BASE_URL; ?>messages.php?action=send">
                            <div class="mb-3">
                                <label for="receiver_id" class="form-label">المستلم</label>
                                <select class="form-select" id="receiver_id" name="receiver_id" required>
                                    <option value="">اختر المستلم</option>
                                    <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <option value="<?php echo $user['id']; ?>" <?php echo $receiver_id == $user['id'] ? 'selected' : ''; ?>>
                                                <?php
                                                $user_type_text = '';
                                                if (isset($user['user_type'])) {
                                                    if ($user['user_type'] == USER_ADMIN) {
                                                        $user_type_text = ' [مدير]';
                                                    } elseif ($user['user_type'] == USER_MODERATOR) {
                                                        $user_type_text = ' [مشرف]';
                                                    }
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
            </div>
        </div>
    </div>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
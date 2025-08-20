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

    redirect(ADMIN_URL . 'manage_messages.php');
}

// معالجة حذف مجموعة من الرسائل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    if (isset($_POST['selected_messages']) && is_array($_POST['selected_messages']) && count($_POST['selected_messages']) > 0) {
        $selected_messages = array_map('intval', $_POST['selected_messages']);
        $placeholders = implode(',', array_fill(0, count($selected_messages), '?'));

        $sql = "DELETE FROM messages WHERE id IN ($placeholders)";
        $stmt = mysqli_prepare($conn, $sql);

        $types = str_repeat('i', count($selected_messages));
        mysqli_stmt_bind_param($stmt, $types, ...$selected_messages);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['alert_message'] = 'تم حذف الرسائل المحددة بنجاح';
            $_SESSION['alert_type'] = 'success';
        } else {
            $_SESSION['alert_message'] = 'فشل في حذف الرسائل المحددة';
            $_SESSION['alert_type'] = 'danger';
        }

        redirect(ADMIN_URL . 'manage_messages.php');
    }
}

// عرض قائمة الرسائل
if ($action === 'list') {
    // تحديد معايير البحث والتصفية
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

    // بناء استعلام البحث
    $sql = "SELECT m.*, 
            sender.username as sender_username, sender.full_name as sender_name,
            receiver.username as receiver_username, receiver.full_name as receiver_name
            FROM messages m 
            JOIN users sender ON m.sender_id = sender.id 
            JOIN users receiver ON m.receiver_id = receiver.id 
            WHERE 1=1";

    $params = [];
    $types = '';

    if (!empty($search)) {
        $sql .= " AND (m.subject LIKE ? OR m.message LIKE ? OR sender.username LIKE ? OR receiver.username LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= 'ssss';
    }

    if ($user_id > 0) {
        $sql .= " AND (m.sender_id = ? OR m.receiver_id = ?)";
        $params[] = $user_id;
        $params[] = $user_id;
        $types .= 'ii';
    }

    if ($status === 'read') {
        $sql .= " AND m.is_read = 1";
    } elseif ($status === 'unread') {
        $sql .= " AND m.is_read = 0";
    }

    if (!empty($date_from)) {
        $sql .= " AND DATE(m.created_at) >= ?";
        $params[] = $date_from;
        $types .= 's';
    }

    if (!empty($date_to)) {
        $sql .= " AND DATE(m.created_at) <= ?";
        $params[] = $date_to;
        $types .= 's';
    }

    // إضافة الترتيب
    $sql .= " ORDER BY m.created_at DESC";

    // تنفيذ الاستعلام
    $stmt = mysqli_prepare($conn, $sql);

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // الحصول على قائمة المستخدمين للفلتر
    $sql_users = "SELECT id, username, full_name FROM users WHERE status = 1 ORDER BY full_name";
    $users_result = mysqli_query($conn, $sql_users);
    $users = [];
    while ($user = mysqli_fetch_assoc($users_result)) {
        $users[$user['id']] = $user['full_name'] . ' (' . $user['username'] . ')';
    }
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إدارة الرسائل</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>messages.php?action=compose" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> إرسال رسالة جديدة
            </a>
        </div>
    </div>

    <!-- نموذج البحث والتصفية -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">بحث وتصفية</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="<?php echo ADMIN_URL; ?>manage_messages.php">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="search" class="form-label">بحث</label>
                        <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="ابحث في الموضوع، الرسالة، أو اسم المستخدم">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="user_id" class="form-label">المستخدم</label>
                        <select class="form-select" id="user_id" name="user_id">
                            <option value="">جميع المستخدمين</option>
                            <?php foreach ($users as $id => $name): ?>
                                <option value="<?php echo $id; ?>" <?php echo $user_id == $id ? 'selected' : ''; ?>><?php echo $name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="status" class="form-label">الحالة</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">جميع الحالات</option>
                            <option value="read" <?php echo $status === 'read' ? 'selected' : ''; ?>>مقروءة</option>
                            <option value="unread" <?php echo $status === 'unread' ? 'selected' : ''; ?>>غير مقروءة</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="date_from" class="form-label">من تاريخ</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="date_to" class="form-label">إلى تاريخ</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end mb-3">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search"></i> بحث
                        </button>
                        <a href="<?php echo ADMIN_URL; ?>manage_messages.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> إعادة تعيين
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <form method="POST" action="<?php echo ADMIN_URL; ?>manage_messages.php">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th width="40">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="select-all">
                            </div>
                        </th>
                        <th>#</th>
                        <th>المرسل</th>
                        <th>المستلم</th>
                        <th>الموضوع</th>
                        <th>التاريخ</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($message = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input message-checkbox" type="checkbox" name="selected_messages[]" value="<?php echo $message['id']; ?>">
                                </div>
                            </td>
                            <td><?php echo $message['id']; ?></td>
                            <td><?php echo $message['sender_name']; ?> (<?php echo $message['sender_username']; ?>)</td>
                            <td><?php echo $message['receiver_name']; ?> (<?php echo $message['receiver_username']; ?>)</td>
                            <td><?php echo htmlspecialchars(mb_substr($message['subject'], 0, 50)); ?></td>
                            <td><?php echo formatDate($message['created_at']); ?></td>
                            <td>
                                <?php if ($message['is_read'] == 1): ?>
                                    <span class="badge bg-success">مقروءة</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">غير مقروءة</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo ADMIN_URL; ?>manage_messages.php?action=view&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-info" title="عرض">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>manage_messages.php?action=delete&id=<?php echo $message['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذه الرسالة؟')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                    <?php if (mysqli_num_rows($result) === 0): ?>
                        <tr>
                            <td colspan="8" class="text-center">لا توجد رسائل.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="mt-3">
                <button type="submit" name="delete_selected" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من رغبتك في حذف الرسائل المحددة؟')">
                    <i class="fas fa-trash"></i> حذف المحدد
                </button>
            </div>
        <?php endif; ?>
    </form>

    <script>
        // تحديد/إلغاء تحديد جميع الرسائل
        document.getElementById('select-all').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.message-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    </script>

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
        redirect(ADMIN_URL . 'manage_messages.php');
    }

    $message = mysqli_fetch_assoc($result);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">عرض الرسالة</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>manage_messages.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة إلى الرسائل
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo $message['subject']; ?></h5>
            <span class="badge bg-<?php echo $message['is_read'] == 1 ? 'success' : 'warning'; ?>">
                <?php echo $message['is_read'] == 1 ? 'مقروءة' : 'غير مقروءة'; ?>
            </span>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <strong>المرسل:</strong> <?php echo $message['sender_name']; ?> (<?php echo $message['sender_username']; ?>)
            </div>
            <div class="mb-3">
                <strong>المستلم:</strong> <?php echo $message['receiver_name']; ?> (<?php echo $message['receiver_username']; ?>)
            </div>
            <div class="mb-3">
                <strong>التاريخ:</strong> <?php echo formatDate($message['created_at']); ?>
            </div>
            <hr>
            <div class="message-content">
                <?php echo nl2br($message['message']); ?>
            </div>
            <hr>
            <div class="d-flex">
                <a href="<?php echo ADMIN_URL; ?>messages.php?action=compose&reply_to=<?php echo $message['id']; ?>" class="btn btn-primary me-2">
                    <i class="fas fa-reply"></i> الرد
                </a>
                <a href="<?php echo ADMIN_URL; ?>manage_messages.php?action=delete&id=<?php echo $message['id']; ?>" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذه الرسالة؟')">
                    <i class="fas fa-trash"></i> حذف
                </a>
            </div>
        </div>
    </div>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
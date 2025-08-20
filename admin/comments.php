<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة التعليقات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('comment_view')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد الإجراء المطلوب
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// معالجة حذف التعليق
if ($action === 'delete' && isset($_GET['id'])) {
    // التحقق من صلاحية حذف التعليقات
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('comment_delete')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لحذف التعليقات';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'comments.php');
    }

    $comment_id = (int)$_GET['id'];

    // حذف التعليق
    $sql = "DELETE FROM comments WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $comment_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم حذف التعليق بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف التعليق';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'comments.php');
}

// معالجة تغيير حالة التعليق (الموافقة/إلغاء الموافقة)
if ($action === 'toggle_status' && isset($_GET['id'])) {
    // التحقق من صلاحية الموافقة على التعليقات
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('comment_approve')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية للموافقة على التعليقات';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'comments.php');
    }

    $comment_id = (int)$_GET['id'];

    // الحصول على الحالة الحالية
    $sql = "SELECT status FROM comments WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $comment_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'التعليق غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'comments.php');
    }

    $comment = mysqli_fetch_assoc($result);

    // تغيير الحالة
    $new_status = $comment['status'] == 1 ? 0 : 1;
    $sql = "UPDATE comments SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $new_status, $comment_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم تغيير حالة التعليق بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في تغيير حالة التعليق';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'comments.php');
}

// معالجة تعديل التعليق
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
    $comment_text = cleanInput($_POST['comment']);
    $status = isset($_POST['status']) ? 1 : 0;

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($comment_text)) {
        $errors[] = 'نص التعليق مطلوب';
    }

    // إذا لم تكن هناك أخطاء، قم بتعديل التعليق
    if (empty($errors)) {
        $sql = "UPDATE comments SET comment = ?, status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sii", $comment_text, $status, $comment_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['alert_message'] = 'تم تعديل التعليق بنجاح';
            $_SESSION['alert_type'] = 'success';
            redirect(ADMIN_URL . 'comments.php');
        } else {
            $errors[] = 'فشل في تعديل التعليق: ' . mysqli_error($conn);
        }
    }
}

// عرض قائمة التعليقات
if ($action === 'list') {
    // إعداد الاستعلام
    $sql = "SELECT c.*, co.title as content_title, u.username 
           FROM comments c 
           JOIN content co ON c.content_id = co.id 
           JOIN users u ON c.user_id = u.id";

    // إضافة تصفية حسب الحالة إذا تم تحديدها
    $params = [];
    $param_types = "";

    if (isset($_GET['status']) && ($_GET['status'] === '0' || $_GET['status'] === '1')) {
        $status = (int)$_GET['status'];
        $sql .= " WHERE c.status = ?";
        $params[] = $status;
        $param_types .= "i";
    }

    // إضافة الترتيب
    $sql .= " ORDER BY c.created_at DESC";

    // تنفيذ الاستعلام
    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $param_types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($conn, $sql);
    }
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إدارة التعليقات</h1>
    </div>

    <div class="mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">تصفية التعليقات</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="status-filter" class="form-label">تصفية حسب الحالة:</label>
                        <div class="d-flex">
                            <select id="status-filter" class="form-select me-2">
                                <option value="">جميع التعليقات</option>
                                <option value="1" <?php echo (isset($_GET['status']) && $_GET['status'] == '1') ? 'selected' : ''; ?>>معتمدة</option>
                                <option value="0" <?php echo (isset($_GET['status']) && $_GET['status'] == '0') ? 'selected' : ''; ?>>قيد المراجعة</option>
                            </select>
                            <button id="apply-filter" class="btn btn-primary">تطبيق</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>التعليق</th>
                    <th>المحتوى</th>
                    <th>المستخدم</th>
                    <th>الحالة</th>
                    <th>تاريخ الإنشاء</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($comment = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo $comment['id']; ?></td>
                            <td><?php echo truncateText($comment['comment'], 50); ?></td>
                            <td><?php echo truncateText($comment['content_title'], 30); ?></td>
                            <td><?php echo $comment['username']; ?></td>
                            <td>
                                <?php if ($comment['status'] == 1): ?>
                                    <span class="badge bg-success">معتمد</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">قيد المراجعة</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatDate($comment['created_at']); ?></td>
                            <td>
                                <a href="<?php echo ADMIN_URL; ?>comments.php?action=edit&id=<?php echo $comment['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>comments.php?action=toggle_status&id=<?php echo $comment['id']; ?>" class="btn btn-sm <?php echo $comment['status'] == 1 ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $comment['status'] == 1 ? 'إلغاء الاعتماد' : 'اعتماد'; ?>">
                                    <i class="fas <?php echo $comment['status'] == 1 ? 'fa-ban' : 'fa-check'; ?>"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>comments.php?action=delete&id=<?php echo $comment['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا التعليق؟')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $comment['content_id']; ?>" class="btn btn-sm btn-info" title="عرض المحتوى" target="_blank">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">لا توجد تعليقات حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('apply-filter').addEventListener('click', function() {
                var statusFilter = document.getElementById('status-filter').value;
                var url = '<?php echo ADMIN_URL; ?>comments.php';

                if (statusFilter !== '') {
                    url += '?status=' + statusFilter;
                }

                window.location.href = url;
            });
        });
    </script>

<?php
} elseif ($action === 'edit') {
    // تعديل التعليق
    $comment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    // الحصول على بيانات التعليق
    $sql = "SELECT c.*, co.title as content_title, u.username 
           FROM comments c 
           JOIN content co ON c.content_id = co.id 
           JOIN users u ON c.user_id = u.id 
           WHERE c.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $comment_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'التعليق غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'comments.php');
    }

    $comment = mysqli_fetch_assoc($result);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">تعديل التعليق</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>comments.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة إلى القائمة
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

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="comment_id" value="<?php echo $comment_id; ?>">

                        <div class="mb-3">
                            <label class="form-label">المحتوى</label>
                            <p class="form-control-static"><?php echo $comment['content_title']; ?></p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">المستخدم</label>
                            <p class="form-control-static"><?php echo $comment['username']; ?></p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">تاريخ الإنشاء</label>
                            <p class="form-control-static"><?php echo formatDate($comment['created_at']); ?></p>
                        </div>

                        <div class="mb-3">
                            <label for="comment" class="form-label">التعليق</label>
                            <textarea class="form-control" id="comment" name="comment" rows="5" required><?php echo $comment['comment']; ?></textarea>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="status" name="status" <?php echo $comment['status'] == 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="status">معتمد</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">تعديل التعليق</button>
                            <a href="<?php echo ADMIN_URL; ?>comments.php" class="btn btn-secondary">إلغاء</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">معلومات إضافية</h5>
                </div>
                <div class="card-body">
                    <p><strong>رابط المحتوى:</strong></p>
                    <p><a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $comment['content_id']; ?>" target="_blank"><?php echo $comment['content_title']; ?></a></p>

                    <hr>

                    <p><strong>إجراءات سريعة:</strong></p>
                    <div class="d-grid gap-2">
                        <a href="<?php echo ADMIN_URL; ?>comments.php?action=toggle_status&id=<?php echo $comment['id']; ?>" class="btn btn-sm <?php echo $comment['status'] == 1 ? 'btn-warning' : 'btn-success'; ?>">
                            <?php echo $comment['status'] == 1 ? 'إلغاء اعتماد التعليق' : 'اعتماد التعليق'; ?>
                        </a>
                        <a href="<?php echo ADMIN_URL; ?>comments.php?action=delete&id=<?php echo $comment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا التعليق؟')">
                            حذف التعليق
                        </a>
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
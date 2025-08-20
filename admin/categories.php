<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة التصنيفات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('category_view')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد الإجراء المطلوب
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// معالجة حذف التصنيف
if ($action === 'delete' && isset($_GET['id'])) {
    // التحقق من صلاحية حذف التصنيفات
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('category_delete')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لحذف التصنيفات';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'categories.php');
    }

    $category_id = (int)$_GET['id'];

    // التحقق من وجود محتوى مرتبط بالتصنيف
    $sql = "SELECT COUNT(*) as count FROM content_categories WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row['count'] > 0) {
        $_SESSION['alert_message'] = 'لا يمكن حذف التصنيف لأنه مرتبط بمحتوى. قم بإزالة المحتوى المرتبط أولاً.';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'categories.php');
    }

    // حذف التصنيف
    $sql = "DELETE FROM categories WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $category_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم حذف التصنيف بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف التصنيف';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'categories.php');
}

// معالجة إضافة أو تعديل التصنيف
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $name = cleanInput($_POST['name']);
    $content_type_id = (int)$_POST['content_type_id'];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($name)) {
        $errors[] = 'اسم التصنيف مطلوب';
    }

    if ($content_type_id <= 0) {
        $errors[] = 'نوع المحتوى مطلوب';
    }

    // التحقق من عدم وجود تصنيف بنفس الاسم لنفس نوع المحتوى
    $sql = "SELECT id FROM categories WHERE name = ? AND content_type_id = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sii", $name, $content_type_id, $category_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = 'يوجد تصنيف بنفس الاسم لنفس نوع المحتوى';
    }

    // إذا لم تكن هناك أخطاء، قم بإضافة أو تعديل التصنيف
    if (empty($errors)) {
        if ($action === 'add') {
            // إضافة تصنيف جديد
            $sql = "INSERT INTO categories (name, content_type_id) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "si", $name, $content_type_id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['alert_message'] = 'تم إضافة التصنيف بنجاح';
                $_SESSION['alert_type'] = 'success';
                redirect(ADMIN_URL . 'categories.php');
            } else {
                $errors[] = 'فشل في إضافة التصنيف: ' . mysqli_error($conn);
            }
        } else {
            // تعديل تصنيف موجود
            $sql = "UPDATE categories SET name = ?, content_type_id = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sii", $name, $content_type_id, $category_id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['alert_message'] = 'تم تعديل التصنيف بنجاح';
                $_SESSION['alert_type'] = 'success';
                redirect(ADMIN_URL . 'categories.php');
            } else {
                $errors[] = 'فشل في تعديل التصنيف: ' . mysqli_error($conn);
            }
        }
    }
}

// عرض قائمة التصنيفات
if ($action === 'list') {
    // إعداد الاستعلام
    $sql = "SELECT c.*, ct.name as content_type_name 
           FROM categories c 
           JOIN content_types ct ON c.content_type_id = ct.id";

    // إضافة تصفية حسب نوع المحتوى إذا تم تحديده
    $params = [];
    $param_types = "";

    if (isset($_GET['type']) && is_numeric($_GET['type'])) {
        $content_type_id = (int)$_GET['type'];
        $sql .= " WHERE c.content_type_id = ?";
        $params[] = $content_type_id;
        $param_types .= "i";
    }

    // إضافة الترتيب
    $sql .= " ORDER BY c.content_type_id, c.name";

    // تنفيذ الاستعلام
    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $param_types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($conn, $sql);
    }

    // التحقق من وجود عمود status في جدول content_types
    $sql_check_column = "SHOW COLUMNS FROM content_types LIKE 'status'";
    $result_check_column = mysqli_query($conn, $sql_check_column);
    $has_status_column = mysqli_num_rows($result_check_column) > 0;

    // الحصول على أنواع المحتوى للتصفية
    if ($has_status_column) {
        $sql_types = "SELECT * FROM content_types WHERE status = 1 ORDER BY name";
    } else {
        $sql_types = "SELECT * FROM content_types ORDER BY name";
    }
    $types_result = mysqli_query($conn, $sql_types);

    // التحقق من وجود أنواع محتوى
    $has_content_types = mysqli_num_rows($types_result) > 0;
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إدارة التصنيفات</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <?php if (!$has_content_types && $_SESSION['user_type'] == USER_ADMIN): ?>
                <div class="alert alert-warning mb-0 me-2">
                    لا توجد أقسام في الموقع. <a href="<?php echo ADMIN_URL; ?>content_types.php" class="alert-link">إضافة قسم جديد</a>
                </div>
            <?php endif; ?>
            <a href="<?php echo ADMIN_URL; ?>categories.php?action=add" class="btn btn-sm btn-primary" <?php echo !$has_content_types ? 'disabled' : ''; ?>>
                <i class="fas fa-plus"></i> إضافة تصنيف جديد
            </a>
        </div>
    </div>

    <div class="mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">تصفية التصنيفات</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="content-type-filter" class="form-label">تصفية حسب نوع المحتوى:</label>
                        <div class="d-flex">
                            <select id="content-type-filter" class="form-select me-2">
                                <option value="">جميع أنواع المحتوى</option>
                                <?php while ($type = mysqli_fetch_assoc($types_result)): ?>
                                    <option value="<?php echo $type['id']; ?>" <?php echo (isset($_GET['type']) && $_GET['type'] == $type['id']) ? 'selected' : ''; ?>>
                                        <?php echo $type['name']; ?>
                                    </option>
                                <?php endwhile; ?>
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
                    <th>اسم التصنيف</th>
                    <th>نوع المحتوى</th>
                    <th>عدد المحتويات</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($category = mysqli_fetch_assoc($result)): ?>
                        <?php
                        // الحصول على عدد المحتويات في التصنيف
                        $sql_count = "SELECT COUNT(*) as count FROM content_categories WHERE category_id = ?";
                        $stmt = mysqli_prepare($conn, $sql_count);
                        mysqli_stmt_bind_param($stmt, "i", $category['id']);
                        mysqli_stmt_execute($stmt);
                        $count_result = mysqli_stmt_get_result($stmt);
                        $count_row = mysqli_fetch_assoc($count_result);
                        $content_count = $count_row['count'];
                        ?>
                        <tr>
                            <td><?php echo $category['id']; ?></td>
                            <td><?php echo $category['name']; ?></td>
                            <td><?php echo $category['content_type_name']; ?></td>
                            <td><?php echo $content_count; ?></td>
                            <td>
                                <a href="<?php echo ADMIN_URL; ?>categories.php?action=edit&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($content_count === 0): ?>
                                    <a href="<?php echo ADMIN_URL; ?>categories.php?action=delete&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا التصنيف؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-danger" title="لا يمكن الحذف (مرتبط بمحتوى)" disabled>
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                                <a href="<?php echo ADMIN_URL; ?>content.php?type=<?php echo $category['content_type_id']; ?>" class="btn btn-sm btn-info" title="عرض المحتوى">
                                    <i class="fas fa-list"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">لا توجد تصنيفات حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('apply-filter').addEventListener('click', function() {
                var contentTypeId = document.getElementById('content-type-filter').value;
                var url = '<?php echo ADMIN_URL; ?>categories.php';

                if (contentTypeId) {
                    url += '?type=' + contentTypeId;
                }

                window.location.href = url;
            });
        });
    </script>

<?php
} elseif ($action === 'add' || $action === 'edit') {
    // التحقق من صلاحيات الإضافة والتعديل
    if ($action === 'add' && $_SESSION['user_type'] != USER_ADMIN && !hasPermission('category_add')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لإضافة تصنيف جديد';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'categories.php');
    }

    if ($action === 'edit' && $_SESSION['user_type'] != USER_ADMIN && !hasPermission('category_edit')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لتعديل التصنيفات';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'categories.php');
    }

    // إضافة أو تعديل تصنيف
    $category_id = 0;
    $name = '';
    $content_type_id = 0;

    if ($action === 'edit' && isset($_GET['id'])) {
        $category_id = (int)$_GET['id'];

        // الحصول على بيانات التصنيف
        $sql = "SELECT * FROM categories WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $category_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            $_SESSION['alert_message'] = 'التصنيف غير موجود';
            $_SESSION['alert_type'] = 'danger';
            redirect(ADMIN_URL . 'categories.php');
        }

        $category = mysqli_fetch_assoc($result);
        $name = $category['name'];
        $content_type_id = $category['content_type_id'];
    }

    // التحقق من وجود عمود status في جدول content_types
    $sql_check_column = "SHOW COLUMNS FROM content_types LIKE 'status'";
    $result_check_column = mysqli_query($conn, $sql_check_column);
    $has_status_column = mysqli_num_rows($result_check_column) > 0;

    // الحصول على أنواع المحتوى
    if ($has_status_column) {
        $sql_types = "SELECT * FROM content_types WHERE status = 1 ORDER BY name";
    } else {
        $sql_types = "SELECT * FROM content_types ORDER BY name";
    }
    $types_result = mysqli_query($conn, $sql_types);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?php echo $action === 'add' ? 'إضافة تصنيف جديد' : 'تعديل التصنيف'; ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>categories.php" class="btn btn-sm btn-secondary">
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
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="category_id" value="<?php echo $category_id; ?>">

                        <div class="mb-3">
                            <label for="name" class="form-label">اسم التصنيف</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo $name; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="content_type_id" class="form-label">نوع المحتوى</label>
                            <select class="form-select" id="content_type_id" name="content_type_id" required>
                                <option value="">اختر نوع المحتوى</option>
                                <?php while ($type = mysqli_fetch_assoc($types_result)): ?>
                                    <option value="<?php echo $type['id']; ?>" <?php echo ($content_type_id == $type['id']) ? 'selected' : ''; ?>>
                                        <?php echo $type['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'add' ? 'إضافة التصنيف' : 'تعديل التصنيف'; ?>
                            </button>
                            <a href="<?php echo ADMIN_URL; ?>categories.php" class="btn btn-secondary">إلغاء</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">تعليمات</h5>
                </div>
                <div class="card-body">
                    <p><strong>اسم التصنيف:</strong> يجب أن يكون وصفيًا وواضحًا.</p>
                    <p><strong>نوع المحتوى:</strong> اختر نوع المحتوى الذي ينتمي إليه هذا التصنيف.</p>
                    <p><strong>ملاحظة:</strong> لا يمكن حذف التصنيف إذا كان مرتبطًا بمحتوى. يجب إزالة المحتوى المرتبط أولاً.</p>
                </div>
            </div>
        </div>
    </div>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
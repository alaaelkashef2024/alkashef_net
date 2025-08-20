<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة أقسام الموقع';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات (فقط المدير يمكنه إدارة أقسام الموقع)
// يمكن للمشرفين الذين لديهم صلاحية category_view عرض الأقسام فقط
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('category_view')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// التحقق من صلاحيات التعديل والإضافة والحذف (فقط للمدير)
$can_edit = ($_SESSION['user_type'] == USER_ADMIN || hasPermission('category_edit'));
$can_add = ($_SESSION['user_type'] == USER_ADMIN || hasPermission('category_add'));
$can_delete = ($_SESSION['user_type'] == USER_ADMIN || hasPermission('category_delete'));

// التحقق من وجود جدول أنواع المحتوى
$table_exists = false;
$sql_check_table = "SHOW TABLES LIKE 'content_types'";
$result_check = mysqli_query($conn, $sql_check_table);
if ($result_check && mysqli_num_rows($result_check) > 0) {
    $table_exists = true;

    // التحقق من وجود الأعمدة المطلوبة وإضافتها إذا لم تكن موجودة
    $required_columns = [
        ['icon', 'VARCHAR(50)', "'fa-folder'"],
        ['sort_order', 'INT(11)', '0'],
        ['status', 'TINYINT(1)', '1']
    ];

    foreach ($required_columns as $column) {
        $column_name = $column[0];
        $column_type = $column[1];
        $column_default = $column[2];

        $sql_check_column = "SHOW COLUMNS FROM content_types LIKE '$column_name'";
        $result_check_column = mysqli_query($conn, $sql_check_column);

        if (mysqli_num_rows($result_check_column) === 0) {
            // إضافة العمود إذا لم يكن موجودًا
            $sql_add_column = "ALTER TABLE content_types ADD COLUMN $column_name $column_type DEFAULT $column_default";
            mysqli_query($conn, $sql_add_column);
        }
    }
}

// إذا لم يكن الجدول موجودًا، قم بإنشائه
if (!$table_exists) {
    $sql_create_table = "CREATE TABLE IF NOT EXISTS content_types (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        description VARCHAR(255) NOT NULL,
        folder_name VARCHAR(50) NOT NULL,
        icon VARCHAR(50) DEFAULT 'fa-folder',
        sort_order INT(11) DEFAULT 0,
        status TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (mysqli_query($conn, $sql_create_table)) {
        // إدخال البيانات الافتراضية
        $default_types = [
            [1, 'أفلام', 'محتوى الأفلام', 'movies', 'fa-film', 1, 1],
            [2, 'أغاني', 'محتوى الأغاني', 'music', 'fa-music', 2, 1],
            [3, 'برامج كمبيوتر', 'برامج الكمبيوتر', 'software', 'fa-desktop', 3, 1],
            [4, 'تطبيقات موبايل', 'تطبيقات الهاتف المحمول', 'mobile_apps', 'fa-mobile-alt', 4, 1],
            [5, 'إسلاميات', 'محتوى إسلامي', 'islamic', 'fa-mosque', 5, 1],
            [6, 'ألعاب', 'ألعاب إلكترونية', 'games', 'fa-gamepad', 6, 1],
            [7, 'مقالات', 'مقالات متنوعة', 'articles', 'fa-newspaper', 7, 1]
        ];

        $sql_insert = "INSERT INTO content_types (id, name, description, folder_name, icon, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql_insert);

        foreach ($default_types as $type) {
            mysqli_stmt_bind_param($stmt, "issssii", $type[0], $type[1], $type[2], $type[3], $type[4], $type[5], $type[6]);
            mysqli_stmt_execute($stmt);
        }

        $table_exists = true;
    }
}

// معالجة الإجراءات (إضافة، تعديل، حذف)
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// حذف نوع المحتوى
if ($action === 'delete' && $id > 0) {
    // التحقق من عدم وجود محتوى مرتبط بهذا النوع
    $sql_check_content = "SELECT COUNT(*) as count FROM content WHERE content_type_id = ?";
    $stmt = mysqli_prepare($conn, $sql_check_content);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $content_count = mysqli_fetch_assoc($result)['count'];

    if ($content_count > 0) {
        $_SESSION['alert_message'] = 'لا يمكن حذف هذا القسم لأنه يحتوي على محتوى مرتبط به. قم بحذف المحتوى أولاً.';
        $_SESSION['alert_type'] = 'danger';
    } else {
        // التحقق من عدم وجود تصنيفات مرتبطة بهذا النوع
        $sql_check_categories = "SELECT COUNT(*) as count FROM categories WHERE content_type_id = ?";
        $stmt = mysqli_prepare($conn, $sql_check_categories);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $categories_count = mysqli_fetch_assoc($result)['count'];

        if ($categories_count > 0) {
            $_SESSION['alert_message'] = 'لا يمكن حذف هذا القسم لأنه يحتوي على تصنيفات مرتبطة به. قم بحذف التصنيفات أولاً.';
            $_SESSION['alert_type'] = 'danger';
        } else {
            // حذف نوع المحتوى
            $sql_delete = "DELETE FROM content_types WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql_delete);
            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['alert_message'] = 'تم حذف القسم بنجاح';
                $_SESSION['alert_type'] = 'success';
            } else {
                $_SESSION['alert_message'] = 'فشل في حذف القسم: ' . mysqli_error($conn);
                $_SESSION['alert_type'] = 'danger';
            }
        }
    }

    redirect(ADMIN_URL . 'content_types.php');
}

// تغيير حالة نوع المحتوى (تفعيل/تعطيل)
if ($action === 'toggle_status' && $id > 0) {
    $sql_toggle = "UPDATE content_types SET status = 1 - status WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql_toggle);
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم تغيير حالة القسم بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في تغيير حالة القسم: ' . mysqli_error($conn);
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'content_types.php');
}

// معالجة نموذج إضافة/تعديل نوع المحتوى
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name']);
    $description = cleanInput($_POST['description']);
    $folder_name = cleanInput($_POST['folder_name']);
    $icon = cleanInput($_POST['icon']);
    $sort_order = (int)$_POST['sort_order'];
    $status = isset($_POST['status']) ? 1 : 0;
    $edit_id = (int)$_POST['edit_id'];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($name)) {
        $errors[] = 'اسم القسم مطلوب';
    }

    if (empty($description)) {
        $errors[] = 'وصف القسم مطلوب';
    }

    if (empty($folder_name)) {
        $errors[] = 'اسم المجلد مطلوب';
    } elseif (!preg_match('/^[a-z0-9_]+$/', $folder_name)) {
        $errors[] = 'اسم المجلد يجب أن يحتوي على أحرف إنجليزية صغيرة وأرقام وشرطة سفلية فقط';
    }

    // التحقق من عدم تكرار اسم القسم أو اسم المجلد
    $sql_check = "SELECT id FROM content_types WHERE (name = ? OR folder_name = ?) AND id != ?";
    $stmt = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt, "ssi", $name, $folder_name, $edit_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = 'اسم القسم أو اسم المجلد موجود بالفعل';
    }

    // إذا لم تكن هناك أخطاء، قم بإضافة/تعديل نوع المحتوى
    if (empty($errors)) {
        if ($edit_id > 0) {
            // تعديل نوع المحتوى
            $sql = "UPDATE content_types SET name = ?, description = ?, folder_name = ?, icon = ?, sort_order = ?, status = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssiis", $name, $description, $folder_name, $icon, $sort_order, $status, $edit_id);
        } else {
            // إضافة نوع محتوى جديد
            $sql = "INSERT INTO content_types (name, description, folder_name, icon, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssii", $name, $description, $folder_name, $icon, $sort_order, $status);
        }

        if (mysqli_stmt_execute($stmt)) {
            // إنشاء مجلد التحميل إذا لم يكن موجودًا
            $upload_dir = UPLOADS_PATH . $folder_name;
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    $_SESSION['alert_message'] = 'تم حفظ القسم بنجاح ولكن فشل في إنشاء مجلد التحميل';
                    $_SESSION['alert_type'] = 'warning';
                } else {
                    $_SESSION['alert_message'] = 'تم ' . ($edit_id > 0 ? 'تعديل' : 'إضافة') . ' القسم بنجاح';
                    $_SESSION['alert_type'] = 'success';
                }
            } else {
                $_SESSION['alert_message'] = 'تم ' . ($edit_id > 0 ? 'تعديل' : 'إضافة') . ' القسم بنجاح';
                $_SESSION['alert_type'] = 'success';
            }

            redirect(ADMIN_URL . 'content_types.php');
        } else {
            $errors[] = 'فشل في حفظ القسم: ' . mysqli_error($conn);
        }
    }
}

// الحصول على بيانات نوع المحتوى للتعديل
$content_type = null;
if ($action === 'edit' && $id > 0) {
    $sql = "SELECT * FROM content_types WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $content_type = mysqli_fetch_assoc($result);
    } else {
        $_SESSION['alert_message'] = 'القسم غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content_types.php');
    }
}

// التحقق من وجود عمود sort_order في جدول content_types
$sql_check_column = "SHOW COLUMNS FROM content_types LIKE 'sort_order'";
$result_check_column = mysqli_query($conn, $sql_check_column);
$has_sort_order = mysqli_num_rows($result_check_column) > 0;

// الحصول على قائمة أنواع المحتوى
if ($has_sort_order) {
    $sql = "SELECT * FROM content_types ORDER BY sort_order ASC, name ASC";
} else {
    $sql = "SELECT * FROM content_types ORDER BY name ASC";
}
$result = mysqli_query($conn, $sql);
$content_types = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $content_types[] = $row;
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">إدارة أقسام الموقع</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <?php if ($can_add): ?>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addEditModal">
                <i class="fas fa-plus"></i> إضافة قسم جديد
            </button>
        <?php endif; ?>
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

<!-- جدول أنواع المحتوى -->
<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">أقسام الموقع</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>الوصف</th>
                        <th>اسم المجلد</th>
                        <th>الأيقونة</th>
                        <th>الترتيب</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($content_types)): ?>
                        <tr>
                            <td colspan="8" class="text-center">لا توجد أقسام حتى الآن</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($content_types as $type): ?>
                            <tr>
                                <td><?php echo $type['id']; ?></td>
                                <td><?php echo $type['name']; ?></td>
                                <td><?php echo truncateText($type['description'], 50); ?></td>
                                <td><?php echo $type['folder_name']; ?></td>
                                <td><i class="fas <?php echo $type['icon']; ?>"></i> <?php echo $type['icon']; ?></td>
                                <td><?php echo $type['sort_order']; ?></td>
                                <td>
                                    <?php if ($type['status'] == 1): ?>
                                        <span class="badge bg-success">مفعل</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">معطل</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($can_edit): ?>
                                        <a href="<?php echo ADMIN_URL; ?>content_types.php?action=edit&id=<?php echo $type['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($can_edit): ?>
                                        <a href="<?php echo ADMIN_URL; ?>content_types.php?action=toggle_status&id=<?php echo $type['id']; ?>" class="btn btn-sm <?php echo $type['status'] == 1 ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $type['status'] == 1 ? 'تعطيل' : 'تفعيل'; ?>">
                                            <i class="fas <?php echo $type['status'] == 1 ? 'fa-times' : 'fa-check'; ?>"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($can_delete): ?>
                                        <a href="<?php echo ADMIN_URL; ?>content_types.php?action=delete&id=<?php echo $type['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من حذف هذا القسم؟');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- نموذج إضافة/تعديل نوع المحتوى -->
<div class="modal fade" id="addEditModal" tabindex="-1" aria-labelledby="addEditModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="addEditModalLabel"><?php echo $content_type ? 'تعديل قسم' : 'إضافة قسم جديد'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" value="<?php echo $content_type ? $content_type['id'] : 0; ?>">

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">اسم القسم <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo $content_type ? $content_type['name'] : ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="folder_name" class="form-label">اسم المجلد <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="folder_name" name="folder_name" value="<?php echo $content_type ? $content_type['folder_name'] : ''; ?>" required pattern="[a-z0-9_]+" title="أحرف إنجليزية صغيرة وأرقام وشرطة سفلية فقط">
                            <small class="text-muted">أحرف إنجليزية صغيرة وأرقام وشرطة سفلية فقط</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">وصف القسم <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" rows="3" required><?php echo $content_type ? $content_type['description'] : ''; ?></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="icon" class="form-label">الأيقونة</label>
                            <input type="text" class="form-control" id="icon" name="icon" value="<?php echo $content_type ? $content_type['icon'] : 'fa-folder'; ?>">
                            <small class="text-muted">اسم الأيقونة من Font Awesome (مثال: fa-film, fa-music)</small>
                        </div>
                        <div class="col-md-6">
                            <label for="sort_order" class="form-label">الترتيب</label>
                            <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?php echo $content_type ? $content_type['sort_order'] : 0; ?>" min="0">
                        </div>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="status" name="status" <?php echo (!$content_type || $content_type['status'] == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="status">مفعل</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($action === 'edit' && $content_type): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var modal = new bootstrap.Modal(document.getElementById('addEditModal'));
            modal.show();
        });
    </script>
<?php endif; ?>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
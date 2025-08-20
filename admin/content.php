<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة المحتوى';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('content_view')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد الإجراء المطلوب
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// معالجة حذف المحتوى
if ($action === 'delete' && isset($_GET['id'])) {
    // التحقق من صلاحية حذف المحتوى
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('content_delete')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لحذف المحتوى';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content.php');
    }

    $content_id = (int)$_GET['id'];

    // التحقق من وجود المحتوى
    $sql = "SELECT * FROM content WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $content_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'المحتوى غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content.php');
    }

    $content = mysqli_fetch_assoc($result);

    // حذف المحتوى
    $sql = "DELETE FROM content WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $content_id);

    if (mysqli_stmt_execute($stmt)) {
        // حذف تصنيفات المحتوى
        $sql = "DELETE FROM content_categories WHERE content_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);

        // حذف تعليقات المحتوى
        $sql = "DELETE FROM comments WHERE content_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);

        // حذف الملفات المرتبطة بالمحتوى
        if (!empty($content['thumbnail'])) {
            $thumbnail_path = '../uploads/' . getContentUploadPath($content['content_type_id']) . '/' . $content['thumbnail'];
            if (file_exists($thumbnail_path)) {
                unlink($thumbnail_path);
            }
        }

        if (!empty($content['file_name'])) {
            $file_path = '../uploads/' . getContentUploadPath($content['content_type_id']) . '/' . $content['file_name'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        $_SESSION['alert_message'] = 'تم حذف المحتوى بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف المحتوى';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'content.php');
}

// معالجة تغيير حالة المحتوى (نشر/إلغاء نشر)
if ($action === 'toggle_status' && isset($_GET['id'])) {
    // التحقق من صلاحية نشر/إلغاء نشر المحتوى
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('content_publish')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لنشر/إلغاء نشر المحتوى';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content.php');
    }

    $content_id = (int)$_GET['id'];

    // الحصول على الحالة الحالية
    $sql = "SELECT status FROM content WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $content_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'المحتوى غير موجود';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content.php');
    }

    $content = mysqli_fetch_assoc($result);

    // تغيير الحالة
    $new_status = $content['status'] == 1 ? 0 : 1;
    $sql = "UPDATE content SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $new_status, $content_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم تغيير حالة المحتوى بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في تغيير حالة المحتوى';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'content.php');
}

// معالجة إضافة أو تعديل المحتوى
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $content_id = isset($_POST['content_id']) ? (int)$_POST['content_id'] : 0;
    $title = cleanInput($_POST['title']);
    $description = cleanInput($_POST['description']);
    $content_type_id = (int)$_POST['content_type_id'];
    $status = isset($_POST['status']) ? 1 : 0;
    $categories = isset($_POST['categories']) ? $_POST['categories'] : [];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($title)) {
        $errors[] = 'عنوان المحتوى مطلوب';
    }

    if (empty($description)) {
        $errors[] = 'وصف المحتوى مطلوب';
    }

    if ($content_type_id <= 0) {
        $errors[] = 'نوع المحتوى مطلوب';
    }

    // الحصول على مسار التحميل
    $upload_path = getContentUploadPath($content_type_id);

    // التحقق من وجود مجلد التحميل
    $upload_dir = '../uploads/' . $upload_path;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // معالجة تحميل الصورة المصغرة
    $thumbnail = '';
    if ($action === 'edit' && $content_id > 0) {
        // الحصول على الصورة المصغرة الحالية
        $sql = "SELECT thumbnail FROM content WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $current_content = mysqli_fetch_assoc($result);
        $thumbnail = $current_content['thumbnail'];
    }

    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $thumbnail_tmp = $_FILES['thumbnail']['tmp_name'];
        $thumbnail_name = $_FILES['thumbnail']['name'];
        $thumbnail_ext = pathinfo($thumbnail_name, PATHINFO_EXTENSION);
        $thumbnail = uniqid() . '.' . $thumbnail_ext;
        $thumbnail_path = $upload_dir . '/' . $thumbnail;

        // التحقق من نوع الملف
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array(strtolower($thumbnail_ext), $allowed_extensions)) {
            $errors[] = 'نوع ملف الصورة المصغرة غير مسموح به. الأنواع المسموح بها: ' . implode(', ', $allowed_extensions);
        } else {
            // نقل الملف
            if (!move_uploaded_file($thumbnail_tmp, $thumbnail_path)) {
                $errors[] = 'فشل في تحميل الصورة المصغرة';
            } else {
                // حذف الصورة القديمة إذا كانت موجودة
                if ($action === 'edit' && !empty($current_content['thumbnail'])) {
                    $old_thumbnail_path = $upload_dir . '/' . $current_content['thumbnail'];
                    if (file_exists($old_thumbnail_path)) {
                        unlink($old_thumbnail_path);
                    }
                }
            }
        }
    }

    // معالجة تحميل الملف
    $file_name = '';
    if ($action === 'edit' && $content_id > 0) {
        // الحصول على الملف الحالي
        $sql = "SELECT file_name FROM content WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $current_content = mysqli_fetch_assoc($result);
        $file_name = $current_content['file_name'];
    }

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['file']['tmp_name'];
        $file_original_name = $_FILES['file']['name'];
        $file_ext = pathinfo($file_original_name, PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_ext;
        $file_path = $upload_dir . '/' . $file_name;

        // نقل الملف
        if (!move_uploaded_file($file_tmp, $file_path)) {
            $errors[] = 'فشل في تحميل الملف';
        } else {
            // حذف الملف القديم إذا كان موجودًا
            if ($action === 'edit' && !empty($current_content['file_name'])) {
                $old_file_path = $upload_dir . '/' . $current_content['file_name'];
                if (file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
            }
        }
    }

    // إذا لم تكن هناك أخطاء، قم بإضافة أو تعديل المحتوى
    if (empty($errors)) {
        if ($action === 'add') {
            // إضافة محتوى جديد
            $sql = "INSERT INTO content (title, description, content_type_id, thumbnail, file_name, user_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            $user_id = $_SESSION['user_id'];
            mysqli_stmt_bind_param($stmt, "ssissii", $title, $description, $content_type_id, $thumbnail, $file_name, $user_id, $status);

            if (mysqli_stmt_execute($stmt)) {
                $content_id = mysqli_insert_id($conn);

                // إضافة تصنيفات المحتوى
                if (!empty($categories)) {
                    $sql = "INSERT INTO content_categories (content_id, category_id) VALUES (?, ?)";
                    $stmt = mysqli_prepare($conn, $sql);

                    foreach ($categories as $category_id) {
                        mysqli_stmt_bind_param($stmt, "ii", $content_id, $category_id);
                        mysqli_stmt_execute($stmt);
                    }
                }

                $_SESSION['alert_message'] = 'تم إضافة المحتوى بنجاح';
                $_SESSION['alert_type'] = 'success';
                redirect(ADMIN_URL . 'content.php');
            } else {
                $errors[] = 'فشل في إضافة المحتوى: ' . mysqli_error($conn);
            }
        } else {
            // تعديل محتوى موجود
            $sql = "UPDATE content SET title = ?, description = ?, content_type_id = ?, status = ?";

            // إضافة الصورة المصغرة والملف إذا تم تحميلهما
            if (!empty($thumbnail)) {
                $sql .= ", thumbnail = ?";
            }

            if (!empty($file_name)) {
                $sql .= ", file_name = ?";
            }

            $sql .= " WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);

            if (!empty($thumbnail) && !empty($file_name)) {
                mysqli_stmt_bind_param($stmt, "ssiissi", $title, $description, $content_type_id, $status, $thumbnail, $file_name, $content_id);
            } elseif (!empty($thumbnail)) {
                mysqli_stmt_bind_param($stmt, "ssiisi", $title, $description, $content_type_id, $status, $thumbnail, $content_id);
            } elseif (!empty($file_name)) {
                mysqli_stmt_bind_param($stmt, "ssiisi", $title, $description, $content_type_id, $status, $file_name, $content_id);
            } else {
                mysqli_stmt_bind_param($stmt, "ssiii", $title, $description, $content_type_id, $status, $content_id);
            }

            if (mysqli_stmt_execute($stmt)) {
                // حذف تصنيفات المحتوى الحالية
                $sql = "DELETE FROM content_categories WHERE content_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $content_id);
                mysqli_stmt_execute($stmt);

                // إضافة تصنيفات المحتوى الجديدة
                if (!empty($categories)) {
                    $sql = "INSERT INTO content_categories (content_id, category_id) VALUES (?, ?)";
                    $stmt = mysqli_prepare($conn, $sql);

                    foreach ($categories as $category_id) {
                        mysqli_stmt_bind_param($stmt, "ii", $content_id, $category_id);
                        mysqli_stmt_execute($stmt);
                    }
                }

                $_SESSION['alert_message'] = 'تم تعديل المحتوى بنجاح';
                $_SESSION['alert_type'] = 'success';
                redirect(ADMIN_URL . 'content.php');
            } else {
                $errors[] = 'فشل في تعديل المحتوى: ' . mysqli_error($conn);
            }
        }
    }
}

// عرض قائمة المحتويات
if ($action === 'list') {
    // إعداد الاستعلام
    $sql = "SELECT c.*, ct.name as content_type_name, u.username 
           FROM content c 
           JOIN content_types ct ON c.content_type_id = ct.id 
           JOIN users u ON c.user_id = u.id";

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
        <h1 class="h2">إدارة المحتوى</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <?php if (!$has_content_types && $_SESSION['user_type'] == USER_ADMIN): ?>
                <div class="alert alert-warning mb-0 me-2">
                    لا توجد أقسام في الموقع. <a href="<?php echo ADMIN_URL; ?>content_types.php" class="alert-link">إضافة قسم جديد</a>
                </div>
            <?php endif; ?>
            <a href="<?php echo ADMIN_URL; ?>content.php?action=add" class="btn btn-sm btn-primary" <?php echo !$has_content_types ? 'disabled' : ''; ?>>
                <i class="fas fa-plus"></i> إضافة محتوى جديد
            </a>
        </div>
    </div>

    <div class="mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">تصفية المحتوى</h5>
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

    <div class="table-responsive content-table">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>الصورة</th>
                    <th>العنوان</th>
                    <th>النوع</th>
                    <th>المستخدم</th>
                    <th>المشاهدات</th>
                    <th>التحميلات</th>
                    <th>الحالة</th>
                    <th>تاريخ الإنشاء</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($content = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo $content['id']; ?></td>
                            <td>
                                <?php if (!empty($content['thumbnail'])): ?>
                                    <?php $thumbnail_url = BASE_URL . 'uploads/' . getContentUploadPath($content['content_type_id']) . '/' . $content['thumbnail']; ?>
                                    <img src="<?php echo $thumbnail_url; ?>" alt="<?php echo $content['title']; ?>" class="thumbnail-preview">
                                <?php else: ?>
                                    <img src="<?php echo BASE_URL; ?>assets/images/default-thumbnail.jpg" alt="Default Thumbnail" class="thumbnail-preview">
                                <?php endif; ?>
                            </td>
                            <td><?php echo $content['title']; ?></td>
                            <td><?php echo $content['content_type_name']; ?></td>
                            <td><?php echo $content['username']; ?></td>
                            <td><?php echo $content['views']; ?></td>
                            <td><?php echo $content['downloads']; ?></td>
                            <td>
                                <?php if ($content['status'] == 1): ?>
                                    <span class="badge bg-success">منشور</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">غير منشور</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatDate($content['created_at']); ?></td>
                            <td>
                                <a href="<?php echo ADMIN_URL; ?>content.php?action=edit&id=<?php echo $content['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>content.php?action=toggle_status&id=<?php echo $content['id']; ?>" class="btn btn-sm <?php echo $content['status'] == 1 ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $content['status'] == 1 ? 'إلغاء النشر' : 'نشر'; ?>">
                                    <i class="fas <?php echo $content['status'] == 1 ? 'fa-ban' : 'fa-check'; ?>"></i>
                                </a>
                                <a href="<?php echo ADMIN_URL; ?>content.php?action=delete&id=<?php echo $content['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا المحتوى؟')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $content['id']; ?>" class="btn btn-sm btn-info" title="عرض" target="_blank">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center">لا يوجد محتوى حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('apply-filter').addEventListener('click', function() {
                var contentTypeId = document.getElementById('content-type-filter').value;
                var url = '<?php echo ADMIN_URL; ?>content.php';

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
    if ($action === 'add' && $_SESSION['user_type'] != USER_ADMIN && !hasPermission('content_add')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لإضافة محتوى جديد';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content.php');
    }

    if ($action === 'edit' && $_SESSION['user_type'] != USER_ADMIN && !hasPermission('content_edit')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لتعديل المحتوى';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'content.php');
    }

    // إضافة أو تعديل محتوى
    $content_id = 0;
    $title = '';
    $description = '';
    $content_type_id = 0;
    $status = 1;
    $selected_categories = [];

    if ($action === 'edit' && isset($_GET['id'])) {
        $content_id = (int)$_GET['id'];

        // الحصول على بيانات المحتوى
        $sql = "SELECT * FROM content WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            $_SESSION['alert_message'] = 'المحتوى غير موجود';
            $_SESSION['alert_type'] = 'danger';
            redirect(ADMIN_URL . 'content.php');
        }

        $content = mysqli_fetch_assoc($result);
        $title = $content['title'];
        $description = $content['description'];
        $content_type_id = $content['content_type_id'];
        $status = $content['status'];

        // الحصول على تصنيفات المحتوى
        $sql = "SELECT category_id FROM content_categories WHERE content_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);
        $categories_result = mysqli_stmt_get_result($stmt);

        while ($category = mysqli_fetch_assoc($categories_result)) {
            $selected_categories[] = $category['category_id'];
        }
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

    // الحصول على التصنيفات
    $sql_categories = "SELECT * FROM categories WHERE content_type_id = ? ORDER BY name";
    $stmt = mysqli_prepare($conn, $sql_categories);
    mysqli_stmt_bind_param($stmt, "i", $content_type_id);
    mysqli_stmt_execute($stmt);
    $categories_result = mysqli_stmt_get_result($stmt);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?php echo $action === 'add' ? 'إضافة محتوى جديد' : 'تعديل المحتوى'; ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>content.php" class="btn btn-sm btn-secondary">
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
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="content_id" value="<?php echo $content_id; ?>">

                        <div class="mb-3">
                            <label for="title" class="form-label">عنوان المحتوى</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo $title; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">وصف المحتوى</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required><?php echo $description; ?></textarea>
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

                        <div class="mb-3">
                            <label for="categories" class="form-label">التصنيفات</label>
                            <select class="form-select" id="categories" name="categories[]" multiple>
                                <?php if ($content_type_id > 0 && mysqli_num_rows($categories_result) > 0): ?>
                                    <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo in_array($category['id'], $selected_categories) ? 'selected' : ''; ?>>
                                            <?php echo $category['name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="">اختر نوع المحتوى أولاً</option>
                                <?php endif; ?>
                            </select>
                            <div class="form-text">اضغط على Ctrl (أو Command على Mac) للاختيار المتعدد.</div>
                        </div>

                        <div class="mb-3">
                            <label for="thumbnail" class="form-label">الصورة المصغرة</label>
                            <input type="file" class="form-control" id="thumbnail" name="thumbnail" accept="image/*">
                            <?php if ($action === 'edit' && !empty($content['thumbnail'])): ?>
                                <div class="mt-2">
                                    <img src="<?php echo BASE_URL . 'uploads/' . getContentUploadPath($content_type_id) . '/' . $content['thumbnail']; ?>" alt="Current Thumbnail" style="max-width: 200px; max-height: 200px;">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="file" class="form-label">ملف المحتوى</label>
                            <input type="file" class="form-control" id="file" name="file">
                            <?php if ($action === 'edit' && !empty($content['file_name'])): ?>
                                <div class="form-text">
                                    الملف الحالي: <a href="<?php echo BASE_URL . 'uploads/' . getContentUploadPath($content_type_id) . '/' . $content['file_name']; ?>" target="_blank"><?php echo $content['file_name']; ?></a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="status" name="status" <?php echo $status == 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="status">نشر المحتوى</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'add' ? 'إضافة المحتوى' : 'تعديل المحتوى'; ?>
                            </button>
                            <a href="<?php echo ADMIN_URL; ?>content.php" class="btn btn-secondary">إلغاء</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">تعليمات</h5>
                </div>
                <div class="card-body">
                    <p><strong>عنوان المحتوى:</strong> يجب أن يكون وصفيًا وجذابًا.</p>
                    <p><strong>وصف المحتوى:</strong> اكتب وصفًا تفصيليًا للمحتوى.</p>
                    <p><strong>نوع المحتوى:</strong> اختر النوع المناسب للمحتوى.</p>
                    <p><strong>التصنيفات:</strong> اختر تصنيفًا واحدًا أو أكثر للمحتوى.</p>
                    <p><strong>الصورة المصغرة:</strong> يفضل أن تكون بأبعاد 16:9 وبدقة عالية.</p>
                    <p><strong>ملف المحتوى:</strong> يمكنك تحميل الملف المرتبط بالمحتوى (اختياري).</p>
                    <p><strong>نشر المحتوى:</strong> إذا كنت تريد نشر المحتوى مباشرة، قم بتحديد هذا الخيار.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // تحديث التصنيفات عند تغيير نوع المحتوى
            document.getElementById('content_type_id').addEventListener('change', function() {
                var contentTypeId = this.value;
                var categoriesSelect = document.getElementById('categories');

                // تفريغ قائمة التصنيفات
                categoriesSelect.innerHTML = '';

                if (contentTypeId) {
                    // الحصول على التصنيفات المرتبطة بنوع المحتوى
                    fetch('<?php echo BASE_URL; ?>includes/ajax_handlers.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'action=get_categories&content_type_id=' + contentTypeId
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success && data.categories && data.categories.length > 0) {
                                data.categories.forEach(function(category) {
                                    var option = document.createElement('option');
                                    option.value = category.id;
                                    option.textContent = category.name;
                                    categoriesSelect.appendChild(option);
                                });
                            } else {
                                var option = document.createElement('option');
                                option.value = '';
                                option.textContent = 'لا توجد تصنيفات لهذا النوع';
                                categoriesSelect.appendChild(option);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            var option = document.createElement('option');
                            option.value = '';
                            option.textContent = 'حدث خطأ أثناء تحميل التصنيفات';
                            categoriesSelect.appendChild(option);
                        });
                } else {
                    var option = document.createElement('option');
                    option.value = '';
                    option.textContent = 'اختر نوع المحتوى أولاً';
                    categoriesSelect.appendChild(option);
                }
            });
        });
    </script>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
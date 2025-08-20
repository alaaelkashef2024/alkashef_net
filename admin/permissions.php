<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة الصلاحيات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('user_edit')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد المستخدم المطلوب
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// التحقق من وجود المستخدم
if ($user_id > 0) {
    $sql = "SELECT * FROM users WHERE id = ? AND user_type = ?";
    $stmt = mysqli_prepare($conn, $sql);
    $user_type = USER_MODERATOR; // فقط المشرفين يمكن تعديل صلاحياتهم
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_type);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        $_SESSION['alert_message'] = 'المستخدم غير موجود أو ليس مشرفًا';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    $user = mysqli_fetch_assoc($result);
}

// الحصول على قائمة الصلاحيات المتاحة مع تصنيفها
$permissions_categories = [
    'المستخدمين' => [
        'user_view' => 'عرض المستخدمين',
        'user_add' => 'إضافة مستخدم جديد',
        'user_edit' => 'تعديل بيانات المستخدمين',
        'user_delete' => 'حذف المستخدمين',
        'user_disable' => 'تعطيل/تفعيل المستخدمين'
    ],
    'المحتوى' => [
        'content_view' => 'عرض المحتوى',
        'content_add' => 'إضافة محتوى جديد',
        'content_edit' => 'تعديل المحتوى',
        'content_delete' => 'حذف المحتوى',
        'content_publish' => 'نشر/إلغاء نشر المحتوى'
    ],
    'التعليقات' => [
        'comment_view' => 'عرض التعليقات',
        'comment_approve' => 'الموافقة على التعليقات',
        'comment_edit' => 'تعديل التعليقات',
        'comment_delete' => 'حذف التعليقات'
    ],
    'الأقسام' => [
        'category_view' => 'عرض الأقسام',
        'category_add' => 'إضافة قسم جديد',
        'category_edit' => 'تعديل الأقسام',
        'category_delete' => 'حذف الأقسام'
    ],
    'الإعدادات' => [
        'settings_view' => 'عرض الإعدادات',
        'settings_edit' => 'تعديل الإعدادات'
    ],
    'الصيانة' => [
        'maintenance_view' => 'عرض وضع الصيانة',
        'maintenance_edit' => 'تعديل وضع الصيانة'
    ],
    'الملفات' => [
        'file_view' => 'عرض الملفات',
        'file_upload' => 'رفع ملفات جديدة',
        'file_delete' => 'حذف الملفات'
    ]
];

// تسطيح مصفوفة الصلاحيات للاستخدام في التحقق
$permissions = [];
foreach ($permissions_categories as $category => $perms) {
    foreach ($perms as $key => $value) {
        $permissions[$key] = $value;
    }
}

// معالجة تحديث الصلاحيات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id > 0) {
    // حذف الصلاحيات الحالية
    $sql = "DELETE FROM user_permissions WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    // إضافة الصلاحيات الجديدة
    if (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
        $sql = "INSERT INTO user_permissions (user_id, permission_name) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql);

        foreach ($_POST['permissions'] as $permission) {
            if (array_key_exists($permission, $permissions)) {
                mysqli_stmt_bind_param($stmt, "is", $user_id, $permission);
                mysqli_stmt_execute($stmt);
            }
        }
    }

    $_SESSION['alert_message'] = 'تم تحديث الصلاحيات بنجاح';
    $_SESSION['alert_type'] = 'success';
    redirect(ADMIN_URL . 'permissions.php?user_id=' . $user_id);
}

// الحصول على صلاحيات المستخدم الحالية
$user_permissions = [];
if ($user_id > 0) {
    $sql = "SELECT permission_name FROM user_permissions WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $user_permissions[] = $row['permission_name'];
    }
}

// الحصول على قائمة المشرفين
$sql = "SELECT id, username, full_name FROM users WHERE user_type = ? ORDER BY id";
$stmt = mysqli_prepare($conn, $sql);
$user_type = USER_MODERATOR;
mysqli_stmt_bind_param($stmt, "i", $user_type);
mysqli_stmt_execute($stmt);
$moderators_result = mysqli_stmt_get_result($stmt);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">إدارة الصلاحيات</h1>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">المشرفين</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (mysqli_num_rows($moderators_result) > 0): ?>
                        <?php while ($moderator = mysqli_fetch_assoc($moderators_result)): ?>
                            <a href="<?php echo ADMIN_URL; ?>permissions.php?user_id=<?php echo $moderator['id']; ?>" class="list-group-item list-group-item-action <?php echo ($user_id == $moderator['id']) ? 'active' : ''; ?>">
                                <?php echo $moderator['full_name']; ?> (<?php echo $moderator['username']; ?>)
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="list-group-item">
                            <p class="mb-0">لا يوجد مشرفين حتى الآن.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <?php if ($user_id > 0): ?>
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">صلاحيات المشرف: <?php echo $user['full_name']; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="toggle-all-permissions">
                                <label class="form-check-label" for="toggle-all-permissions">
                                    <strong>تحديد/إلغاء تحديد الكل</strong>
                                </label>
                            </div>
                        </div>

                        <hr>

                        <?php foreach ($permissions_categories as $category => $category_permissions): ?>
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <div class="form-check">
                                        <input class="form-check-input category-checkbox" type="checkbox" id="category_<?php echo md5($category); ?>">
                                        <label class="form-check-label" for="category_<?php echo md5($category); ?>">
                                            <strong><?php echo $category; ?></strong>
                                        </label>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($category_permissions as $permission_name => $permission_label): ?>
                                            <div class="col-md-6 mb-2">
                                                <div class="form-check">
                                                    <input class="form-check-input permission-checkbox" type="checkbox" id="<?php echo $permission_name; ?>" name="permissions[]" value="<?php echo $permission_name; ?>" <?php echo in_array($permission_name, $user_permissions) ? 'checked' : ''; ?> data-category="<?php echo md5($category); ?>">
                                                    <label class="form-check-label" for="<?php echo $permission_name; ?>">
                                                        <?php echo $permission_label; ?>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">حفظ الصلاحيات</button>
                </div>
                </form>
            </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <p class="mb-0">يرجى اختيار مشرف من القائمة لإدارة صلاحياته.</p>
    </div>
<?php endif; ?>
</div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // تحديد/إلغاء تحديد جميع الصلاحيات
        const toggleAllCheckbox = document.getElementById('toggle-all-permissions');
        const permissionCheckboxes = document.querySelectorAll('.permission-checkbox');
        const categoryCheckboxes = document.querySelectorAll('.category-checkbox');

        if (toggleAllCheckbox) {
            toggleAllCheckbox.addEventListener('change', function() {
                const isChecked = this.checked;

                // تحديث جميع خانات الاختيار للصلاحيات
                permissionCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = isChecked;
                });

                // تحديث جميع خانات الاختيار للفئات
                categoryCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = isChecked;
                });
            });
        }

        // تحديد/إلغاء تحديد صلاحيات الفئة
        categoryCheckboxes.forEach(function(categoryCheckbox) {
            categoryCheckbox.addEventListener('change', function() {
                const isChecked = this.checked;
                const categoryId = this.id.replace('category_', '');

                // تحديث جميع خانات الاختيار للصلاحيات في هذه الفئة
                document.querySelectorAll(`.permission-checkbox[data-category="${categoryId}"]`).forEach(function(checkbox) {
                    checkbox.checked = isChecked;
                });

                // التحقق من حالة "تحديد الكل"
                updateToggleAllCheckbox();
            });
        });

        // تحديث حالة خانة اختيار الفئة عند تغيير صلاحيات فردية
        permissionCheckboxes.forEach(function(permissionCheckbox) {
            permissionCheckbox.addEventListener('change', function() {
                const categoryId = this.getAttribute('data-category');
                updateCategoryCheckbox(categoryId);
                updateToggleAllCheckbox();
            });
        });

        // تحديث حالة خانات اختيار الفئات عند تحميل الصفحة
        categoryCheckboxes.forEach(function(categoryCheckbox) {
            const categoryId = categoryCheckbox.id.replace('category_', '');
            updateCategoryCheckbox(categoryId);
        });

        // تحديث حالة "تحديد الكل" عند تحميل الصفحة
        updateToggleAllCheckbox();

        // دالة لتحديث حالة خانة اختيار الفئة
        function updateCategoryCheckbox(categoryId) {
            const categoryCheckbox = document.getElementById(`category_${categoryId}`);
            const permissionCheckboxes = document.querySelectorAll(`.permission-checkbox[data-category="${categoryId}"]`);

            let allChecked = true;
            let allUnchecked = true;

            permissionCheckboxes.forEach(function(checkbox) {
                if (checkbox.checked) {
                    allUnchecked = false;
                } else {
                    allChecked = false;
                }
            });

            if (categoryCheckbox) {
                if (allChecked) {
                    categoryCheckbox.checked = true;
                    categoryCheckbox.indeterminate = false;
                } else if (allUnchecked) {
                    categoryCheckbox.checked = false;
                    categoryCheckbox.indeterminate = false;
                } else {
                    categoryCheckbox.indeterminate = true;
                }
            }
        }

        // دالة لتحديث حالة خانة اختيار "تحديد الكل"
        function updateToggleAllCheckbox() {
            if (toggleAllCheckbox) {
                let allChecked = true;
                let allUnchecked = true;

                permissionCheckboxes.forEach(function(checkbox) {
                    if (checkbox.checked) {
                        allUnchecked = false;
                    } else {
                        allChecked = false;
                    }
                });

                if (allChecked) {
                    toggleAllCheckbox.checked = true;
                    toggleAllCheckbox.indeterminate = false;
                } else if (allUnchecked) {
                    toggleAllCheckbox.checked = false;
                    toggleAllCheckbox.indeterminate = false;
                } else {
                    toggleAllCheckbox.indeterminate = true;
                }
            }
        }
    });
</script>
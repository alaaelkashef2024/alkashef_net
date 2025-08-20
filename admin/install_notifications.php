<?php
// تعيين عنوان الصفحة
$page_title = 'تثبيت نظام الرسائل والإشعارات';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// قراءة ملف SQL لإنشاء جدول الصلاحيات
$permissions_sql_file = file_get_contents(__DIR__ . '/sql/create_permissions_table.sql');
// تقسيم الاستعلامات بناءً على الفاصل المنقوط وعلامة السطر الجديد
$permissions_sql_statements = preg_split('/;\s*[\r\n]+/', $permissions_sql_file);

// قراءة ملف SQL لإنشاء جدول قائمة لوحة التحكم
$admin_menu_sql_file = file_get_contents(__DIR__ . '/sql/create_admin_menu_table.sql');
// تقسيم الاستعلامات بناءً على الفاصل المنقوط وعلامة السطر الجديد
$admin_menu_sql_statements = preg_split('/;\s*[\r\n]+/', $admin_menu_sql_file);

// قراءة ملف SQL لنظام الرسائل والإشعارات
$notifications_sql_file = file_get_contents(__DIR__ . '/sql/notifications_system.sql');
// تقسيم الاستعلامات بناءً على الفاصل المنقوط وعلامة السطر الجديد
$notifications_sql_statements = preg_split('/;\s*[\r\n]+/', $notifications_sql_file);

// دمج الاستعلامات
$sql_statements = array_merge($permissions_sql_statements, $admin_menu_sql_statements, $notifications_sql_statements);

$success = true;
$messages = [];

// تنفيذ الاستعلامات
foreach ($sql_statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        try {
            // تجاهل استعلامات DROP TABLE IF EXISTS لتجنب الأخطاء
            if (strpos($statement, 'DROP TABLE IF EXISTS') === 0) {
                $messages[] = 'تم تجاهل استعلام: ' . $statement;
                continue;
            }

            if (mysqli_query($conn, $statement . ';')) {
                $messages[] = 'تم تنفيذ الاستعلام بنجاح: ' . substr($statement, 0, 50) . '...';
            } else {
                // إذا كان الخطأ هو أن الجدول موجود بالفعل، نتجاهله
                if (strpos(mysqli_error($conn), 'already exists') !== false) {
                    $messages[] = 'الجدول موجود بالفعل: ' . substr($statement, 0, 50) . '...';
                } else {
                    $success = false;
                    $messages[] = 'فشل في تنفيذ الاستعلام: ' . mysqli_error($conn) . ' - ' . substr($statement, 0, 50) . '...';
                }
            }
        } catch (Exception $e) {
            // إذا كان الخطأ هو أن الجدول موجود بالفعل، نتجاهله
            if (strpos($e->getMessage(), 'already exists') !== false) {
                $messages[] = 'الجدول موجود بالفعل: ' . substr($statement, 0, 50) . '...';
            } else {
                $success = false;
                $messages[] = 'خطأ في تنفيذ الاستعلام: ' . $e->getMessage() . ' - ' . substr($statement, 0, 50) . '...';
            }
        }
    }
}

// التحقق من وجود جدول الصلاحيات
$check_table_sql = "SHOW TABLES LIKE 'permissions'";
$check_table_result = mysqli_query($conn, $check_table_sql);

if (mysqli_num_rows($check_table_result) === 0) {
    $messages[] = 'جدول الصلاحيات غير موجود. سيتم إنشاؤه.';
} else {
    // التحقق من وجود عمود permission_key
    $check_column_sql = "SHOW COLUMNS FROM permissions LIKE 'permission_key'";
    $check_column_result = mysqli_query($conn, $check_column_sql);

    if (mysqli_num_rows($check_column_result) === 0) {
        // إضافة عمود permission_key إذا لم يكن موجودًا
        $add_column_sql = "ALTER TABLE permissions ADD COLUMN permission_key VARCHAR(100) NOT NULL AFTER id, ADD UNIQUE KEY permission_key (permission_key)";
        if (mysqli_query($conn, $add_column_sql)) {
            $messages[] = 'تم إضافة عمود permission_key إلى جدول الصلاحيات.';
        } else {
            $success = false;
            $messages[] = 'فشل في إضافة عمود permission_key: ' . mysqli_error($conn);
        }
    }
}

// إضافة صلاحيات للمشرفين
$permissions = [
    'manage_messages' => 'إدارة الرسائل',
    'send_notifications' => 'إرسال الإشعارات',
    'send_messages' => 'إرسال رسائل للمستخدمين'
];

foreach ($permissions as $permission_key => $permission_name) {
    try {
        // التحقق من وجود الصلاحية
        $sql = "SELECT id FROM permissions WHERE permission_key = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $permission_key);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            // إضافة الصلاحية
            $sql = "INSERT INTO permissions (permission_key, permission_name) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ss", $permission_key, $permission_name);

            if (mysqli_stmt_execute($stmt)) {
                $messages[] = 'تم إضافة صلاحية: ' . $permission_name;
            } else {
                $success = false;
                $messages[] = 'فشل في إضافة صلاحية: ' . $permission_name . ' - ' . mysqli_error($conn);
            }
        } else {
            $messages[] = 'الصلاحية موجودة بالفعل: ' . $permission_name;
        }
    } catch (Exception $e) {
        $success = false;
        $messages[] = 'خطأ في إضافة الصلاحية: ' . $permission_name . ' - ' . $e->getMessage();
    }
}

// إضافة روابط القائمة
$menu_items = [
    [
        'title' => 'الرسائل',
        'url' => 'messages.php',
        'icon' => 'fa-envelope',
        'parent_id' => 0,
        'sort_order' => 7
    ],
    [
        'title' => 'إدارة الرسائل',
        'url' => 'manage_messages.php',
        'icon' => 'fa-envelope-open-text',
        'parent_id' => 0,
        'sort_order' => 7.5
    ],
    [
        'title' => 'الإشعارات',
        'url' => 'notifications.php',
        'icon' => 'fa-bell',
        'parent_id' => 0,
        'sort_order' => 8
    ]
];

// التحقق من وجود جدول admin_menu
$check_table_sql = "SHOW TABLES LIKE 'admin_menu'";
$check_table_result = mysqli_query($conn, $check_table_sql);

if (mysqli_num_rows($check_table_result) === 0) {
    $messages[] = 'جدول قائمة لوحة التحكم غير موجود. سيتم إنشاؤه.';
} else {
    $messages[] = 'جدول قائمة لوحة التحكم موجود بالفعل.';
}

foreach ($menu_items as $item) {
    try {
        // التحقق من وجود العنصر
        $sql = "SELECT id FROM admin_menu WHERE url = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $item['url']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            // إضافة العنصر
            $sql = "INSERT INTO admin_menu (title, url, icon, parent_id, sort_order) VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssid", $item['title'], $item['url'], $item['icon'], $item['parent_id'], $item['sort_order']);

            if (mysqli_stmt_execute($stmt)) {
                $messages[] = 'تم إضافة عنصر قائمة: ' . $item['title'];
            } else {
                $success = false;
                $messages[] = 'فشل في إضافة عنصر قائمة: ' . $item['title'] . ' - ' . mysqli_error($conn);
            }
        } else {
            $messages[] = 'عنصر القائمة موجود بالفعل: ' . $item['title'];
        }
    } catch (Exception $e) {
        $success = false;
        $messages[] = 'خطأ في إضافة عنصر القائمة: ' . $item['title'] . ' - ' . $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">تثبيت نظام الرسائل والإشعارات</h1>
</div>

<div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?>">
    <?php echo $success ? 'تم تثبيت نظام الرسائل والإشعارات بنجاح!' : 'حدثت بعض الأخطاء أثناء التثبيت.'; ?>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">تفاصيل التثبيت</h5>
    </div>
    <div class="card-body">
        <ul class="list-group">
            <?php foreach ($messages as $message): ?>
                <li class="list-group-item"><?php echo $message; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="mt-4">
    <a href="<?php echo ADMIN_URL; ?>" class="btn btn-primary">العودة إلى لوحة التحكم</a>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
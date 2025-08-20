<?php
// تضمين ملف الإعدادات
require_once 'config.php';

/**
 * دالة للتحقق من وجود جدول في قاعدة البيانات
 * @param mysqli $conn اتصال قاعدة البيانات
 * @param string $tableName اسم الجدول
 * @return bool
 */
function tableExists($conn, $tableName)
{
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
    return $result && mysqli_num_rows($result) > 0;
}

/**
 * دالة للتحقق من تسجيل دخول المستخدم
 * @return bool
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

/**
 * دالة للحصول على قيمة إعداد معين
 * @param string $key مفتاح الإعداد
 * @param mixed $default القيمة الافتراضية إذا لم يكن الإعداد موجودًا
 * @return mixed
 */
function getSetting($key, $default = '')
{
    global $conn;

    $sql = "SELECT setting_value FROM settings WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        return $row['setting_value'];
    }

    return $default;
}

/**
 * دالة لتحديث قيمة إعداد معين
 * @param string $key مفتاح الإعداد
 * @param mixed $value قيمة الإعداد
 * @return bool
 */
function updateSetting($key, $value)
{
    global $conn;

    $sql = "SELECT id FROM settings WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $key);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        // تحديث الإعداد
        $sql = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $value, $key);
    } else {
        // إضافة إعداد جديد
        $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $key, $value);
    }

    return mysqli_stmt_execute($stmt);
}

/**
 * دالة للتحقق من وضع الصيانة
 * @return bool
 */
function isMaintenanceMode()
{
    $maintenance_mode = getSetting('maintenance_mode', 0);
    $maintenance_end_date = getSetting('maintenance_end_date', '');

    // إذا كان وضع الصيانة مفعل
    if ($maintenance_mode == 1) {
        // التحقق من تاريخ انتهاء الصيانة
        if (!empty($maintenance_end_date) && strtotime($maintenance_end_date) < time()) {
            // تم انتهاء وقت الصيانة، قم بإلغاء تفعيل وضع الصيانة
            updateSetting('maintenance_mode', 0);
            return false;
        }
        return true;
    }

    return false;
}

/**
 * دالة للتحقق من صلاحيات المستخدم
 * @param string $permission_name اسم الصلاحية المطلوبة
 * @return bool
 */
function hasPermission($permission_name)
{
    if (!isLoggedIn()) {
        return false;
    }

    global $conn;
    $user_id = $_SESSION['user_id'];

    // التحقق من المدير (لديه جميع الصلاحيات)
    if ($_SESSION['user_type'] == USER_ADMIN) {
        return true;
    }

    // التحقق من وجود جدول الصلاحيات
    $table_exists = false;
    $sql_check_table = "SHOW TABLES LIKE 'user_permissions'";
    $result_check = mysqli_query($conn, $sql_check_table);
    if (!$result_check || mysqli_num_rows($result_check) === 0) {
        return false;
    }

    // التحقق من صلاحيات المشرف
    $sql = "SELECT * FROM user_permissions WHERE user_id = ? AND permission_name = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "is", $user_id, $permission_name);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_num_rows($result) > 0;
}

/**
 * دالة للتحقق من صلاحيات المستخدم المتعددة (يجب توفر واحدة على الأقل)
 * @param array $permissions قائمة بأسماء الصلاحيات المطلوبة
 * @return bool
 */
function hasAnyPermission($permissions)
{
    if (!is_array($permissions) || empty($permissions)) {
        return false;
    }

    foreach ($permissions as $permission) {
        if (hasPermission($permission)) {
            return true;
        }
    }

    return false;
}

/**
 * دالة للتحقق من صلاحيات المستخدم المتعددة (يجب توفر جميع الصلاحيات)
 * @param array $permissions قائمة بأسماء الصلاحيات المطلوبة
 * @return bool
 */
function hasAllPermissions($permissions)
{
    if (!is_array($permissions) || empty($permissions)) {
        return false;
    }

    foreach ($permissions as $permission) {
        if (!hasPermission($permission)) {
            return false;
        }
    }

    return true;
}

/**
 * دالة للحصول على قائمة صلاحيات المستخدم
 * @param int $user_id معرف المستخدم
 * @return array
 */
function getUserPermissions($user_id)
{
    global $conn;
    $permissions = [];

    // التحقق من وجود جدول الصلاحيات
    $sql_check_table = "SHOW TABLES LIKE 'user_permissions'";
    $result_check = mysqli_query($conn, $sql_check_table);
    if (!$result_check || mysqli_num_rows($result_check) === 0) {
        return $permissions;
    }

    // الحصول على صلاحيات المستخدم
    $sql = "SELECT permission_name FROM user_permissions WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $permissions[] = $row['permission_name'];
    }

    return $permissions;
}

/**
 * دالة لتنظيف المدخلات
 * @param string $data البيانات المراد تنظيفها
 * @return string
 */
function cleanInput($data)
{
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

/**
 * دالة لإنشاء رسالة تنبيه
 * @param string $message نص الرسالة
 * @param string $type نوع الرسالة (success, danger, warning, info)
 * @return string
 */
function createAlert($message, $type = 'info')
{
    return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">
                ' . $message . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
}

/**
 * دالة لتحميل الملفات
 * @param array $file معلومات الملف ($_FILES['file'])
 * @param string $destination مسار الوجهة
 * @param array $allowed_types أنواع الملفات المسموح بها
 * @param int $max_size الحجم الأقصى بالبايت
 * @return array ['status' => bool, 'message' => string, 'filename' => string]
 */
function uploadFile($file, $destination, $allowed_types = [], $max_size = 5242880)
{
    $result = [
        'status' => false,
        'message' => '',
        'filename' => ''
    ];

    // التحقق من وجود خطأ في التحميل
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'حدث خطأ أثناء تحميل الملف.';
        return $result;
    }

    // التحقق من حجم الملف
    if ($file['size'] > $max_size) {
        $result['message'] = 'حجم الملف كبير جدًا. الحد الأقصى هو ' . ($max_size / 1048576) . ' ميجابايت.';
        return $result;
    }

    // التحقق من نوع الملف
    $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowed_types) && !in_array($file_type, $allowed_types)) {
        $result['message'] = 'نوع الملف غير مسموح به. الأنواع المسموح بها: ' . implode(', ', $allowed_types);
        return $result;
    }

    // إنشاء اسم فريد للملف
    $filename = uniqid() . '_' . time() . '.' . $file_type;
    $target_path = $destination . '/' . $filename;

    // محاولة تحميل الملف
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $result['status'] = true;
        $result['message'] = 'تم تحميل الملف بنجاح.';
        $result['filename'] = $filename;
    } else {
        $result['message'] = 'فشل في تحميل الملف.';
    }

    return $result;
}

/**
 * دالة للحصول على اسم نوع المحتوى
 * @param int $content_type_id رقم نوع المحتوى
 * @return string
 */
function getContentTypeName($content_type_id)
{
    switch ($content_type_id) {
        case CONTENT_MOVIES:
            return 'أفلام';
        case CONTENT_MUSIC:
            return 'أغاني';
        case CONTENT_SOFTWARE:
            return 'برامج كمبيوتر';
        case CONTENT_MOBILE_APPS:
            return 'تطبيقات موبايل';
        case CONTENT_ISLAMIC:
            return 'إسلاميات';
        case CONTENT_GAMES:
            return 'ألعاب';
        case CONTENT_ARTICLES:
            return 'مقالات';
        default:
            return 'غير معروف';
    }
}

/**
 * دالة للحصول على مسار تحميل نوع المحتوى
 * @param int $content_type_id رقم نوع المحتوى
 * @return string
 */
function getContentUploadPath($content_type_id)
{
    global $conn;

    // الحصول على اسم المجلد من قاعدة البيانات
    $sql = "SELECT folder_name FROM content_types WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $content_type_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['folder_name'];
    }

    // القيم الافتراضية إذا لم يتم العثور على النوع
    switch ($content_type_id) {
        case CONTENT_MOVIES:
            return 'movies';
        case CONTENT_MUSIC:
            return 'music';
        case CONTENT_SOFTWARE:
            return 'software';
        case CONTENT_MOBILE_APPS:
            return 'mobile';
        case CONTENT_ISLAMIC:
            return 'islamic';
        case CONTENT_GAMES:
            return 'games';
        case CONTENT_ARTICLES:
            return 'articles';
        default:
            return '';
    }
}

/**
 * دالة للحصول على رابط تحميل نوع المحتوى
 * @param int $content_type_id رقم نوع المحتوى
 * @return string
 */
function getContentUploadUrl($content_type_id)
{
    $folder = getContentUploadPath($content_type_id);
    return $folder ? UPLOADS_URL . $folder : UPLOADS_URL;
}

/**
 * دالة لتحويل التاريخ إلى صيغة مقروءة
 * @param string $date التاريخ بصيغة Y-m-d H:i:s
 * @return string
 */
function formatDate($date)
{
    $timestamp = strtotime($date);
    return date('d/m/Y - h:i A', $timestamp);
}

/**
 * دالة لاختصار النص
 * @param string $text النص المراد اختصاره
 * @param int $length الطول المطلوب
 * @return string
 */
function truncateText($text, $length = 100)
{
    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length) . '...';
}

/**
 * دالة لإعادة توجيه المستخدم
 * @param string $url الرابط المراد التوجيه إليه
 */
function redirect($url)
{
    // التحقق من أنه لم يتم إرسال أي محتوى بعد
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    } else {
        // إذا تم إرسال المحتوى بالفعل، استخدم JavaScript للتوجيه
        echo '<script>window.location.href="' . $url . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $url . '"></noscript>';
        echo 'إذا لم يتم إعادة توجيهك تلقائيًا، <a href="' . $url . '">انقر هنا</a>.';
        exit;
    }
}

/**
 * دالة للتحقق من وجود المستخدم بالبريد الإلكتروني
 * @param string $email البريد الإلكتروني
 * @return bool
 */
function emailExists($email)
{
    global $conn;

    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    return mysqli_stmt_num_rows($stmt) > 0;
}

/**
 * دالة للتحقق من وجود المستخدم باسم المستخدم
 * @param string $username اسم المستخدم
 * @return bool
 */
function usernameExists($username)
{
    global $conn;

    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    return mysqli_stmt_num_rows($stmt) > 0;
}

/**
 * دالة للحصول على معلومات المستخدم
 * @param int $user_id رقم المستخدم
 * @return array|null
 */
function getUserInfo($user_id)
{
    global $conn;

    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}

/**
 * دالة للحصول على قائمة الصلاحيات
 * @return array
 */
function getAllPermissions()
{
    global $conn;

    $sql = "SELECT * FROM permissions ORDER BY id";
    $result = mysqli_query($conn, $sql);
    $permissions = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $permissions[] = $row;
    }

    return $permissions;
}

/**
 * دالة للحصول على صلاحيات المستخدم القديمة (تم استبدالها)
 * @param int $user_id رقم المستخدم
 * @return array
 */
function getOldUserPermissions($user_id)
{
    global $conn;

    $sql = "SELECT permission_id FROM user_permissions WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $permissions = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $permissions[] = $row['permission_id'];
    }

    return $permissions;
}

/**
 * دالة للحصول على عدد الإشعارات غير المقروءة
 * @param int $user_id رقم المستخدم
 * @return int
 */
function getUnreadNotificationsCount($user_id)
{
    global $conn;

    // التحقق من وجود جدول الإشعارات
    if (!tableExists($conn, 'notifications')) {
        return 0;
    }

    $sql = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result)['unread_count'];
}

/**
 * دالة للحصول على عدد الرسائل غير المقروءة
 * @param int $user_id رقم المستخدم
 * @return int
 */
function getUnreadMessagesCount($user_id)
{
    global $conn;

    // التحقق من وجود جدول الرسائل
    if (!tableExists($conn, 'messages')) {
        return 0;
    }

    $sql = "SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result)['unread_count'];
}

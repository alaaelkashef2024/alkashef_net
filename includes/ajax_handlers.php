<?php
// بدء الجلسة
session_start();

// تضمين الملفات المطلوبة
require_once 'config.php';
require_once 'functions.php';

// التحقق من وجود طلب AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // الحصول على نوع العملية
    $action = isset($_POST['action']) ? cleanInput($_POST['action']) : '';

    // تنفيذ العملية المطلوبة
    switch ($action) {
        case 'increment_download':
            incrementDownload();
            break;

        case 'get_categories':
            getCategories();
            break;

        case 'check_username':
            checkUsername();
            break;

        case 'check_email':
            checkEmail();
            break;

        case 'update_comment_status':
            updateCommentStatus();
            break;

        default:
            sendResponse(false, 'عملية غير صالحة');
            break;
    }
} else {
    // إذا لم يكن الطلب POST
    sendResponse(false, 'طريقة طلب غير صالحة');
}

/**
 * دالة لزيادة عدد التحميلات
 */
function incrementDownload()
{
    global $conn;

    // التحقق من وجود معرف المحتوى
    if (!isset($_POST['content_id'])) {
        sendResponse(false, 'معرف المحتوى مطلوب');
        return;
    }

    $content_id = (int)$_POST['content_id'];

    // تحديث عدد التحميلات
    $sql = "UPDATE content SET downloads = downloads + 1 WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $content_id);

    if (mysqli_stmt_execute($stmt)) {
        // الحصول على العدد الجديد
        $sql = "SELECT downloads FROM content WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        sendResponse(true, 'تم تحديث عدد التحميلات', ['new_count' => $row['downloads']]);
    } else {
        sendResponse(false, 'فشل في تحديث عدد التحميلات');
    }
}

/**
 * دالة للحصول على التصنيفات حسب نوع المحتوى
 */
function getCategories()
{
    global $conn;

    // التحقق من وجود معرف نوع المحتوى
    if (!isset($_POST['content_type_id'])) {
        sendResponse(false, 'معرف نوع المحتوى مطلوب');
        return;
    }

    $content_type_id = (int)$_POST['content_type_id'];

    // الحصول على التصنيفات
    $sql = "SELECT id, name FROM categories WHERE content_type_id = ? ORDER BY name";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $content_type_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $categories = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }

    sendResponse(true, 'تم الحصول على التصنيفات', ['categories' => $categories]);
}

/**
 * دالة للتحقق من وجود اسم المستخدم
 */
function checkUsername()
{
    global $conn;

    // التحقق من وجود اسم المستخدم
    if (!isset($_POST['username'])) {
        sendResponse(false, 'اسم المستخدم مطلوب');
        return;
    }

    $username = cleanInput($_POST['username']);

    // التحقق من وجود معرف المستخدم (للتحديث)
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    // التحقق من وجود اسم المستخدم
    if ($user_id > 0) {
        // في حالة التحديث
        $sql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $username, $user_id);
    } else {
        // في حالة الإنشاء
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $username);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $exists = mysqli_stmt_num_rows($stmt) > 0;

    sendResponse(true, '', ['exists' => $exists]);
}

/**
 * دالة للتحقق من وجود البريد الإلكتروني
 */
function checkEmail()
{
    global $conn;

    // التحقق من وجود البريد الإلكتروني
    if (!isset($_POST['email'])) {
        sendResponse(false, 'البريد الإلكتروني مطلوب');
        return;
    }

    $email = cleanInput($_POST['email']);

    // التحقق من وجود معرف المستخدم (للتحديث)
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    // التحقق من وجود البريد الإلكتروني
    if ($user_id > 0) {
        // في حالة التحديث
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
    } else {
        // في حالة الإنشاء
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $exists = mysqli_stmt_num_rows($stmt) > 0;

    sendResponse(true, '', ['exists' => $exists]);
}

/**
 * دالة لتحديث حالة التعليق
 */
function updateCommentStatus()
{
    global $conn;

    // التحقق من تسجيل الدخول وصلاحيات المستخدم
    if (!isLoggedIn() || !hasPermission('manage_comments')) {
        sendResponse(false, 'ليس لديك صلاحية للقيام بهذه العملية');
        return;
    }

    // التحقق من وجود معرف التعليق والحالة
    if (!isset($_POST['comment_id']) || !isset($_POST['status'])) {
        sendResponse(false, 'معرف التعليق والحالة مطلوبان');
        return;
    }

    $comment_id = (int)$_POST['comment_id'];
    $status = (int)$_POST['status'];

    // تحديث حالة التعليق
    $sql = "UPDATE comments SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $status, $comment_id);

    if (mysqli_stmt_execute($stmt)) {
        sendResponse(true, 'تم تحديث حالة التعليق بنجاح');
    } else {
        sendResponse(false, 'فشل في تحديث حالة التعليق');
    }
}

/**
 * دالة لإرسال الاستجابة بتنسيق JSON
 * @param bool $success حالة النجاح
 * @param string $message رسالة الاستجابة
 * @param array $data بيانات إضافية
 */
function sendResponse($success, $message = '', $data = [])
{
    $response = [
        'success' => $success,
        'message' => $message
    ];

    if (!empty($data)) {
        $response = array_merge($response, $data);
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

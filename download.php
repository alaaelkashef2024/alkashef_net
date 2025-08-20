<?php
// تضمين ملف الإعدادات والوظائف
require_once 'includes/config.php';
require_once 'includes/functions.php';

// التحقق من وجود معرف المحتوى
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['alert_message'] = 'معرف المحتوى غير صالح';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL);
}

$content_id = (int)$_GET['id'];

// التحقق من وجود جدول المحتوى
$table_exists = false;
$sql_check_table = "SHOW TABLES LIKE 'content'";
$result_check = mysqli_query($conn, $sql_check_table);
if ($result_check && mysqli_num_rows($result_check) > 0) {
    $table_exists = true;
}

if (!$table_exists) {
    $_SESSION['alert_message'] = 'لم يتم إعداد قاعدة البيانات بشكل صحيح';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL);
}

// الحصول على بيانات المحتوى
$sql = "SELECT c.*, ct.folder_name 
        FROM content c 
        JOIN content_types ct ON c.content_type_id = ct.id 
        WHERE c.id = ? AND c.status = 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $content_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// التحقق من وجود المحتوى
if (mysqli_num_rows($result) === 0) {
    $_SESSION['alert_message'] = 'المحتوى غير موجود أو غير متاح';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL);
}

$content = mysqli_fetch_assoc($result);

// التحقق من وجود الملف
if (empty($content['file_name'])) {
    $_SESSION['alert_message'] = 'لا يوجد ملف للتحميل';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL . 'content.php?id=' . $content_id);
}

// تحديث عدد التحميلات
$sql_update_downloads = "UPDATE content SET downloads = downloads + 1 WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql_update_downloads);
mysqli_stmt_bind_param($stmt, "i", $content_id);
mysqli_stmt_execute($stmt);

// تحديد مسار الملف
$file_path = UPLOADS_PATH . $content['folder_name'] . '/' . $content['file_name'];

// التحقق من وجود الملف
if (!file_exists($file_path)) {
    $_SESSION['alert_message'] = 'الملف غير موجود';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL . 'content.php?id=' . $content_id);
}

// تحديد نوع الملف
$file_info = pathinfo($file_path);
$file_extension = strtolower($file_info['extension']);

// تحديد نوع المحتوى
$content_types = [
    'pdf' => 'application/pdf',
    'zip' => 'application/zip',
    'rar' => 'application/x-rar-compressed',
    'exe' => 'application/octet-stream',
    'mp3' => 'audio/mpeg',
    'mp4' => 'video/mp4',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'txt' => 'text/plain',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'apk' => 'application/vnd.android.package-archive'
];

$content_type = isset($content_types[$file_extension]) ? $content_types[$file_extension] : 'application/octet-stream';

// تحديد اسم الملف للتحميل
$download_filename = $content['title'] . '.' . $file_extension;

// إرسال الملف
header('Content-Description: File Transfer');
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $download_filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit;

<?php
// بدء الجلسة
session_start();

// تضمين الملفات المطلوبة
require_once 'config.php';
require_once 'functions.php';

// التحقق من وجود استعلام البحث
if (!isset($_GET['q']) || empty($_GET['q'])) {
    echo json_encode(['success' => false, 'message' => 'يرجى إدخال كلمة للبحث']);
    exit;
}

$search_query = cleanInput($_GET['q']);
$search_param = '%' . $search_query . '%';

// إعداد الاستعلام للبحث في المحتوى
$sql = "SELECT c.id, c.title, c.description, c.thumbnail, c.views, c.downloads, c.created_at, 
               ct.name as content_type_name, ct.folder_name, u.username 
        FROM content c 
        JOIN content_types ct ON c.content_type_id = ct.id 
        JOIN users u ON c.user_id = u.id 
        WHERE c.status = 1 AND (c.title LIKE ? OR c.description LIKE ?) 
        ORDER BY c.created_at DESC
        LIMIT 5";

// تنفيذ الاستعلام
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// الحصول على عدد النتائج
$total_results = mysqli_num_rows($result);

// إعداد مصفوفة النتائج
$results = [];
while ($content = mysqli_fetch_assoc($result)) {
    $thumbnail = !empty($content['thumbnail'])
        ? UPLOADS_URL . $content['folder_name'] . '/' . $content['thumbnail']
        : BASE_URL . 'assets/images/default-thumbnail.jpg';

    // تمييز كلمات البحث في العنوان والوصف
    $highlighted_title = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<span class="search-highlight">$1</span>', $content['title']);
    $highlighted_description = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<span class="search-highlight">$1</span>', truncateText($content['description'], 100));

    $results[] = [
        'id' => $content['id'],
        'title' => $highlighted_title,
        'description' => $highlighted_description,
        'thumbnail' => $thumbnail,
        'content_type_name' => $content['content_type_name'],
        'username' => $content['username'],
        'created_at' => formatDate($content['created_at']),
        'views' => $content['views'],
        'downloads' => $content['downloads']
    ];
}

// إرسال النتائج كـ JSON
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'total' => $total_results,
    'results' => $results,
    'more_results' => ($total_results > 5),
    'search_query' => $search_query
]);

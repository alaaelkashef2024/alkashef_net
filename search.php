<?php
// تعيين عنوان الصفحة
$page_title = 'نتائج البحث';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من وجود استعلام البحث
if (!isset($_GET['q']) || empty($_GET['q'])) {
    $_SESSION['alert_message'] = 'يرجى إدخال كلمة للبحث';
    $_SESSION['alert_type'] = 'warning';
    redirect(BASE_URL);
}

$search_query = cleanInput($_GET['q']);
$search_param = '%' . $search_query . '%';

// إعداد الاستعلام للبحث في المحتوى
$sql = "SELECT c.*, ct.name as content_type_name, ct.folder_name, u.username 
        FROM content c 
        JOIN content_types ct ON c.content_type_id = ct.id 
        JOIN users u ON c.user_id = u.id 
        WHERE c.status = 1 AND (c.title LIKE ? OR c.description LIKE ?) 
        ORDER BY c.created_at DESC";

// تنفيذ الاستعلام
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// الحصول على عدد النتائج
$total_results = mysqli_num_rows($result);
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">نتائج البحث عن: "<?php echo htmlspecialchars($search_query); ?>"</h3>
                </div>
                <div class="card-body">
                    <p>تم العثور على <?php echo $total_results; ?> نتيجة.</p>

                    <form action="<?php echo BASE_URL; ?>search.php" method="GET" class="mb-4">
                        <div class="input-group">
                            <input type="text" class="form-control" name="q" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="ابحث مرة أخرى...">
                            <button class="btn btn-primary" type="submit">بحث</button>
                        </div>
                    </form>

                    <?php if ($total_results > 0): ?>
                        <div class="list-group">
                            <?php while ($content = mysqli_fetch_assoc($result)): ?>
                                <?php
                                $thumbnail = !empty($content['thumbnail'])
                                    ? UPLOADS_URL . $content['folder_name'] . '/' . $content['thumbnail']
                                    : BASE_URL . 'assets/images/default-thumbnail.jpg';

                                // تمييز كلمات البحث في العنوان والوصف
                                $highlighted_title = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<span class="search-highlight">$1</span>', $content['title']);
                                $highlighted_description = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<span class="search-highlight">$1</span>', truncateText($content['description'], 200));
                                ?>
                                <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $content['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex">
                                        <img src="<?php echo $thumbnail; ?>" alt="<?php echo $content['title']; ?>" class="me-3" style="width: 100px; height: 100px; object-fit: cover;">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h5 class="mb-1"><?php echo $highlighted_title; ?></h5>
                                                <span class="badge bg-primary"><?php echo $content['content_type_name']; ?></span>
                                            </div>
                                            <p class="mb-1"><?php echo $highlighted_description; ?></p>
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i> <?php echo $content['username']; ?> |
                                                <i class="fas fa-calendar me-1"></i> <?php echo formatDate($content['created_at']); ?> |
                                                <i class="fas fa-eye me-1"></i> <?php echo $content['views']; ?> مشاهدة |
                                                <i class="fas fa-download me-1"></i> <?php echo $content['downloads']; ?> تحميل
                                            </small>
                                        </div>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <p class="mb-0">لم يتم العثور على نتائج مطابقة لـ "<?php echo htmlspecialchars($search_query); ?>". يرجى تجربة كلمات بحث أخرى.</p>
                        </div>
                        <div class="mt-3">
                            <h5>اقتراحات:</h5>
                            <ul>
                                <li>تأكد من كتابة جميع الكلمات بشكل صحيح.</li>
                                <li>جرب كلمات رئيسية مختلفة.</li>
                                <li>جرب كلمات رئيسية أكثر عمومية.</li>
                                <li>استخدم كلمات أقل.</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
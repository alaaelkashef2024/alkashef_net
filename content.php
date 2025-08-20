<?php
// تضمين ملف الرأس
require_once 'includes/header.php';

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
    echo '<div class="alert alert-warning">
        <h4 class="alert-heading">تنبيه!</h4>
        <p>لم يتم إعداد قاعدة البيانات بشكل صحيح. يرجى <a href="setup.php" class="alert-link">النقر هنا</a> لإعداد قاعدة البيانات.</p>
    </div>';
    require_once 'includes/footer.php';
    exit;
}

// الحصول على بيانات المحتوى
$sql = "SELECT c.*, ct.name as content_type_name, ct.folder_name, u.username, u.full_name 
        FROM content c 
        JOIN content_types ct ON c.content_type_id = ct.id 
        JOIN users u ON c.user_id = u.id 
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

// تحديث عدد المشاهدات
$sql_update_views = "UPDATE content SET views = views + 1 WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql_update_views);
mysqli_stmt_bind_param($stmt, "i", $content_id);
mysqli_stmt_execute($stmt);

// الحصول على تصنيفات المحتوى
$sql_categories = "SELECT cat.name 
                  FROM content_categories cc 
                  JOIN categories cat ON cc.category_id = cat.id 
                  WHERE cc.content_id = ?";
$stmt = mysqli_prepare($conn, $sql_categories);
mysqli_stmt_bind_param($stmt, "i", $content_id);
mysqli_stmt_execute($stmt);
$categories_result = mysqli_stmt_get_result($stmt);

$categories = [];
while ($category = mysqli_fetch_assoc($categories_result)) {
    $categories[] = $category['name'];
}

// الحصول على التعليقات المعتمدة
$sql_comments = "SELECT c.*, u.username, u.full_name 
                FROM comments c 
                JOIN users u ON c.user_id = u.id 
                WHERE c.content_id = ? AND c.status = 1 
                ORDER BY c.created_at DESC";
$stmt = mysqli_prepare($conn, $sql_comments);
mysqli_stmt_bind_param($stmt, "i", $content_id);
mysqli_stmt_execute($stmt);
$comments_result = mysqli_stmt_get_result($stmt);

// معالجة إضافة تعليق جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment']) && isLoggedIn()) {
    $comment_text = cleanInput($_POST['comment']);

    if (!empty($comment_text)) {
        $user_id = $_SESSION['user_id'];
        $status = ($_SESSION['user_type'] <= USER_MODERATOR) ? 1 : 0; // المدير والمشرف لا يحتاجون موافقة

        $sql_add_comment = "INSERT INTO comments (content_id, user_id, comment, status) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql_add_comment);
        mysqli_stmt_bind_param($stmt, "iisi", $content_id, $user_id, $comment_text, $status);

        if (mysqli_stmt_execute($stmt)) {
            if ($status === 1) {
                $_SESSION['alert_message'] = 'تم إضافة التعليق بنجاح';
            } else {
                $_SESSION['alert_message'] = 'تم إرسال التعليق وسيتم نشره بعد الموافقة عليه';
            }
            $_SESSION['alert_type'] = 'success';
            redirect(BASE_URL . 'content.php?id=' . $content_id);
        } else {
            $_SESSION['alert_message'] = 'حدث خطأ أثناء إضافة التعليق';
            $_SESSION['alert_type'] = 'danger';
        }
    }
}

// تعيين عنوان الصفحة
$page_title = $content['title'];
?>

<div class="content-details">
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-body">
                    <h1 class="card-title"><?php echo $content['title']; ?></h1>
                    <div class="d-flex justify-content-between mb-3">
                        <div>
                            <span class="badge bg-primary"><?php echo $content['content_type_name']; ?></span>
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $category): ?>
                                    <span class="badge bg-secondary"><?php echo $category; ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted small">
                            <i class="fas fa-user me-1"></i> <?php echo $content['full_name']; ?> |
                            <i class="fas fa-calendar me-1"></i> <?php echo formatDate($content['created_at']); ?>
                        </div>
                    </div>

                    <?php if (!empty($content['thumbnail'])): ?>
                        <div class="text-center mb-4">
                            <img src="<?php echo UPLOADS_URL . $content['folder_name'] . '/' . $content['thumbnail']; ?>" alt="<?php echo $content['title']; ?>" class="img-fluid thumbnail">
                        </div>
                    <?php endif; ?>

                    <div class="content-stats mb-4">
                        <div class="stat-item">
                            <i class="fas fa-eye"></i>
                            <span><?php echo $content['views']; ?> مشاهدة</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-download"></i>
                            <span id="download-count-<?php echo $content['id']; ?>"><?php echo $content['downloads']; ?></span> تحميل
                        </div>
                    </div>

                    <div class="content-description mb-4">
                        <h5>الوصف:</h5>
                        <div class="card-text">
                            <?php echo nl2br($content['description']); ?>
                        </div>
                    </div>

                    <?php if (!empty($content['file_name'])): ?>
                        <div class="text-center">
                            <div class="d-flex justify-content-center gap-3">
                                <a href="<?php echo UPLOADS_URL . $content['folder_name'] . '/' . $content['file_name']; ?>" class="btn btn-primary btn-lg download-counter download-btn" data-content-id="<?php echo $content['id']; ?>" download>
                                    <i class="fas fa-download me-2"></i> تحميل
                                </a>
                                <a href="<?php echo UPLOADS_URL . $content['folder_name'] . '/' . $content['file_name']; ?>" class="btn btn-success btn-lg" target="_blank">
                                    <i class="fas fa-eye me-2"></i> مشاهدة
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">التعليقات</h5>
                </div>
                <div class="card-body">
                    <?php if (isLoggedIn()): ?>
                        <form method="POST" action="" id="comment-form">
                            <div class="mb-3">
                                <label for="comment" class="form-label">أضف تعليقًا:</label>
                                <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">إرسال</button>
                        </form>
                        <hr>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <a href="<?php echo BASE_URL; ?>login.php">سجل دخول</a> لإضافة تعليق.
                        </div>
                    <?php endif; ?>

                    <?php if (mysqli_num_rows($comments_result) > 0): ?>
                        <div class="comments-list">
                            <?php while ($comment = mysqli_fetch_assoc($comments_result)): ?>
                                <div class="comment">
                                    <div class="d-flex justify-content-between">
                                        <div class="user-info">
                                            <?php echo $comment['full_name']; ?> (<?php echo $comment['username']; ?>)
                                        </div>
                                        <div class="date">
                                            <?php echo formatDate($comment['created_at']); ?>
                                        </div>
                                    </div>
                                    <div class="comment-text mt-2">
                                        <?php echo nl2br($comment['comment']); ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <p class="text-muted">لا توجد تعليقات حتى الآن.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Related Content -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">محتوى مشابه</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php
                        // الحصول على محتوى مشابه (نفس النوع)
                        $sql_related = "SELECT c.id, c.title, c.thumbnail, c.views 
                                       FROM content c 
                                       WHERE c.content_type_id = ? AND c.id != ? AND c.status = 1 
                                       ORDER BY c.created_at DESC 
                                       LIMIT 5";
                        $stmt = mysqli_prepare($conn, $sql_related);
                        mysqli_stmt_bind_param($stmt, "ii", $content['content_type_id'], $content_id);
                        mysqli_stmt_execute($stmt);
                        $related_result = mysqli_stmt_get_result($stmt);

                        while ($related = mysqli_fetch_assoc($related_result)):
                            $thumbnail = !empty($related['thumbnail'])
                                ? UPLOADS_URL . $content['folder_name'] . '/' . $related['thumbnail']
                                : BASE_URL . 'assets/images/default-thumbnail.jpg';
                        ?>
                            <li class="list-group-item">
                                <div class="d-flex">
                                    <img src="<?php echo $thumbnail; ?>" alt="<?php echo $related['title']; ?>" class="me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                    <div>
                                        <h6 class="mb-1"><a href="content.php?id=<?php echo $related['id']; ?>" class="text-decoration-none"><?php echo $related['title']; ?></a></h6>
                                        <div class="small text-muted">
                                            <i class="fas fa-eye me-1"></i> <?php echo $related['views']; ?> مشاهدة
                                        </div>
                                    </div>
                                </div>
                            </li>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($related_result) === 0): ?>
                            <li class="list-group-item text-center py-3">
                                <p class="text-muted mb-0">لا يوجد محتوى مشابه حاليًا.</p>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="card-footer text-center">
                    <a href="<?php echo BASE_URL; ?>category.php?type=<?php echo $content['content_type_id']; ?>" class="btn btn-sm btn-outline-primary">عرض المزيد من <?php echo $content['content_type_name']; ?></a>
                </div>
            </div>

            <!-- Latest Content -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">أحدث المحتويات</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php
                        // الحصول على أحدث المحتويات
                        $sql_latest = "SELECT c.id, c.title, c.content_type_id, ct.name as content_type_name 
                                      FROM content c 
                                      JOIN content_types ct ON c.content_type_id = ct.id 
                                      WHERE c.status = 1 
                                      ORDER BY c.created_at DESC 
                                      LIMIT 5";
                        $latest_result = mysqli_query($conn, $sql_latest);

                        while ($latest = mysqli_fetch_assoc($latest_result)):
                        ?>
                            <li class="list-group-item">
                                <h6 class="mb-1"><a href="content.php?id=<?php echo $latest['id']; ?>" class="text-decoration-none"><?php echo $latest['title']; ?></a></h6>
                                <span class="badge bg-secondary"><?php echo $latest['content_type_name']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
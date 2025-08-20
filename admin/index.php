<?php
// تعيين عنوان الصفحة
$page_title = 'لوحة التحكم';

// تضمين ملف الرأس
require_once 'includes/header.php';

// الحصول على إحصائيات الموقع
// إجمالي المستخدمين
$sql_users = "SELECT COUNT(*) as total FROM users";
$users_result = mysqli_query($conn, $sql_users);
$users_count = mysqli_fetch_assoc($users_result)['total'];

// إجمالي المحتوى
$sql_content = "SELECT COUNT(*) as total FROM content";
$content_result = mysqli_query($conn, $sql_content);
$content_count = mysqli_fetch_assoc($content_result)['total'];

// إجمالي التعليقات
$sql_comments = "SELECT COUNT(*) as total FROM comments";
$comments_result = mysqli_query($conn, $sql_comments);
$comments_count = mysqli_fetch_assoc($comments_result)['total'];

// إجمالي التصنيفات
$sql_categories = "SELECT COUNT(*) as total FROM categories";
$categories_result = mysqli_query($conn, $sql_categories);
$categories_count = mysqli_fetch_assoc($categories_result)['total'];

// إجمالي المشاهدات
$sql_views = "SELECT SUM(views) as total FROM content";
$views_result = mysqli_query($conn, $sql_views);
$views_count = mysqli_fetch_assoc($views_result)['total'] ?? 0;

// إجمالي التحميلات
$sql_downloads = "SELECT SUM(downloads) as total FROM content";
$downloads_result = mysqli_query($conn, $sql_downloads);
$downloads_count = mysqli_fetch_assoc($downloads_result)['total'] ?? 0;

// الحصول على أحدث المحتويات
$sql_latest_content = "SELECT c.*, ct.name as content_type_name, u.username 
                      FROM content c 
                      JOIN content_types ct ON c.content_type_id = ct.id 
                      JOIN users u ON c.user_id = u.id 
                      ORDER BY c.created_at DESC 
                      LIMIT 5";
$latest_content_result = mysqli_query($conn, $sql_latest_content);

// الحصول على أحدث التعليقات
$sql_latest_comments = "SELECT c.*, co.title as content_title, u.username 
                       FROM comments c 
                       JOIN content co ON c.content_id = co.id 
                       JOIN users u ON c.user_id = u.id 
                       ORDER BY c.created_at DESC 
                       LIMIT 5";
$latest_comments_result = mysqli_query($conn, $sql_latest_comments);

// الحصول على أحدث المستخدمين
$sql_latest_users = "SELECT * FROM users ORDER BY created_at DESC LIMIT 5";
$latest_users_result = mysqli_query($conn, $sql_latest_users);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">لوحة التحكم</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="<?php echo ADMIN_URL; ?>content.php?action=add" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-plus"></i> إضافة محتوى جديد
            </a>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card dashboard-card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">المستخدمين</h6>
                        <h2 class="mb-0"><?php echo $users_count; ?></h2>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0">
                <a href="<?php echo ADMIN_URL; ?>users.php" class="text-white">عرض التفاصيل <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card dashboard-card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">المحتوى</h6>
                        <h2 class="mb-0"><?php echo $content_count; ?></h2>
                    </div>
                    <div class="icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0">
                <a href="<?php echo ADMIN_URL; ?>content.php" class="text-white">عرض التفاصيل <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card dashboard-card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">التعليقات</h6>
                        <h2 class="mb-0"><?php echo $comments_count; ?></h2>
                    </div>
                    <div class="icon">
                        <i class="fas fa-comments"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0">
                <a href="<?php echo ADMIN_URL; ?>comments.php" class="text-white">عرض التفاصيل <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card dashboard-card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">التصنيفات</h6>
                        <h2 class="mb-0"><?php echo $categories_count; ?></h2>
                    </div>
                    <div class="icon">
                        <i class="fas fa-folder"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0">
                <a href="<?php echo ADMIN_URL; ?>categories.php" class="text-white">عرض التفاصيل <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card dashboard-card bg-secondary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">المشاهدات</h6>
                        <h2 class="mb-0"><?php echo $views_count; ?></h2>
                    </div>
                    <div class="icon">
                        <i class="fas fa-eye"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card dashboard-card bg-dark text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">التحميلات</h6>
                        <h2 class="mb-0"><?php echo $downloads_count; ?></h2>
                    </div>
                    <div class="icon">
                        <i class="fas fa-download"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Latest Content -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">أحدث المحتويات</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>النوع</th>
                                <th>المستخدم</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($latest_content_result) > 0): ?>
                                <?php while ($content = mysqli_fetch_assoc($latest_content_result)): ?>
                                    <tr>
                                        <td><?php echo truncateText($content['title'], 30); ?></td>
                                        <td><?php echo $content['content_type_name']; ?></td>
                                        <td><?php echo $content['username']; ?></td>
                                        <td><?php echo formatDate($content['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo ADMIN_URL; ?>content.php?action=edit&id=<?php echo $content['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $content['id']; ?>" class="btn btn-sm btn-info" title="عرض" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">لا يوجد محتوى حتى الآن.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-center">
                <a href="<?php echo ADMIN_URL; ?>content.php" class="btn btn-sm btn-primary">عرض جميع المحتويات</a>
            </div>
        </div>
    </div>

    <!-- Latest Comments -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0">أحدث التعليقات</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>التعليق</th>
                                <th>المحتوى</th>
                                <th>المستخدم</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($latest_comments_result) > 0): ?>
                                <?php while ($comment = mysqli_fetch_assoc($latest_comments_result)): ?>
                                    <tr>
                                        <td><?php echo truncateText($comment['comment'], 30); ?></td>
                                        <td><?php echo truncateText($comment['content_title'], 20); ?></td>
                                        <td><?php echo $comment['username']; ?></td>
                                        <td>
                                            <?php if ($comment['status'] == 1): ?>
                                                <span class="badge bg-success">معتمد</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">قيد المراجعة</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?php echo ADMIN_URL; ?>comments.php?action=edit&id=<?php echo $comment['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $comment['content_id']; ?>" class="btn btn-sm btn-info" title="عرض المحتوى" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">لا توجد تعليقات حتى الآن.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-center">
                <a href="<?php echo ADMIN_URL; ?>comments.php" class="btn btn-sm btn-warning">عرض جميع التعليقات</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Latest Users -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">أحدث المستخدمين</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>اسم المستخدم</th>
                                <th>الاسم الكامل</th>
                                <th>البريد الإلكتروني</th>
                                <th>النوع</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($latest_users_result) > 0): ?>
                                <?php while ($user = mysqli_fetch_assoc($latest_users_result)): ?>
                                    <tr>
                                        <td><?php echo $user['username']; ?></td>
                                        <td><?php echo $user['full_name']; ?></td>
                                        <td><?php echo $user['email']; ?></td>
                                        <td>
                                            <?php if ($user['user_type'] == USER_ADMIN): ?>
                                                <span class="badge bg-danger">مدير</span>
                                            <?php elseif ($user['user_type'] == USER_MODERATOR): ?>
                                                <span class="badge bg-warning">مشرف</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">مستخدم</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?php echo ADMIN_URL; ?>users.php?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">لا يوجد مستخدمين حتى الآن.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-center">
                <a href="<?php echo ADMIN_URL; ?>users.php" class="btn btn-sm btn-info">عرض جميع المستخدمين</a>
            </div>
        </div>
    </div>

    <!-- Content by Type -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">المحتوى حسب النوع</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>نوع المحتوى</th>
                                <th>عدد العناصر</th>
                                <th>المشاهدات</th>
                                <th>التحميلات</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql_content_types = "SELECT ct.id, ct.name, 
                                                COUNT(c.id) as count, 
                                                SUM(c.views) as views, 
                                                SUM(c.downloads) as downloads 
                                                FROM content_types ct 
                                                LEFT JOIN content c ON ct.id = c.content_type_id 
                                                GROUP BY ct.id 
                                                ORDER BY ct.id";
                            $content_types_result = mysqli_query($conn, $sql_content_types);

                            while ($type = mysqli_fetch_assoc($content_types_result)):
                            ?>
                                <tr>
                                    <td><?php echo $type['name']; ?></td>
                                    <td><?php echo $type['count'] ?? 0; ?></td>
                                    <td><?php echo $type['views'] ?? 0; ?></td>
                                    <td><?php echo $type['downloads'] ?? 0; ?></td>
                                    <td>
                                        <a href="<?php echo ADMIN_URL; ?>content.php?type=<?php echo $type['id']; ?>" class="btn btn-sm btn-success" title="عرض المحتوى">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <a href="<?php echo ADMIN_URL; ?>categories.php?type=<?php echo $type['id']; ?>" class="btn btn-sm btn-info" title="عرض التصنيفات">
                                            <i class="fas fa-folder"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
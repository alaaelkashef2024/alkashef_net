<?php
// تعيين عنوان الصفحة
$page_title = 'الصفحة الرئيسية';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من وجود جدول المحتوى
$table_exists = false;
$sql_check_table = "SHOW TABLES LIKE 'content'";
$result_check = mysqli_query($conn, $sql_check_table);
if ($result_check && mysqli_num_rows($result_check) > 0) {
    $table_exists = true;
}

// الحصول على المحتوى المميز (أحدث 5 محتويات)
if ($table_exists) {
    $sql_featured = "SELECT c.*, ct.name as content_type_name, u.username 
                    FROM content c 
                    JOIN content_types ct ON c.content_type_id = ct.id 
                    JOIN users u ON c.user_id = u.id 
                    WHERE c.status = 1 
                    ORDER BY c.created_at DESC 
                    LIMIT 5";
    $featured_result = mysqli_query($conn, $sql_featured);
} else {
    $featured_result = false;
}

// الحصول على أحدث المحتويات حسب النوع
function getLatestContentByType($conn, $type_id, $limit = 4)
{
    global $table_exists;

    if (!$table_exists) {
        return false;
    }

    $sql = "SELECT c.*, ct.name as content_type_name, u.username 
            FROM content c 
            JOIN content_types ct ON c.content_type_id = ct.id 
            JOIN users u ON c.user_id = u.id 
            WHERE c.status = 1 AND c.content_type_id = ? 
            ORDER BY c.created_at DESC 
            LIMIT ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $type_id, $limit);
    mysqli_stmt_execute($stmt);

    return mysqli_stmt_get_result($stmt);
}

// الحصول على أكثر المحتويات مشاهدة
if ($table_exists) {
    $sql_popular = "SELECT c.*, ct.name as content_type_name, u.username 
                    FROM content c 
                    JOIN content_types ct ON c.content_type_id = ct.id 
                    JOIN users u ON c.user_id = u.id 
                    WHERE c.status = 1 
                    ORDER BY c.views DESC 
                    LIMIT 4";
    $popular_result = mysqli_query($conn, $sql_popular);
} else {
    $popular_result = false;
}
?>

<?php if (!$table_exists): ?>
    <div class="alert alert-warning">
        <h4 class="alert-heading">تنبيه!</h4>
        <p>لم يتم إعداد قاعدة البيانات بشكل صحيح. يرجى <a href="setup.php" class="alert-link">النقر هنا</a> لإعداد قاعدة البيانات.</p>
    </div>
<?php endif; ?>

<!-- Hero Section / Featured Content -->
<?php if ($featured_result && mysqli_num_rows($featured_result) > 0): ?>
    <div class="container-fluid px-0 mb-5">
        <div id="featuredCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <?php for ($i = 0; $i < mysqli_num_rows($featured_result); $i++): ?>
                    <button type="button" data-bs-target="#featuredCarousel" data-bs-slide-to="<?php echo $i; ?>" <?php echo ($i === 0) ? 'class="active"' : ''; ?> aria-label="Slide <?php echo $i + 1; ?>"></button>
                <?php endfor; ?>
            </div>
            <div class="carousel-inner rounded shadow">
                <?php
                $active = true;
                mysqli_data_seek($featured_result, 0);
                while ($featured = mysqli_fetch_assoc($featured_result)):
                    $thumbnail = !empty($featured['thumbnail'])
                        ? UPLOADS_URL . getContentUploadPath($featured['content_type_id']) . '/' . $featured['thumbnail']
                        : BASE_URL . 'assets/images/default-thumbnail.jpg';
                ?>
                    <div class="carousel-item <?php echo $active ? 'active' : ''; ?>">
                        <div class="position-relative">
                            <img src="<?php echo $thumbnail; ?>" class="d-block w-100" alt="<?php echo $featured['title']; ?>" style="height: 500px; object-fit: cover;">
                            <div class="position-absolute bottom-0 start-0 end-0 p-4" style="background: linear-gradient(to top, rgba(0,0,0,0.8), rgba(0,0,0,0));">
                                <div class="container">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <span class="badge bg-primary mb-2"><?php echo $featured['content_type_name']; ?></span>
                                            <h2 class="text-white mb-2"><?php echo $featured['title']; ?></h2>
                                            <p class="text-white-50 d-none d-md-block"><?php echo truncateText($featured['description'], 150); ?></p>
                                            <div class="d-flex align-items-center text-white-50 mb-3">
                                                <small><i class="fas fa-user me-2"></i><?php echo $featured['username']; ?></small>
                                                <small class="ms-3"><i class="fas fa-calendar me-2"></i><?php echo date('d/m/Y', strtotime($featured['created_at'])); ?></small>
                                                <small class="ms-3"><i class="fas fa-eye me-2"></i><?php echo $featured['views']; ?> مشاهدة</small>
                                            </div>
                                            <a href="content.php?id=<?php echo $featured['id']; ?>" class="btn btn-primary">عرض التفاصيل</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php
                    $active = false;
                endwhile;
                ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#featuredCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">السابق</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#featuredCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">التالي</span>
            </button>
        </div>
    </div>
<?php endif; ?>

<!-- Latest Content Section -->
<div class="container mb-5">
    <div class="row">
        <div class="col-12 text-center mb-4">
            <h2 class="section-title position-relative pb-3 mb-5">
                <span class="position-relative z-index-1 px-3">أحدث المحتويات</span>
                <span class="position-absolute start-0 end-0 bottom-0 border-bottom border-3 border-primary w-25 mx-auto"></span>
            </h2>
            <p class="lead text-muted mb-5">استكشف أحدث المحتويات المضافة إلى موقعنا من مختلف الأقسام</p>
        </div>
    </div>

    <?php
    // الحصول على أحدث المحتويات من جميع الأقسام
    if ($table_exists) {
        $sql_latest = "SELECT c.*, ct.name as content_type_name, ct.icon as content_type_icon, u.username 
                      FROM content c 
                      JOIN content_types ct ON c.content_type_id = ct.id 
                      JOIN users u ON c.user_id = u.id 
                      WHERE c.status = 1 
                      ORDER BY c.created_at DESC 
                      LIMIT 8";
        $latest_result = mysqli_query($conn, $sql_latest);
    } else {
        $latest_result = false;
    }
    ?>

    <?php if ($latest_result && mysqli_num_rows($latest_result) > 0): ?>
        <div class="row g-4">
            <?php while ($content = mysqli_fetch_assoc($latest_result)):
                $thumbnail = !empty($content['thumbnail'])
                    ? UPLOADS_URL . getContentUploadPath($content['content_type_id']) . '/' . $content['thumbnail']
                    : BASE_URL . 'assets/images/default-thumbnail.jpg';
            ?>
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 shadow-sm hover-shadow transition-300">
                        <div class="position-relative">
                            <img src="<?php echo $thumbnail; ?>" class="card-img-top" alt="<?php echo $content['title']; ?>" style="height: 180px; object-fit: cover;">
                            <div class="position-absolute top-0 start-0 m-3">
                                <span class="badge bg-primary"><i class="<?php echo $content['content_type_icon']; ?> me-1"></i> <?php echo $content['content_type_name']; ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title text-truncate"><?php echo $content['title']; ?></h5>
                            <p class="card-text small text-muted mb-3"><?php echo truncateText($content['description'], 80); ?></p>
                            <div class="d-flex justify-content-between align-items-center small text-muted">
                                <span><i class="fas fa-calendar-alt me-1"></i> <?php echo date('d/m/Y', strtotime($content['created_at'])); ?></span>
                                <span><i class="fas fa-eye me-1"></i> <?php echo $content['views']; ?></span>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top-0">
                            <a href="content.php?id=<?php echo $content['id']; ?>" class="btn btn-outline-primary w-100">عرض التفاصيل</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">لا يوجد محتوى حتى الآن.</div>
    <?php endif; ?>
</div>

<!-- Content By Categories -->
<div class="bg-light py-5">
    <div class="container">
        <div class="row mb-5">
            <div class="col-12 text-center">
                <h2 class="section-title position-relative pb-3 mb-4">
                    <span class="position-relative z-index-1 px-3">تصفح حسب الأقسام</span>
                    <span class="position-absolute start-0 end-0 bottom-0 border-bottom border-3 border-primary w-25 mx-auto"></span>
                </h2>
                <p class="lead text-muted">اكتشف المحتوى المميز في كل قسم من أقسام الموقع</p>
            </div>
        </div>
        <?php
        // التحقق من وجود عمود status في جدول content_types
        $sql_check_column = "SHOW COLUMNS FROM content_types LIKE 'status'";
        $result_check_column = mysqli_query($conn, $sql_check_column);
        $has_status_column = mysqli_num_rows($result_check_column) > 0;

        // الحصول على أنواع المحتوى
        if ($has_status_column) {
            $sql_types = "SELECT * FROM content_types WHERE status = 1 ORDER BY sort_order ASC, name ASC LIMIT 3";
        } else {
            $sql_types = "SELECT * FROM content_types ORDER BY name ASC LIMIT 3";
        }
        $types_result = mysqli_query($conn, $sql_types);

        if ($types_result && mysqli_num_rows($types_result) > 0):
            $counter = 0;
            while ($content_type = mysqli_fetch_assoc($types_result)):
                $counter++;
                $is_even = $counter % 2 === 0;
        ?>
                <!-- <?php echo $content_type['name']; ?> Section -->
                <section class="mb-5 pt-4">
                    <div class="row <?php echo $is_even ? 'flex-row-reverse' : ''; ?>">
                        <div class="col-lg-4 mb-4 mb-lg-0">
                            <div class="position-sticky" style="top: 100px;">
                                <div class="p-4 rounded <?php echo $is_even ? 'text-start' : 'text-end'; ?>" style="background-color: rgba(var(--bs-primary-rgb), 0.1);">
                                    <h2 class="mb-4">
                                        <i class="<?php echo $content_type['icon']; ?> me-2"></i>
                                        <?php echo $content_type['name']; ?>
                                    </h2>
                                    <p class="lead mb-4">استكشف أحدث <?php echo $content_type['name']; ?> في موقعنا</p>
                                    <a href="category.php?type=<?php echo $content_type['id']; ?>" class="btn btn-primary">
                                        عرض جميع <?php echo $content_type['name']; ?>
                                        <i class="fas fa-arrow-left ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="row g-4">
                                <?php
                                $content_result = getLatestContentByType($conn, $content_type['id'], 6);
                                if ($content_result && mysqli_num_rows($content_result) > 0):
                                    while ($content = mysqli_fetch_assoc($content_result)):
                                        $thumbnail = !empty($content['thumbnail'])
                                            ? UPLOADS_URL . getContentUploadPath($content['content_type_id']) . '/' . $content['thumbnail']
                                            : BASE_URL . 'assets/images/default-thumbnail.jpg';
                                ?>
                                        <div class="col-md-6">
                                            <div class="card h-100 shadow-sm hover-shadow transition-300">
                                                <div class="row g-0">
                                                    <div class="col-4">
                                                        <img src="<?php echo $thumbnail; ?>" class="img-fluid rounded-start h-100" alt="<?php echo $content['title']; ?>" style="object-fit: cover;">
                                                    </div>
                                                    <div class="col-8">
                                                        <div class="card-body">
                                                            <h5 class="card-title fs-6 text-truncate"><?php echo $content['title']; ?></h5>
                                                            <p class="card-text small"><?php echo truncateText($content['description'], 60); ?></p>
                                                            <div class="d-flex justify-content-between align-items-center small text-muted">
                                                                <span><i class="fas fa-calendar-alt me-1"></i> <?php echo date('d/m/Y', strtotime($content['created_at'])); ?></span>
                                                                <a href="content.php?id=<?php echo $content['id']; ?>" class="btn btn-sm btn-link p-0">قراءة المزيد</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile;
                                else: ?>
                                    <div class="col-12">
                                        <div class="alert alert-info">لا يوجد محتوى في قسم <?php echo $content_type['name']; ?> حتى الآن.</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
            <?php
            endwhile;
        else:
            ?>
            <div class="alert alert-info">لا توجد أقسام حتى الآن.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Popular Content & Categories -->
<div class="container py-5">
    <div class="row mb-4">
        <div class="col-12 text-center">
            <h2 class="section-title position-relative pb-3 mb-4">
                <span class="position-relative z-index-1 px-3">استكشف المزيد</span>
                <span class="position-absolute start-0 end-0 bottom-0 border-bottom border-3 border-primary w-25 mx-auto"></span>
            </h2>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-8 mb-4 mb-lg-0">
            <h3 class="border-bottom pb-3 mb-4">
                <i class="fas fa-fire text-danger me-2"></i>
                الأكثر مشاهدة
            </h3>

            <?php if ($popular_result && mysqli_num_rows($popular_result) > 0): ?>
                <div class="row g-4">
                    <?php
                    mysqli_data_seek($popular_result, 0);
                    while ($popular = mysqli_fetch_assoc($popular_result)):
                        $thumbnail = !empty($popular['thumbnail'])
                            ? UPLOADS_URL . getContentUploadPath($popular['content_type_id']) . '/' . $popular['thumbnail']
                            : BASE_URL . 'assets/images/default-thumbnail.jpg';
                    ?>
                        <div class="col-md-6">
                            <div class="card h-100 border-0 shadow-sm hover-shadow transition-300">
                                <div class="row g-0">
                                    <div class="col-4">
                                        <img src="<?php echo $thumbnail; ?>" alt="<?php echo $popular['title']; ?>" class="img-fluid rounded-start h-100" style="object-fit: cover;">
                                    </div>
                                    <div class="col-8">
                                        <div class="card-body">
                                            <span class="badge bg-danger mb-2">
                                                <i class="fas fa-eye me-1"></i> <?php echo $popular['views']; ?> مشاهدة
                                            </span>
                                            <h5 class="card-title fs-6"><?php echo $popular['title']; ?></h5>
                                            <p class="card-text small text-muted"><?php echo truncateText($popular['description'], 60); ?></p>
                                            <a href="content.php?id=<?php echo $popular['id']; ?>" class="btn btn-sm btn-outline-primary">عرض التفاصيل</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">لا يوجد محتوى حتى الآن.</div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-th-large me-2"></i>
                        أقسام الموقع
                    </h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php
                        // الحصول على جميع أنواع المحتوى
                        if ($has_status_column) {
                            $sql_all_types = "SELECT * FROM content_types WHERE status = 1 ORDER BY sort_order ASC, name ASC";
                        } else {
                            $sql_all_types = "SELECT * FROM content_types ORDER BY name ASC";
                        }
                        $all_types_result = mysqli_query($conn, $sql_all_types);

                        if ($all_types_result && mysqli_num_rows($all_types_result) > 0) {
                            while ($type = mysqli_fetch_assoc($all_types_result)) {
                                echo '<li class="list-group-item d-flex justify-content-between align-items-center border-start-0 border-end-0 py-3">';
                                echo '<a href="category.php?type=' . $type['id'] . '" class="text-decoration-none text-dark fw-medium">';
                                echo '<i class="' . $type['icon'] . ' me-2 text-primary"></i> ' . $type['name'];
                                echo '</a>';

                                // عدد المحتويات في هذا القسم
                                if ($table_exists) {
                                    $sql_count = "SELECT COUNT(*) as count FROM content WHERE content_type_id = ? AND status = 1";
                                    $stmt = mysqli_prepare($conn, $sql_count);
                                    mysqli_stmt_bind_param($stmt, "i", $type['id']);
                                    mysqli_stmt_execute($stmt);
                                    $result_count = mysqli_stmt_get_result($stmt);
                                    $count = mysqli_fetch_assoc($result_count)['count'];

                                    echo '<span class="badge bg-primary rounded-pill">' . $count . '</span>';
                                }

                                echo '</li>';
                            }
                        } else {
                            echo '<li class="list-group-item">لا توجد أقسام حتى الآن.</li>';
                        }
                        ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// الحصول على إحصائيات الموقع
if ($table_exists) {
    // عدد المحتويات
    $sql_content_count = "SELECT COUNT(*) as count FROM content WHERE status = 1";
    $result_content_count = mysqli_query($conn, $sql_content_count);
    $content_count = mysqli_fetch_assoc($result_content_count)['count'];

    // عدد المستخدمين
    $sql_users_count = "SELECT COUNT(*) as count FROM users";
    $result_users_count = mysqli_query($conn, $sql_users_count);
    $users_count = mysqli_fetch_assoc($result_users_count)['count'];

    // عدد التعليقات
    $sql_comments_count = "SELECT COUNT(*) as count FROM comments WHERE status = 1";
    $result_comments_count = mysqli_query($conn, $sql_comments_count);
    $comments_count = mysqli_fetch_assoc($result_comments_count)['count'];

    // عدد التصنيفات
    $sql_categories_count = "SELECT COUNT(*) as count FROM content_types";
    $result_categories_count = mysqli_query($conn, $sql_categories_count);
    $categories_count = mysqli_fetch_assoc($result_categories_count)['count'];
} else {
    $content_count = 0;
    $users_count = 0;
    $comments_count = 0;
    $categories_count = 0;
}
?>

<!-- Site Statistics -->
<div class="bg-primary text-white py-5">
    <div class="container">
        <div class="row text-center">
            <div class="col-12 mb-4">
                <h2>إحصائيات الموقع</h2>
                <p class="lead">تعرف على أرقام موقعنا المتنامي</p>
            </div>
        </div>
        <div class="row text-center">
            <div class="col-md-3 col-6 mb-4 mb-md-0">
                <div class="p-3 rounded bg-white bg-opacity-10">
                    <i class="fas fa-file-alt fa-3x mb-3 text-white-50"></i>
                    <h3 class="counter mb-0"><?php echo number_format($content_count); ?></h3>
                    <p class="mb-0">محتوى</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4 mb-md-0">
                <div class="p-3 rounded bg-white bg-opacity-10">
                    <i class="fas fa-users fa-3x mb-3 text-white-50"></i>
                    <h3 class="counter mb-0"><?php echo number_format($users_count); ?></h3>
                    <p class="mb-0">مستخدم</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 rounded bg-white bg-opacity-10">
                    <i class="fas fa-comments fa-3x mb-3 text-white-50"></i>
                    <h3 class="counter mb-0"><?php echo number_format($comments_count); ?></h3>
                    <p class="mb-0">تعليق</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 rounded bg-white bg-opacity-10">
                    <i class="fas fa-folder fa-3x mb-3 text-white-50"></i>
                    <h3 class="counter mb-0"><?php echo number_format($categories_count); ?></h3>
                    <p class="mb-0">قسم</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
<?php
// تضمين ملف الرأس
require_once 'includes/header.php';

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

// التحقق من وجود نوع المحتوى
if (!isset($_GET['type']) || !is_numeric($_GET['type'])) {
    $_SESSION['alert_message'] = 'نوع المحتوى غير صالح';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL);
}

$content_type_id = (int)$_GET['type'];

// الحصول على معلومات نوع المحتوى
$sql_type = "SELECT * FROM content_types WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql_type);
mysqli_stmt_bind_param($stmt, "i", $content_type_id);
mysqli_stmt_execute($stmt);
$type_result = mysqli_stmt_get_result($stmt);

// التحقق من وجود نوع المحتوى
if (mysqli_num_rows($type_result) === 0) {
    $_SESSION['alert_message'] = 'نوع المحتوى غير موجود';
    $_SESSION['alert_type'] = 'danger';
    redirect(BASE_URL);
}

$content_type = mysqli_fetch_assoc($type_result);

// تعيين عنوان الصفحة
$page_title = $content_type['name'];

// الحصول على التصنيفات
$sql_categories = "SELECT * FROM categories WHERE content_type_id = ? ORDER BY name";
$stmt = mysqli_prepare($conn, $sql_categories);
mysqli_stmt_bind_param($stmt, "i", $content_type_id);
mysqli_stmt_execute($stmt);
$categories_result = mysqli_stmt_get_result($stmt);

// إعداد الاستعلام للمحتوى
$sql_content = "SELECT c.*, u.username 
               FROM content c 
               JOIN users u ON c.user_id = u.id 
               WHERE c.content_type_id = ? AND c.status = 1";

// إضافة تصفية حسب التصنيف إذا تم تحديده
$params = [$content_type_id];
$param_types = "i";

if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $category_id = (int)$_GET['category'];
    $sql_content .= " AND c.id IN (SELECT content_id FROM content_categories WHERE category_id = ?)";
    $params[] = $category_id;
    $param_types .= "i";
}

// إضافة البحث إذا تم تحديده
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = '%' . cleanInput($_GET['search']) . '%';
    $sql_content .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $param_types .= "ss";
}

// إضافة الترتيب
$order_by = isset($_GET['order_by']) ? cleanInput($_GET['order_by']) : 'newest';

switch ($order_by) {
    case 'oldest':
        $sql_content .= " ORDER BY c.created_at ASC";
        break;
    case 'most_viewed':
        $sql_content .= " ORDER BY c.views DESC";
        break;
    case 'most_downloaded':
        $sql_content .= " ORDER BY c.downloads DESC";
        break;
    case 'title_asc':
        $sql_content .= " ORDER BY c.title ASC";
        break;
    case 'title_desc':
        $sql_content .= " ORDER BY c.title DESC";
        break;
    default:
        $sql_content .= " ORDER BY c.created_at DESC";
        break;
}

// إعداد الترقيم
$items_per_page = 12;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $items_per_page;

// إضافة حدود الترقيم
$sql_content .= " LIMIT ?, ?";
$params[] = $offset;
$params[] = $items_per_page;
$param_types .= "ii";

// تنفيذ الاستعلام
$stmt = mysqli_prepare($conn, $sql_content);
mysqli_stmt_bind_param($stmt, $param_types, ...$params);
mysqli_stmt_execute($stmt);
$content_result = mysqli_stmt_get_result($stmt);

// الحصول على إجمالي عدد العناصر للترقيم
$sql_count = "SELECT COUNT(*) as total FROM content c WHERE c.content_type_id = ? AND c.status = 1";
$count_params = [$content_type_id];
$count_param_types = "i";

if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $sql_count .= " AND c.id IN (SELECT content_id FROM content_categories WHERE category_id = ?)";
    $count_params[] = $category_id;
    $count_param_types .= "i";
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $sql_count .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $count_params[] = $search;
    $count_params[] = $search;
    $count_param_types .= "ss";
}

$stmt = mysqli_prepare($conn, $sql_count);
mysqli_stmt_bind_param($stmt, $count_param_types, ...$count_params);
mysqli_stmt_execute($stmt);
$count_result = mysqli_stmt_get_result($stmt);
$count_row = mysqli_fetch_assoc($count_result);
$total_items = $count_row['total'];
$total_pages = ceil($total_items / $items_per_page);
?>

<div class="row">
    <div class="col-md-3">
        <!-- Sidebar -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">تصفية المحتوى</h5>
            </div>
            <div class="card-body">
                <form id="content-filter-form" action="<?php echo BASE_URL; ?>category.php" method="GET">
                    <input type="hidden" name="type" value="<?php echo $content_type_id; ?>">

                    <?php if (isset($_GET['category'])): ?>
                        <input type="hidden" name="category" value="<?php echo $_GET['category']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="search" class="form-label">بحث:</label>
                        <input type="text" class="form-control" id="search" name="search" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label for="order_by" class="form-label">ترتيب حسب:</label>
                        <select class="form-select" id="order_by" name="order_by">
                            <option value="newest" <?php echo ($order_by === 'newest') ? 'selected' : ''; ?>>الأحدث</option>
                            <option value="oldest" <?php echo ($order_by === 'oldest') ? 'selected' : ''; ?>>الأقدم</option>
                            <option value="most_viewed" <?php echo ($order_by === 'most_viewed') ? 'selected' : ''; ?>>الأكثر مشاهدة</option>
                            <option value="most_downloaded" <?php echo ($order_by === 'most_downloaded') ? 'selected' : ''; ?>>الأكثر تحميلاً</option>
                            <option value="title_asc" <?php echo ($order_by === 'title_asc') ? 'selected' : ''; ?>>العنوان (أ-ي)</option>
                            <option value="title_desc" <?php echo ($order_by === 'title_desc') ? 'selected' : ''; ?>>العنوان (ي-أ)</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">تطبيق</button>
                        <button type="button" id="reset-filters" class="btn btn-outline-secondary">إعادة تعيين</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Categories -->
        <?php if (mysqli_num_rows($categories_result) > 0): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">التصنيفات</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <a href="<?php echo BASE_URL; ?>category.php?type=<?php echo $content_type_id; ?>" class="text-decoration-none">
                                جميع التصنيفات
                            </a>
                        </li>
                        <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                            <li class="list-group-item <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'active' : ''; ?>">
                                <a href="<?php echo BASE_URL; ?>category.php?type=<?php echo $content_type_id; ?>&category=<?php echo $category['id']; ?>" class="text-decoration-none">
                                    <?php echo $category['name']; ?>
                                </a>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-9">
        <!-- Content Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><?php echo $content_type['name']; ?></h1>
            <div>
                <span class="badge bg-secondary"><?php echo $total_items; ?> عنصر</span>
            </div>
        </div>

        <?php if (isset($_GET['search']) && !empty($_GET['search'])): ?>
            <div class="alert alert-info">
                نتائج البحث عن: <strong><?php echo htmlspecialchars($_GET['search']); ?></strong>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['category']) && is_numeric($_GET['category'])): ?>
            <?php
            $sql_cat_name = "SELECT name FROM categories WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql_cat_name);
            mysqli_stmt_bind_param($stmt, "i", $_GET['category']);
            mysqli_stmt_execute($stmt);
            $cat_result = mysqli_stmt_get_result($stmt);
            $cat_row = mysqli_fetch_assoc($cat_result);
            ?>
            <?php if ($cat_row): ?>
                <div class="alert alert-info">
                    تصفية حسب التصنيف: <strong><?php echo $cat_row['name']; ?></strong>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Content Grid -->
        <div class="row">
            <?php if (mysqli_num_rows($content_result) > 0): ?>
                <?php while ($content = mysqli_fetch_assoc($content_result)): ?>
                    <?php
                    $thumbnail = !empty($content['thumbnail'])
                        ? UPLOADS_URL . $content_type['folder_name'] . '/' . $content['thumbnail']
                        : BASE_URL . 'assets/images/default-thumbnail.jpg';
                    ?>
                    <div class="col-md-4 col-sm-6 mb-4">
                        <div class="card h-100">
                            <img src="<?php echo $thumbnail; ?>" class="card-img-top" alt="<?php echo $content['title']; ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $content['title']; ?></h5>
                                <p class="card-text"><?php echo truncateText($content['description'], 100); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-eye me-1"></i> <?php echo $content['views']; ?>
                                        <i class="fas fa-download ms-2 me-1"></i> <?php echo $content['downloads']; ?>
                                    </small>
                                    <small class="text-muted"><?php echo formatDate($content['created_at']); ?></small>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $content['id']; ?>" class="btn btn-primary w-100">عرض التفاصيل</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        لا يوجد محتوى متاح حاليًا.
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if ($current_page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo BASE_URL; ?>category.php?type=<?php echo $content_type_id; ?><?php echo isset($_GET['category']) ? '&category=' . $_GET['category'] : ''; ?><?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['order_by']) ? '&order_by=' . $_GET['order_by'] : ''; ?>&page=<?php echo $current_page - 1; ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);

                    if ($start_page > 1) {
                        echo '<li class="page-item"><a class="page-link" href="' . BASE_URL . 'category.php?type=' . $content_type_id . (isset($_GET['category']) ? '&category=' . $_GET['category'] : '') . (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . (isset($_GET['order_by']) ? '&order_by=' . $_GET['order_by'] : '') . '&page=1">1</a></li>';
                        if ($start_page > 2) {
                            echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                        }
                    }

                    for ($i = $start_page; $i <= $end_page; $i++) {
                        echo '<li class="page-item ' . ($i == $current_page ? 'active' : '') . '"><a class="page-link" href="' . BASE_URL . 'category.php?type=' . $content_type_id . (isset($_GET['category']) ? '&category=' . $_GET['category'] : '') . (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . (isset($_GET['order_by']) ? '&order_by=' . $_GET['order_by'] : '') . '&page=' . $i . '">' . $i . '</a></li>';
                    }

                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                        }
                        echo '<li class="page-item"><a class="page-link" href="' . BASE_URL . 'category.php?type=' . $content_type_id . (isset($_GET['category']) ? '&category=' . $_GET['category'] : '') . (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . (isset($_GET['order_by']) ? '&order_by=' . $_GET['order_by'] : '') . '&page=' . $total_pages . '">' . $total_pages . '</a></li>';
                    }
                    ?>

                    <?php if ($current_page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo BASE_URL; ?>category.php?type=<?php echo $content_type_id; ?><?php echo isset($_GET['category']) ? '&category=' . $_GET['category'] : ''; ?><?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['order_by']) ? '&order_by=' . $_GET['order_by'] : ''; ?>&page=<?php echo $current_page + 1; ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
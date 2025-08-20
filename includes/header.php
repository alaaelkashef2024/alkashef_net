<?php
// بدء الجلسة
session_start();

// تضمين الملفات المطلوبة
require_once 'config.php';
require_once 'functions.php';

// التحقق من وضع الصيانة
$current_file = basename($_SERVER['PHP_SELF']);
$maintenance_exempt_files = ['maintenance.php', 'login.php', 'logout.php'];

// إذا كان الموقع في وضع الصيانة والمستخدم ليس مديرًا والصفحة الحالية ليست من الصفحات المستثناة
if (isMaintenanceMode() && (!isLoggedIn() || $_SESSION['user_type'] != USER_ADMIN) && !in_array($current_file, $maintenance_exempt_files)) {
    redirect(BASE_URL . 'maintenance.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - الكاشف نت' : 'الكاشف نت'; ?></title>
    <!-- Bootstrap RTL CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <?php if (isset($extra_css)) echo $extra_css; ?>
    <style>
        /* تعديل موضع القائمة المنسدلة لتفتح من اليمين */
        .offcanvas.offcanvas-start {
            right: 0;
            left: auto;
            transform: translateX(100%);
        }

        .offcanvas.offcanvas-start.show {
            transform: translateX(0);
        }

        /* تعديل موضع القائمة المنسدلة في الأقسام */
        .dropdown-menu {
            right: 0;
            left: auto !important;
            text-align: right;
        }

        /* تحسين عرض القائمة المنسدلة للأقسام */
        .dropdown-toggle::after {
            margin-right: 0.255em;
            margin-left: 0;
        }

        /* تعديل موضع القائمة المنسدلة في الأجهزة المحمولة */
        @media (max-width: 767.98px) {
            .navbar-nav .dropdown-menu {
                position: static !important;
                width: 100%;
                margin-top: 0.5rem;
                padding: 0.5rem 1rem;
                background-color: rgba(0, 0, 0, 0.15) !important;
            }

            /* استثناء قائمة المستخدم من التنسيقات السابقة */
            .user-dropdown .dropdown-menu {
                position: absolute !important;
                width: auto;
                right: 0;
                left: auto !important;
                top: 100% !important;
                transform: none !important;
                background-color: #343a40 !important;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            }
        }

        /* تعديل موضع الأزرار في شريط التنقل */
        .navbar .container {
            display: flex;
            flex-direction: row-reverse;
        }

        .navbar .navbar-brand {
            margin: 0 auto;
        }
    </style>
</head>

<body>
    <!-- Navbar Offcanvas Only -->
    <nav class="navbar navbar-dark bg-primary">
        <div class="container">
            <!-- شعار الموقع (في اليمين) -->
            <a class="navbar-brand order-1" href="<?php echo BASE_URL; ?>">الكاشف نت</a>

            <!-- زر القائمة المنسدلة (في اليمين) -->
            <button class="navbar-toggler order-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- قائمة المستخدم (في اليسار) -->
            <div class="order-2 d-flex">
                <?php if (isLoggedIn()): ?>

                    <!-- قائمة المستخدم المنسدلة -->
                    <div class="dropdown user-dropdown">
                        <a class="btn btn-sm btn-outline-light dropdown-toggle" href="#" id="userDropdownNav" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i> <?php echo $_SESSION['username']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end" aria-labelledby="userDropdownNav">
                            <?php if ($_SESSION['user_type'] <= USER_MODERATOR): ?>
                                <li><a class="dropdown-item" href="<?php echo ADMIN_URL; ?>">لوحة التحكم</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php">الملف الشخصي</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">تسجيل الخروج</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="dropdown">
                        <a class="btn btn-sm btn-outline-light dropdown-toggle" href="#" id="loginDropdownNav" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-sign-in-alt me-1"></i> دخول
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end" aria-labelledby="loginDropdownNav">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>login.php"><i class="fas fa-sign-in-alt me-1"></i> تسجيل الدخول</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>register.php"><i class="fas fa-user-plus me-1"></i> إنشاء حساب</a></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- قائمة Offcanvas (تفتح من اليمين) -->
            <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
                <div class="offcanvas-header bg-primary text-white">
                    <h5 class="offcanvas-title" id="offcanvasNavbarLabel">الكاشف نت</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body bg-primary text-white">
                    <!-- نموذج البحث الفوري في القائمة الجانبية -->
                    <div class="mb-4 position-relative">
                        <h5 class="mb-3">البحث في الموقع</h5>
                        <form class="d-flex" action="<?php echo BASE_URL; ?>search.php" method="GET" id="search-form">
                            <input class="form-control me-2" type="search" name="q" id="live-search-input" placeholder="ابحث هنا..." aria-label="Search" autocomplete="off">
                            <button class="btn btn-outline-light" type="submit">بحث</button>
                        </form>
                        <div id="search-results" class="position-absolute start-0 end-0 mt-1 bg-white rounded shadow-lg d-none" style="z-index: 1050; max-height: 400px; overflow-y: auto;"></div>
                    </div>

                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php' && dirname($_SERVER['PHP_SELF']) == '/alkashef_net') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>">الرئيسية</a>
                        </li>
                        <?php if (isLoggedIn()): ?>
                            <!-- تم إزالة روابط الرسائل والإشعارات -->
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                الأقسام
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <?php
                                // التحقق من وجود عمود status في جدول content_types
                                $sql_check_column = "SHOW COLUMNS FROM content_types LIKE 'status'";
                                $result_check_column = mysqli_query($conn, $sql_check_column);
                                $has_status_column = mysqli_num_rows($result_check_column) > 0;

                                // التحقق من وجود عمود icon في جدول content_types
                                $sql_check_icon = "SHOW COLUMNS FROM content_types LIKE 'icon'";
                                $result_check_icon = mysqli_query($conn, $sql_check_icon);
                                $has_icon_column = mysqli_num_rows($result_check_icon) > 0;

                                // الحصول على أنواع المحتوى
                                if ($has_status_column) {
                                    $sql_types = "SELECT * FROM content_types WHERE status = 1 ORDER BY sort_order ASC, name ASC";
                                } else {
                                    $sql_types = "SELECT * FROM content_types ORDER BY name ASC";
                                }
                                $types_result = mysqli_query($conn, $sql_types);

                                if ($types_result && mysqli_num_rows($types_result) > 0) {
                                    while ($type = mysqli_fetch_assoc($types_result)) {
                                        $icon = $has_icon_column && !empty($type['icon']) ? '<i class="fas ' . $type['icon'] . ' me-2"></i>' : '';
                                        echo '<li><a class="dropdown-item" href="' . BASE_URL . 'category.php?type=' . $type['id'] . '">' . $icon . $type['name'] . '</a></li>';
                                    }
                                } else {
                                    echo '<li><a class="dropdown-item" href="#">لا توجد أقسام</a></li>';
                                }
                                ?>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>contact.php">اتصل بنا</a>
                        </li>
                    </ul>

                    <!-- قائمة المستخدم (إذا لم يكن مسجل دخول) -->
                    <?php if (!isLoggedIn()): ?>
                        <div class="d-grid gap-2 mt-4">
                            <a class="btn btn-outline-light mb-2" href="<?php echo BASE_URL; ?>login.php">تسجيل الدخول</a>
                            <a class="btn btn-light" href="<?php echo BASE_URL; ?>register.php">إنشاء حساب</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <?php
        // عرض رسائل الجلسة إن وجدت
        if (isset($_SESSION['alert_message']) && isset($_SESSION['alert_type'])) {
            echo createAlert($_SESSION['alert_message'], $_SESSION['alert_type']);
            unset($_SESSION['alert_message']);
            unset($_SESSION['alert_type']);
        }
        ?>
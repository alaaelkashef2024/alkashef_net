<?php
// بدء الجلسة
session_start();

// تضمين الملفات المطلوبة
require_once '../includes/config.php';
require_once '../includes/functions.php';

// التحقق من وجود جدول المستخدمين
$table_exists = false;
$sql_check_table = "SHOW TABLES LIKE 'users'";
$result_check = mysqli_query($conn, $sql_check_table);
if ($result_check && mysqli_num_rows($result_check) > 0) {
    $table_exists = true;
}

// التحقق من تسجيل الدخول وصلاحيات المستخدم
if (!$table_exists) {
    // إذا لم تكن قاعدة البيانات موجودة، قم بالتوجيه إلى صفحة الإعداد
    header("Location: " . BASE_URL . "setup.php");
    exit;
} elseif (!isLoggedIn() || $_SESSION['user_type'] > USER_MODERATOR) {
    $_SESSION['alert_message'] = 'يجب تسجيل الدخول كمدير أو مشرف للوصول إلى لوحة التحكم';
    $_SESSION['alert_type'] = 'warning';
    header("Location: " . ADMIN_URL . "login.php");
    exit;
}

// الحصول على معلومات المستخدم الحالي
$current_user = getUserInfo($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - لوحة التحكم' : 'لوحة التحكم'; ?></title>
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

        /* تعديل موضع الأزرار في شريط التنقل */
        .navbar .container-fluid {
            display: flex;
        }

        .navbar .navbar-brand {
            margin: 0 auto;
        }

        /* منع تمدد شريط التنقل عند فتح القائمة المنسدلة */
        .navbar {
            height: 56px;
            overflow: visible;
        }

        .user-dropdown .dropdown-menu {
            position: absolute !important;
            z-index: 1030;
        }

        /* تعديلات خاصة بالشاشات الصغيرة */
        @media (max-width: 767.98px) {
            .navbar {
                height: auto;
                min-height: 56px;
            }

            .user-dropdown .dropdown-menu {
                position: absolute !important;
                width: auto;
                right: 0;
                left: auto !important;
                top: 100% !important;
                background-color: #343a40 !important;
            }
        }

        /* تعديل الشريط الجانبي */
        @media (min-width: 768px) {
            .sidebar {
                position: sticky;
                top: 0;
                height: calc(100vh - 48px);
                padding-top: 1rem;
                overflow-x: hidden;
                overflow-y: auto;
            }
        }

        @media (max-width: 767.98px) {
            .sidebar {
                position: fixed;
                top: 56px;
                right: 0;
                bottom: 0;
                z-index: 100;
                padding: 20px 0 0;
                box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
                width: 100%;
                max-width: 250px;
            }

            .sidebar:not(.show) {
                display: none;
            }
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <!-- شعار الموقع (في الوسط) -->
            <a class="navbar-brand order-1" href="<?php echo ADMIN_URL; ?>">لوحة التحكم</a>

            <!-- زر القائمة المنسدلة (في اليمين) -->
            <button class="navbar-toggler order-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- قائمة المستخدم والروابط (في اليسار) -->
            <div class="navbar-nav order-2 flex-row">
                <a class="nav-link d-none d-lg-block me-3" href="<?php echo BASE_URL; ?>" target="_blank">عرض الموقع</a>
                <div class="dropdown user-dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i> <?php echo $_SESSION['full_name']; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li><a class="dropdown-item" href="<?php echo ADMIN_URL; ?>profile.php">الملف الشخصي</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">تسجيل الخروج</a></li>
                    </ul>
                </div>
            </div>

            <!-- تم دمج قائمة الشريط العلوي مع القائمة الجانبية -->
        </div>
    </nav>

    <!-- القائمة الجانبية المنسدلة -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="mobileSidebarLabel">لوحة التحكم</h5>
            <button type="button" class="btn-close btn-close-white text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?php echo BASE_URL; ?>" target="_blank">
                        <i class="fas fa-globe me-2"></i> عرض الموقع
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>">
                        <i class="fas fa-tachometer-alt me-2"></i> لوحة التحكم
                    </a>
                </li>

                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('manage_users')): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>users.php">
                            <i class="fas fa-users me-2"></i> إدارة المستخدمين
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('manage_permissions')): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'permissions.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>permissions.php">
                            <i class="fas fa-key me-2"></i> إدارة الصلاحيات
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('manage_content')): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'content.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>content.php">
                            <i class="fas fa-file-alt me-2"></i> إدارة المحتوى
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['user_type'] == USER_ADMIN): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'content_types.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>content_types.php">
                            <i class="fas fa-sitemap me-2"></i> إدارة أقسام الموقع
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('manage_categories')): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>categories.php">
                            <i class="fas fa-folder me-2"></i> إدارة التصنيفات
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('manage_comments')): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'comments.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>comments.php">
                            <i class="fas fa-comments me-2"></i> إدارة التعليقات
                        </a>
                    </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>profile.php">
                        <i class="fas fa-user-cog me-2"></i> الملف الشخصي
                    </a>
                </li>

                <?php if ($_SESSION['user_type'] == USER_ADMIN): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>settings.php">
                            <i class="fas fa-cogs me-2"></i> إعدادات الموقع
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar للشاشات المتوسطة والكبيرة -->
            <div class="col-md-3 col-lg-2 d-none d-md-block bg-dark sidebar" id="sidebarMenu">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>" target="_blank">
                                <i class="fas fa-globe me-2"></i> عرض الموقع
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>">
                                <i class="fas fa-tachometer-alt me-2"></i> لوحة التحكم
                            </a>
                        </li>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('user_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>users.php">
                                    <i class="fas fa-users me-2"></i> إدارة المستخدمين
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('user_edit')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'permissions.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>permissions.php">
                                    <i class="fas fa-key me-2"></i> إدارة الصلاحيات
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('content_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'content.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>content.php">
                                    <i class="fas fa-file-alt me-2"></i> إدارة المحتوى
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('category_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'content_types.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>content_types.php">
                                    <i class="fas fa-sitemap me-2"></i> إدارة أقسام الموقع
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('category_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>categories.php">
                                    <i class="fas fa-folder me-2"></i> إدارة التصنيفات
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('comment_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'comments.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>comments.php">
                                    <i class="fas fa-comments me-2"></i> إدارة التعليقات
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>profile.php">
                                <i class="fas fa-user-cog me-2"></i> الملف الشخصي
                            </a>
                        </li>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('settings_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>settings.php">
                                    <i class="fas fa-cogs me-2"></i> إعدادات الموقع
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('maintenance_view')): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'maintenance.php') ? 'active' : ''; ?>" href="<?php echo ADMIN_URL; ?>settings.php?tab=maintenance">
                                    <i class="fas fa-tools me-2"></i> وضع الصيانة
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <?php
                // عرض رسائل الجلسة إن وجدت
                if (isset($_SESSION['alert_message']) && isset($_SESSION['alert_type'])) {
                    echo createAlert($_SESSION['alert_message'], $_SESSION['alert_type']);
                    unset($_SESSION['alert_message']);
                    unset($_SESSION['alert_type']);
                }
                ?>
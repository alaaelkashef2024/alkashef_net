<?php
// تعيين عنوان الصفحة
$page_title = 'الملف الشخصي';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    $_SESSION['alert_message'] = 'يجب تسجيل الدخول للوصول إلى الملف الشخصي';
    $_SESSION['alert_type'] = 'warning';
    redirect(BASE_URL . 'login.php');
}

$user_id = $_SESSION['user_id'];

// الحصول على معلومات المستخدم
$user_info = getUserInfo($user_id);

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = cleanInput($_POST['full_name']);
    $email = cleanInput($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($full_name)) {
        $errors[] = 'الاسم الكامل مطلوب';
    }

    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    } elseif ($email !== $user_info['email']) {
        // التحقق من وجود البريد الإلكتروني
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = 'البريد الإلكتروني مستخدم بالفعل';
        }
    }

    // التحقق من كلمة المرور الحالية إذا تم إدخالها
    if (!empty($current_password)) {
        if (!password_verify($current_password, $user_info['password'])) {
            $errors[] = 'كلمة المرور الحالية غير صحيحة';
        } elseif (empty($new_password)) {
            $errors[] = 'كلمة المرور الجديدة مطلوبة';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'كلمة المرور الجديدة يجب أن تكون على الأقل 6 أحرف';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'كلمة المرور الجديدة وتأكيدها غير متطابقين';
        }
    }

    // إذا لم تكن هناك أخطاء، قم بتحديث الملف الشخصي
    if (empty($errors)) {
        // إعداد استعلام التحديث
        if (!empty($current_password) && !empty($new_password)) {
            // تحديث المعلومات مع كلمة المرور
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssi", $full_name, $email, $hashed_password, $user_id);
        } else {
            // تحديث المعلومات بدون كلمة المرور
            $sql = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssi", $full_name, $email, $user_id);
        }

        if (mysqli_stmt_execute($stmt)) {
            // تحديث معلومات الجلسة
            $_SESSION['full_name'] = $full_name;

            // تعيين رسالة نجاح
            $_SESSION['alert_message'] = 'تم تحديث الملف الشخصي بنجاح';
            $_SESSION['alert_type'] = 'success';

            // إعادة تحميل الصفحة
            redirect(BASE_URL . 'profile.php');
        } else {
            $errors[] = 'حدث خطأ أثناء تحديث الملف الشخصي. يرجى المحاولة مرة أخرى.';
        }
    }
}

// الحصول على محتوى المستخدم
$sql_content = "SELECT c.*, ct.name as content_type_name, ct.folder_name 
               FROM content c 
               JOIN content_types ct ON c.content_type_id = ct.id 
               WHERE c.user_id = ? 
               ORDER BY c.created_at DESC";
$stmt = mysqli_prepare($conn, $sql_content);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$content_result = mysqli_stmt_get_result($stmt);

// الحصول على إحصائيات المستخدم
$sql_stats = "SELECT 
                COUNT(*) as total_content,
                SUM(views) as total_views,
                SUM(downloads) as total_downloads
              FROM content 
              WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql_stats);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$stats_result = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="profile-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-3 text-center">
                <img src="<?php echo BASE_URL; ?>assets/images/default-avatar.png" alt="<?php echo $user_info['username']; ?>" class="profile-avatar">
            </div>
            <div class="col-md-9">
                <h2><?php echo $user_info['full_name']; ?></h2>
                <p class="text-muted">@<?php echo $user_info['username']; ?></p>
                <div class="d-flex gap-3 mt-3">
                    <div class="stat-item">
                        <i class="fas fa-file-alt"></i>
                        <span><?php echo $stats['total_content'] ?? 0; ?> محتوى</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-eye"></i>
                        <span><?php echo $stats['total_views'] ?? 0; ?> مشاهدة</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-download"></i>
                        <span><?php echo $stats['total_downloads'] ?? 0; ?> تحميل</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">تحديث الملف الشخصي</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($errors) && !empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">اسم المستخدم</label>
                            <input type="text" class="form-control" id="username" value="<?php echo $user_info['username']; ?>" disabled>
                            <div class="form-text">لا يمكن تغيير اسم المستخدم.</div>
                        </div>
                        <div class="mb-3">
                            <label for="full_name" class="form-label">الاسم الكامل</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo $user_info['full_name']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo $user_info['email']; ?>" required>
                        </div>
                        <hr>
                        <h6>تغيير كلمة المرور</h6>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                            <input type="password" class="form-control" id="current_password" name="current_password">
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                            <input type="password" class="form-control" id="new_password" name="new_password">
                            <div class="form-text">كلمة المرور يجب أن تكون على الأقل 6 أحرف.</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">المحتوى الخاص بي</h5>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($content_result) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>العنوان</th>
                                        <th>النوع</th>
                                        <th>المشاهدات</th>
                                        <th>التحميلات</th>
                                        <th>الحالة</th>
                                        <th>التاريخ</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($content = mysqli_fetch_assoc($content_result)): ?>
                                        <tr>
                                            <td><?php echo $content['title']; ?></td>
                                            <td><?php echo $content['content_type_name']; ?></td>
                                            <td><?php echo $content['views']; ?></td>
                                            <td><?php echo $content['downloads']; ?></td>
                                            <td>
                                                <?php if ($content['status'] == 1): ?>
                                                    <span class="badge bg-success">منشور</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">قيد المراجعة</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo formatDate($content['created_at']); ?></td>
                                            <td>
                                                <a href="<?php echo BASE_URL; ?>content.php?id=<?php echo $content['id']; ?>" class="btn btn-sm btn-primary" title="عرض">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <p class="mb-0">لم تقم بإضافة أي محتوى حتى الآن.</p>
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
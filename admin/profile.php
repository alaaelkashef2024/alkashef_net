<?php
// تعيين عنوان الصفحة
$page_title = 'الملف الشخصي';

// تضمين ملف الرأس
require_once 'includes/header.php';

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
            redirect(ADMIN_URL . 'profile.php');
        } else {
            $errors[] = 'حدث خطأ أثناء تحديث الملف الشخصي. يرجى المحاولة مرة أخرى.';
        }
    }
}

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

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">الملف الشخصي</h1>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">معلومات المستخدم</h5>
            </div>
            <div class="card-body text-center">
                <img src="<?php echo BASE_URL; ?>assets/images/default-avatar.png" alt="<?php echo $user_info['username']; ?>" class="img-fluid rounded-circle mb-3" style="width: 150px; height: 150px;">
                <h4><?php echo $user_info['full_name']; ?></h4>
                <p class="text-muted">@<?php echo $user_info['username']; ?></p>
                <p>
                    <?php if ($user_info['user_type'] == USER_ADMIN): ?>
                        <span class="badge bg-danger">مدير</span>
                    <?php elseif ($user_info['user_type'] == USER_MODERATOR): ?>
                        <span class="badge bg-warning">مشرف</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">مستخدم</span>
                    <?php endif; ?>
                </p>
                <div class="d-flex justify-content-around mt-3">
                    <div class="text-center">
                        <h5><?php echo $stats['total_content'] ?? 0; ?></h5>
                        <small class="text-muted">محتوى</small>
                    </div>
                    <div class="text-center">
                        <h5><?php echo $stats['total_views'] ?? 0; ?></h5>
                        <small class="text-muted">مشاهدة</small>
                    </div>
                    <div class="text-center">
                        <h5><?php echo $stats['total_downloads'] ?? 0; ?></h5>
                        <small class="text-muted">تحميل</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">تعديل الملف الشخصي</h5>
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
                    <h5>تغيير كلمة المرور</h5>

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

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
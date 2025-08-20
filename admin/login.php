<?php
// بدء الجلسة
session_start();

// تضمين ملفات الإعدادات والوظائف
require_once '../includes/config.php';
require_once '../includes/functions.php';

// التحقق من وجود جدول المستخدمين
$table_exists = false;
$sql_check_table = "SHOW TABLES LIKE 'users'";
$result_check = mysqli_query($conn, $sql_check_table);
if ($result_check && mysqli_num_rows($result_check) > 0) {
    $table_exists = true;
}

// التحقق من تسجيل الدخول بالفعل
if (!$table_exists) {
    // إذا لم تكن قاعدة البيانات موجودة، قم بعرض رسالة
    $setup_required = true;
} elseif (isLoggedIn() && $_SESSION['user_type'] <= USER_MODERATOR) {
    redirect(ADMIN_URL);
}

// معالجة نموذج تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $table_exists) {
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];

    // التحقق من الحقول المطلوبة
    if (empty($username) || empty($password)) {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور';
    } else {
        // التحقق من بيانات المستخدم
        $sql = "SELECT id, username, password, full_name, user_type FROM users WHERE username = ? AND status = 1 AND user_type <= ?";
        $stmt = mysqli_prepare($conn, $sql);
        $max_user_type = USER_MODERATOR; // المدير والمشرف فقط
        mysqli_stmt_bind_param($stmt, "si", $username, $max_user_type);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);

            // التحقق من كلمة المرور
            if (password_verify($password, $user['password'])) {
                // تعيين متغيرات الجلسة
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_type'] = $user['user_type'];

                // تعيين رسالة نجاح
                $_SESSION['alert_message'] = 'تم تسجيل الدخول بنجاح';
                $_SESSION['alert_type'] = 'success';

                // إعادة التوجيه إلى لوحة التحكم
                redirect(ADMIN_URL);
            } else {
                $error = 'كلمة المرور غير صحيحة';
            }
        } else {
            $error = 'اسم المستخدم غير موجود أو ليس لديك صلاحية الوصول إلى لوحة التحكم';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - لوحة التحكم</title>
    <!-- Bootstrap RTL CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 15px;
        }

        .login-card {
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .login-header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }

        .login-body {
            padding: 20px;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="card login-card">
            <div class="login-header">
                <h3 class="mb-0">لوحة التحكم</h3>
                <p class="mb-0">تسجيل الدخول</p>
            </div>
            <div class="login-body">
                <?php if (isset($setup_required) && $setup_required): ?>
                    <div class="alert alert-warning">
                        <h4 class="alert-heading">تنبيه!</h4>
                        <p>لم يتم إعداد قاعدة البيانات بشكل صحيح. يرجى <a href="<?php echo BASE_URL; ?>setup.php" class="alert-link">النقر هنا</a> لإعداد قاعدة البيانات.</p>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="<?php echo BASE_URL; ?>setup.php" class="btn btn-primary">إعداد قاعدة البيانات</a>
                        <a href="<?php echo BASE_URL; ?>" class="btn btn-outline-secondary">العودة إلى الموقع</a>
                    </div>
                <?php else: ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">اسم المستخدم</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo isset($username) ? $username : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">كلمة المرور</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
                            <a href="<?php echo BASE_URL; ?>" class="btn btn-outline-secondary">العودة إلى الموقع</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
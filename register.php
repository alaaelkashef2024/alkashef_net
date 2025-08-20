<?php
// تعيين عنوان الصفحة
$page_title = 'إنشاء حساب جديد';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من تسجيل الدخول بالفعل
if (isLoggedIn()) {
    redirect(BASE_URL);
}

// معالجة نموذج التسجيل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = cleanInput($_POST['full_name']);

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($username)) {
        $errors[] = 'اسم المستخدم مطلوب';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'اسم المستخدم يجب أن يكون بين 3 و 50 حرفًا';
    } elseif (usernameExists($username)) {
        $errors[] = 'اسم المستخدم مستخدم بالفعل';
    }

    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    } elseif (emailExists($email)) {
        $errors[] = 'البريد الإلكتروني مستخدم بالفعل';
    }

    if (empty($password)) {
        $errors[] = 'كلمة المرور مطلوبة';
    } elseif (strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون على الأقل 6 أحرف';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'كلمة المرور وتأكيدها غير متطابقين';
    }

    if (empty($full_name)) {
        $errors[] = 'الاسم الكامل مطلوب';
    }

    // إذا لم تكن هناك أخطاء، قم بإنشاء الحساب
    if (empty($errors)) {
        // تشفير كلمة المرور
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // إدخال بيانات المستخدم
        $sql = "INSERT INTO users (username, password, email, full_name, user_type, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        $user_type = USER_NORMAL;
        $status = 1;
        mysqli_stmt_bind_param($stmt, "ssssii", $username, $hashed_password, $email, $full_name, $user_type, $status);

        if (mysqli_stmt_execute($stmt)) {
            // تعيين رسالة نجاح
            $_SESSION['alert_message'] = 'تم إنشاء الحساب بنجاح. يمكنك الآن تسجيل الدخول.';
            $_SESSION['alert_type'] = 'success';

            // إعادة التوجيه إلى صفحة تسجيل الدخول
            redirect(BASE_URL . 'login.php');
        } else {
            $errors[] = 'حدث خطأ أثناء إنشاء الحساب. يرجى المحاولة مرة أخرى.';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="auth-form">
            <h2 class="text-center mb-4">إنشاء حساب جديد</h2>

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
                    <input type="text" class="form-control" id="username" name="username" value="<?php echo isset($username) ? $username : ''; ?>" required>
                    <div class="form-text">اسم المستخدم يجب أن يكون بين 3 و 50 حرفًا.</div>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">البريد الإلكتروني</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label for="full_name" class="form-label">الاسم الكامل</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo isset($full_name) ? $full_name : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <div class="form-text">كلمة المرور يجب أن تكون على الأقل 6 أحرف.</div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">إنشاء حساب</button>
                </div>
            </form>

            <div class="mt-3 text-center">
                <p>لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a></p>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
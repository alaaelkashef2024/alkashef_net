<?php
// تعيين عنوان الصفحة
$page_title = 'تسجيل الدخول';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من تسجيل الدخول بالفعل
if (isLoggedIn()) {
    redirect(BASE_URL);
}

// معالجة نموذج تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;

    // التحقق من الحقول المطلوبة
    if (empty($username) || empty($password)) {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور';
    } else {
        // التحقق من بيانات المستخدم
        $sql = "SELECT id, username, password, full_name, user_type FROM users WHERE username = ? AND status = 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $username);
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

                // إعادة التوجيه إلى الصفحة الرئيسية
                redirect(BASE_URL);
            } else {
                $error = 'كلمة المرور غير صحيحة';
            }
        } else {
            $error = 'اسم المستخدم غير موجود أو الحساب معطل';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="auth-form">
            <h2 class="text-center mb-4">تسجيل الدخول</h2>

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
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">تذكرني</label>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
                </div>
            </form>

            <div class="mt-3 text-center">
                <p>ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a></p>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
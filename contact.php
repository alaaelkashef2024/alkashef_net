<?php
// تعيين عنوان الصفحة
$page_title = 'اتصل بنا';

// تضمين ملف الرأس
require_once 'includes/header.php';

// معالجة نموذج الاتصال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name']);
    $email = cleanInput($_POST['email']);
    $subject = cleanInput($_POST['subject']);
    $message = cleanInput($_POST['message']);

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($name)) {
        $errors[] = 'الاسم مطلوب';
    }

    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    }

    if (empty($subject)) {
        $errors[] = 'الموضوع مطلوب';
    }

    if (empty($message)) {
        $errors[] = 'الرسالة مطلوبة';
    }

    // إذا لم تكن هناك أخطاء، قم بإرسال الرسالة
    if (empty($errors)) {
        // في بيئة الإنتاج، يمكنك استخدام دالة mail() أو مكتبة PHPMailer لإرسال البريد الإلكتروني
        // هنا سنقوم فقط بتخزين الرسالة في قاعدة البيانات

        // إنشاء جدول الرسائل إذا لم يكن موجودًا
        $sql_create_table = "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        mysqli_query($conn, $sql_create_table);

        // إدخال الرسالة
        $sql = "INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $message);

        if (mysqli_stmt_execute($stmt)) {
            $success = true;

            // إعادة تعيين الحقول
            $name = $email = $subject = $message = '';
        } else {
            $errors[] = 'حدث خطأ أثناء إرسال الرسالة. يرجى المحاولة مرة أخرى.';
        }
    }
}
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0">اتصل بنا</h3>
            </div>
            <div class="card-body">
                <?php if (isset($success) && $success): ?>
                    <div class="alert alert-success">
                        <p class="mb-0">تم إرسال رسالتك بنجاح. سنقوم بالرد عليك في أقرب وقت ممكن.</p>
                    </div>
                <?php endif; ?>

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
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">الاسم</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo isset($name) ? $name : ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">الموضوع</label>
                        <input type="text" class="form-control" id="subject" name="subject" value="<?php echo isset($subject) ? $subject : ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">الرسالة</label>
                        <textarea class="form-control" id="message" name="message" rows="5" required><?php echo isset($message) ? $message : ''; ?></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">إرسال</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0">معلومات الاتصال</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5><i class="fas fa-map-marker-alt me-2"></i> العنوان</h5>
                        <p>123 شارع الرئيسي، المدينة، البلد</p>

                        <h5><i class="fas fa-phone me-2"></i> الهاتف</h5>
                        <p>+123456789</p>

                        <h5><i class="fas fa-envelope me-2"></i> البريد الإلكتروني</h5>
                        <p>info@alkashef.net</p>
                    </div>
                    <div class="col-md-6">
                        <h5><i class="fas fa-clock me-2"></i> ساعات العمل</h5>
                        <p>الأحد - الخميس: 9:00 صباحًا - 5:00 مساءً<br>
                            الجمعة - السبت: مغلق</p>

                        <h5><i class="fas fa-share-alt me-2"></i> تابعنا</h5>
                        <div class="social-links">
                            <a href="#" class="btn btn-outline-primary me-2"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="btn btn-outline-info me-2"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="btn btn-outline-danger me-2"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="btn btn-outline-danger"><i class="fab fa-youtube"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
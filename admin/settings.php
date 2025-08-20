<?php
// تعيين عنوان الصفحة
$page_title = 'إعدادات الموقع';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من صلاحية عرض الإعدادات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('settings_view')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// معالجة تحديث الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من صلاحية تعديل الإعدادات
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('settings_edit')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لتعديل إعدادات الموقع';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'settings.php');
    }
    $site_name = cleanInput($_POST['site_name']);
    $site_description = cleanInput($_POST['site_description']);
    $site_email = cleanInput($_POST['site_email']);
    $site_phone = cleanInput($_POST['site_phone']);
    $site_address = cleanInput($_POST['site_address']);
    $facebook_url = cleanInput($_POST['facebook_url']);
    $twitter_url = cleanInput($_POST['twitter_url']);
    $instagram_url = cleanInput($_POST['instagram_url']);
    $youtube_url = cleanInput($_POST['youtube_url']);
    $items_per_page = (int)$_POST['items_per_page'];
    $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
    $auto_approve_comments = isset($_POST['auto_approve_comments']) ? 1 : 0;
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $maintenance_message = cleanInput($_POST['maintenance_message']);
    $maintenance_end_date = !empty($_POST['maintenance_end_date']) ? $_POST['maintenance_end_date'] : null;

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($site_name)) {
        $errors[] = 'اسم الموقع مطلوب';
    }

    if (empty($site_email)) {
        $errors[] = 'البريد الإلكتروني للموقع مطلوب';
    } elseif (!filter_var($site_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني للموقع غير صالح';
    }

    if ($items_per_page < 1) {
        $errors[] = 'عدد العناصر في الصفحة يجب أن يكون أكبر من صفر';
    }

    // إذا لم تكن هناك أخطاء، قم بتحديث الإعدادات
    if (empty($errors)) {
        // إنشاء جدول الإعدادات إذا لم يكن موجودًا
        $sql_create_table = "CREATE TABLE IF NOT EXISTS settings (
            id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(50) NOT NULL UNIQUE,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        mysqli_query($conn, $sql_create_table);

        // تحديث الإعدادات
        $settings = [
            'site_name' => $site_name,
            'site_description' => $site_description,
            'site_email' => $site_email,
            'site_phone' => $site_phone,
            'site_address' => $site_address,
            'facebook_url' => $facebook_url,
            'twitter_url' => $twitter_url,
            'instagram_url' => $instagram_url,
            'youtube_url' => $youtube_url,
            'items_per_page' => $items_per_page,
            'allow_comments' => $allow_comments,
            'auto_approve_comments' => $auto_approve_comments,
            'maintenance_mode' => $maintenance_mode,
            'maintenance_message' => $maintenance_message,
            'maintenance_end_date' => $maintenance_end_date
        ];

        foreach ($settings as $key => $value) {
            // التحقق من وجود الإعداد
            $sql = "SELECT id FROM settings WHERE setting_key = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "s", $key);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                // تحديث الإعداد
                $sql = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $value, $key);
            } else {
                // إضافة إعداد جديد
                $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $key, $value);
            }

            mysqli_stmt_execute($stmt);
        }

        $_SESSION['alert_message'] = 'تم تحديث الإعدادات بنجاح';
        $_SESSION['alert_type'] = 'success';
        redirect(ADMIN_URL . 'settings.php');
    }
}

// التحقق من وجود جدول الإعدادات
$table_exists = false;
$sql_check_table = "SHOW TABLES LIKE 'settings'";
$result_check = mysqli_query($conn, $sql_check_table);
if ($result_check && mysqli_num_rows($result_check) > 0) {
    $table_exists = true;
}

// إنشاء جدول الإعدادات إذا لم يكن موجودًا
if (!$table_exists) {
    $sql_create_table = "CREATE TABLE IF NOT EXISTS settings (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        setting_description VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (mysqli_query($conn, $sql_create_table)) {
        // إدخال البيانات الافتراضية
        $default_settings = [
            ['site_name', 'الكاشف نت', 'اسم الموقع'],
            ['site_description', 'موقع متخصص في تقديم محتوى متنوع من أفلام، أغاني، برامج، تطبيقات، إسلاميات، ألعاب ومقالات', 'وصف الموقع'],
            ['site_email', 'info@alkashef.net', 'البريد الإلكتروني للموقع'],
            ['site_phone', '+123456789', 'رقم هاتف الموقع'],
            ['site_address', '123 شارع الرئيسي، المدينة، البلد', 'عنوان الموقع'],
            ['facebook_url', 'https://facebook.com/', 'رابط صفحة الفيسبوك'],
            ['twitter_url', 'https://twitter.com/', 'رابط حساب تويتر'],
            ['instagram_url', 'https://instagram.com/', 'رابط حساب انستغرام'],
            ['youtube_url', 'https://youtube.com/', 'رابط قناة يوتيوب'],
            ['items_per_page', '12', 'عدد العناصر في الصفحة الواحدة'],
            ['allow_comments', '1', 'السماح بالتعليقات (0: لا، 1: نعم)'],
            ['auto_approve_comments', '0', 'الموافقة التلقائية على التعليقات (0: لا، 1: نعم)'],
            ['maintenance_mode', '0', 'وضع الصيانة (0: مفعل، 1: معطل)'],
            ['maintenance_message', 'الموقع قيد الصيانة حاليًا، يرجى المحاولة لاحقًا.', 'رسالة وضع الصيانة']
        ];

        $sql_insert = "INSERT INTO settings (setting_key, setting_value, setting_description) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql_insert);

        foreach ($default_settings as $setting) {
            mysqli_stmt_bind_param($stmt, "sss", $setting[0], $setting[1], $setting[2]);
            mysqli_stmt_execute($stmt);
        }

        $table_exists = true;
    }
}

// الحصول على الإعدادات الحالية
$settings = [];

if ($table_exists) {
    $sql = "SELECT setting_key, setting_value FROM settings";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}

// تعيين القيم الافتراضية إذا لم تكن موجودة
$settings['site_name'] = $settings['site_name'] ?? 'الكاشف نت';
$settings['site_description'] = $settings['site_description'] ?? 'موقع متخصص في تقديم محتوى متنوع من أفلام، أغاني، برامج، تطبيقات، إسلاميات، ألعاب ومقالات';
$settings['site_email'] = $settings['site_email'] ?? 'info@alkashef.net';
$settings['site_phone'] = $settings['site_phone'] ?? '+123456789';
$settings['site_address'] = $settings['site_address'] ?? '123 شارع الرئيسي، المدينة، البلد';
$settings['facebook_url'] = $settings['facebook_url'] ?? 'https://facebook.com/';
$settings['twitter_url'] = $settings['twitter_url'] ?? 'https://twitter.com/';
$settings['instagram_url'] = $settings['instagram_url'] ?? 'https://instagram.com/';
$settings['youtube_url'] = $settings['youtube_url'] ?? 'https://youtube.com/';
$settings['items_per_page'] = $settings['items_per_page'] ?? 12;
$settings['allow_comments'] = $settings['allow_comments'] ?? 1;
$settings['auto_approve_comments'] = $settings['auto_approve_comments'] ?? 0;
$settings['maintenance_mode'] = $settings['maintenance_mode'] ?? 0;
$settings['maintenance_message'] = $settings['maintenance_message'] ?? 'الموقع قيد الصيانة حاليًا، يرجى المحاولة لاحقًا.';
$settings['maintenance_end_date'] = $settings['maintenance_end_date'] ?? '';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">إعدادات الموقع</h1>
</div>

<?php if (isset($errors) && !empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <ul class="nav nav-tabs mb-3" id="settingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="true">عام</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab" aria-controls="contact" aria-selected="false">معلومات الاتصال</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button" role="tab" aria-controls="social" aria-selected="false">وسائل التواصل الاجتماعي</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="comments-tab" data-bs-toggle="tab" data-bs-target="#comments" type="button" role="tab" aria-controls="comments" aria-selected="false">التعليقات</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance" type="button" role="tab" aria-controls="maintenance" aria-selected="false">الصيانة</button>
                        </li>
                    </ul>

                    <div class="tab-content" id="settingsTabsContent">
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel" aria-labelledby="general-tab">
                            <div class="mb-3">
                                <label for="site_name" class="form-label">اسم الموقع</label>
                                <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo $settings['site_name']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="site_description" class="form-label">وصف الموقع</label>
                                <textarea class="form-control" id="site_description" name="site_description" rows="3"><?php echo $settings['site_description']; ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="items_per_page" class="form-label">عدد العناصر في الصفحة</label>
                                <input type="number" class="form-control" id="items_per_page" name="items_per_page" value="<?php echo $settings['items_per_page']; ?>" min="1" required>
                            </div>
                        </div>

                        <!-- Contact Settings -->
                        <div class="tab-pane fade" id="contact" role="tabpanel" aria-labelledby="contact-tab">
                            <div class="mb-3">
                                <label for="site_email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" id="site_email" name="site_email" value="<?php echo $settings['site_email']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="site_phone" class="form-label">رقم الهاتف</label>
                                <input type="text" class="form-control" id="site_phone" name="site_phone" value="<?php echo $settings['site_phone']; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="site_address" class="form-label">العنوان</label>
                                <textarea class="form-control" id="site_address" name="site_address" rows="3"><?php echo $settings['site_address']; ?></textarea>
                            </div>
                        </div>

                        <!-- Social Media Settings -->
                        <div class="tab-pane fade" id="social" role="tabpanel" aria-labelledby="social-tab">
                            <div class="mb-3">
                                <label for="facebook_url" class="form-label">رابط فيسبوك</label>
                                <input type="url" class="form-control" id="facebook_url" name="facebook_url" value="<?php echo $settings['facebook_url']; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="twitter_url" class="form-label">رابط تويتر</label>
                                <input type="url" class="form-control" id="twitter_url" name="twitter_url" value="<?php echo $settings['twitter_url']; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="instagram_url" class="form-label">رابط انستغرام</label>
                                <input type="url" class="form-control" id="instagram_url" name="instagram_url" value="<?php echo $settings['instagram_url']; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="youtube_url" class="form-label">رابط يوتيوب</label>
                                <input type="url" class="form-control" id="youtube_url" name="youtube_url" value="<?php echo $settings['youtube_url']; ?>">
                            </div>
                        </div>

                        <!-- Comments Settings -->
                        <div class="tab-pane fade" id="comments" role="tabpanel" aria-labelledby="comments-tab">
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="allow_comments" name="allow_comments" <?php echo $settings['allow_comments'] == 1 ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="allow_comments">السماح بالتعليقات</label>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="auto_approve_comments" name="auto_approve_comments" <?php echo $settings['auto_approve_comments'] == 1 ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="auto_approve_comments">الموافقة التلقائية على التعليقات</label>
                                <div class="form-text">إذا تم تحديد هذا الخيار، سيتم نشر التعليقات تلقائيًا دون الحاجة إلى موافقة المدير.</div>
                            </div>
                        </div>

                        <!-- Maintenance Settings -->
                        <div class="tab-pane fade" id="maintenance" role="tabpanel" aria-labelledby="maintenance-tab">
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="maintenance_mode" name="maintenance_mode" <?php echo isset($settings['maintenance_mode']) && $settings['maintenance_mode'] == 1 ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="maintenance_mode">تفعيل وضع الصيانة</label>
                                <div class="form-text">عند تفعيل هذا الخيار، سيتم تحويل جميع الزوار إلى صفحة الصيانة. المدراء فقط سيمكنهم الوصول إلى الموقع.</div>
                            </div>

                            <div class="mb-3">
                                <label for="maintenance_message" class="form-label">رسالة الصيانة</label>
                                <textarea class="form-control" id="maintenance_message" name="maintenance_message" rows="3"><?php echo isset($settings['maintenance_message']) ? $settings['maintenance_message'] : 'الموقع قيد الصيانة حاليًا، يرجى المحاولة لاحقًا.'; ?></textarea>
                                <div class="form-text">هذه الرسالة ستظهر للزوار أثناء فترة الصيانة.</div>
                            </div>

                            <div class="mb-3">
                                <label for="maintenance_end_date" class="form-label">تاريخ انتهاء الصيانة (اختياري)</label>
                                <input type="datetime-local" class="form-control" id="maintenance_end_date" name="maintenance_end_date" value="<?php echo isset($settings['maintenance_end_date']) ? date('Y-m-d\TH:i', strtotime($settings['maintenance_end_date'])) : ''; ?>">
                                <div class="form-text">إذا تم تحديد تاريخ، سيتم إيقاف وضع الصيانة تلقائيًا عند هذا التاريخ. اتركه فارغًا للصيانة غير المحددة بوقت.</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">تعليمات</h5>
            </div>
            <div class="card-body">
                <p><strong>اسم الموقع:</strong> سيظهر في عنوان الصفحة وفي أماكن أخرى في الموقع.</p>
                <p><strong>وصف الموقع:</strong> وصف موجز للموقع يظهر في نتائج البحث.</p>
                <p><strong>عدد العناصر في الصفحة:</strong> عدد العناصر التي ستظهر في كل صفحة من صفحات قوائم المحتوى.</p>
                <p><strong>معلومات الاتصال:</strong> ستظهر في صفحة اتصل بنا وفي تذييل الموقع.</p>
                <p><strong>وسائل التواصل الاجتماعي:</strong> روابط حسابات الموقع على وسائل التواصل الاجتماعي.</p>
                <p><strong>إعدادات التعليقات:</strong> تحكم في كيفية عمل نظام التعليقات في الموقع.</p>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">إجراءات إضافية</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?php echo ADMIN_URL; ?>content_types.php" class="btn btn-outline-primary">إدارة أنواع المحتوى</a>
                    <a href="<?php echo ADMIN_URL; ?>backup.php" class="btn btn-outline-success">نسخ احتياطي لقاعدة البيانات</a>
                    <a href="<?php echo ADMIN_URL; ?>logs.php" class="btn btn-outline-secondary">سجلات النظام</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
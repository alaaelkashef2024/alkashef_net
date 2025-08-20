<?php
// تضمين ملف التكوين والدوال
require_once 'includes/config.php';
require_once 'includes/functions.php';

// التحقق مما إذا كان المستخدم مسجل دخول كمدير
$is_admin = isLoggedIn() && $_SESSION['user_type'] == USER_ADMIN;

// التحقق من وضع الصيانة
$maintenance_mode = getSetting('maintenance_mode', 0);
$maintenance_end_date = getSetting('maintenance_end_date', '');

// إذا كان وضع الصيانة غير مفعل أو المستخدم مدير، قم بالتحويل إلى الصفحة الرئيسية
if ($maintenance_mode != 1 || $is_admin) {
    redirect(BASE_URL);
    exit;
}

// التحقق من تاريخ انتهاء الصيانة
if (!empty($maintenance_end_date) && strtotime($maintenance_end_date) < time()) {
    // تم انتهاء وقت الصيانة، قم بإلغاء تفعيل وضع الصيانة
    updateSetting('maintenance_mode', 0);
    redirect(BASE_URL);
}

// الحصول على رسالة الصيانة
$maintenance_message = getSetting('maintenance_message', 'الموقع قيد الصيانة حاليًا، يرجى المحاولة لاحقًا.');

// تعيين عنوان الصفحة
$page_title = 'الموقع قيد الصيانة';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo getSetting('site_name', 'الكاشف نت'); ?></title>
    <!-- Bootstrap RTL CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .maintenance-container {
            max-width: 600px;
            text-align: center;
            padding: 2rem;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }

        .maintenance-icon {
            font-size: 5rem;
            color: #0d6efd;
            margin-bottom: 1.5rem;
        }

        .countdown {
            margin: 2rem 0;
            font-size: 1.2rem;
        }

        .countdown-timer {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }

        .countdown-item {
            background-color: #0d6efd;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            min-width: 80px;
        }

        .countdown-value {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .countdown-label {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        .login-link {
            margin-top: 2rem;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="maintenance-container">
            <div class="maintenance-icon">
                <i class="fas fa-tools"></i>
            </div>
            <h1 class="mb-4"><?php echo $page_title; ?></h1>
            <p class="lead"><?php echo $maintenance_message; ?></p>

            <?php if (!empty($maintenance_end_date) && strtotime($maintenance_end_date) > time()): ?>
                <div class="countdown">
                    <p>الوقت المتبقي للصيانة:</p>
                    <div class="countdown-timer" id="countdown">
                        <div class="countdown-item">
                            <div class="countdown-value" id="days">00</div>
                            <div class="countdown-label">يوم</div>
                        </div>
                        <div class="countdown-item">
                            <div class="countdown-value" id="hours">00</div>
                            <div class="countdown-label">ساعة</div>
                        </div>
                        <div class="countdown-item">
                            <div class="countdown-value" id="minutes">00</div>
                            <div class="countdown-label">دقيقة</div>
                        </div>
                        <div class="countdown-item">
                            <div class="countdown-value" id="seconds">00</div>
                            <div class="countdown-label">ثانية</div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="login-link">
                <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-primary">تسجيل الدخول</a>
            </div>
        </div>
    </div>

    <?php if (!empty($maintenance_end_date) && strtotime($maintenance_end_date) > time()): ?>
        <script>
            // تاريخ انتهاء الصيانة
            const endDate = new Date("<?php echo $maintenance_end_date; ?>").getTime();

            // تحديث العد التنازلي كل ثانية
            const countdown = setInterval(function() {
                // الوقت الحالي
                const now = new Date().getTime();

                // الفرق بين الوقت الحالي وتاريخ انتهاء الصيانة
                const distance = endDate - now;

                // حساب الأيام، الساعات، الدقائق والثواني
                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                // عرض النتيجة
                document.getElementById("days").innerHTML = days.toString().padStart(2, '0');
                document.getElementById("hours").innerHTML = hours.toString().padStart(2, '0');
                document.getElementById("minutes").innerHTML = minutes.toString().padStart(2, '0');
                document.getElementById("seconds").innerHTML = seconds.toString().padStart(2, '0');

                // إذا انتهى العد التنازلي
                if (distance < 0) {
                    clearInterval(countdown);
                    document.getElementById("countdown").innerHTML = "انتهت فترة الصيانة، جاري تحديث الصفحة...";
                    setTimeout(function() {
                        window.location.reload();
                    }, 3000);
                }
            }, 1000);
        </script>
    <?php endif; ?>
</body>

</html>
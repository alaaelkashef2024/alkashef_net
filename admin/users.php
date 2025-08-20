<?php
// تعيين عنوان الصفحة
$page_title = 'إدارة المستخدمين';

// تضمين ملف الرأس
require_once 'includes/header.php';

// التحقق من الصلاحيات
if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('user_view')) {
    $_SESSION['alert_message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['alert_type'] = 'danger';
    redirect(ADMIN_URL);
}

// تحديد الإجراء المطلوب
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// معالجة حذف المستخدم
if ($action === 'delete' && isset($_GET['id'])) {
    // التحقق من صلاحية حذف المستخدمين
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('user_delete')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لحذف المستخدمين';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    $user_id = (int)$_GET['id'];

    // التحقق من عدم حذف المستخدم الحالي
    if ($user_id === $_SESSION['user_id']) {
        $_SESSION['alert_message'] = 'لا يمكنك حذف حسابك الحالي';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    // التحقق من عدم حذف المدير الرئيسي (المستخدم رقم 1)
    if ($user_id === 1) {
        $_SESSION['alert_message'] = 'لا يمكن حذف المدير الرئيسي';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    // حذف المستخدم
    $sql = "DELETE FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);

    if (mysqli_stmt_execute($stmt)) {
        // حذف صلاحيات المستخدم أيضًا
        $sql = "DELETE FROM user_permissions WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);

        $_SESSION['alert_message'] = 'تم حذف المستخدم بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في حذف المستخدم';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'users.php');
}

// معالجة تعطيل/تفعيل المستخدم
if ($action === 'toggle_status' && isset($_GET['id'])) {
    // التحقق من صلاحية تعطيل/تفعيل المستخدمين
    if ($_SESSION['user_type'] != USER_ADMIN && !hasPermission('user_disable')) {
        $_SESSION['alert_message'] = 'ليس لديك صلاحية لتعطيل/تفعيل المستخدمين';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    $user_id = (int)$_GET['id'];

    // التحقق من عدم تعطيل المستخدم الحالي
    if ($user_id === $_SESSION['user_id']) {
        $_SESSION['alert_message'] = 'لا يمكنك تعطيل حسابك الحالي';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    // التحقق من عدم تعطيل المدير الرئيسي (المستخدم رقم 1)
    if ($user_id === 1) {
        $_SESSION['alert_message'] = 'لا يمكن تعطيل المدير الرئيسي';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    // الحصول على حالة المستخدم الحالية
    $sql = "SELECT status FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $new_status = $row['status'] == 1 ? 0 : 1;

        // تحديث حالة المستخدم
        $sql = "UPDATE users SET status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $new_status, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['alert_message'] = $new_status == 1 ? 'تم تفعيل المستخدم بنجاح' : 'تم تعطيل المستخدم بنجاح';
            $_SESSION['alert_type'] = 'success';
        } else {
            $_SESSION['alert_message'] = 'فشل في تحديث حالة المستخدم';
            $_SESSION['alert_type'] = 'danger';
        }
    } else {
        $_SESSION['alert_message'] = 'المستخدم غير موجود';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'users.php');
}

// معالجة تغيير حالة المستخدم
if ($action === 'toggle_status' && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];

    // التحقق من عدم تغيير حالة المستخدم الحالي
    if ($user_id === $_SESSION['user_id']) {
        $_SESSION['alert_message'] = 'لا يمكنك تغيير حالة حسابك الحالي';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    // التحقق من عدم تغيير حالة المدير الرئيسي (المستخدم رقم 1)
    if ($user_id === 1) {
        $_SESSION['alert_message'] = 'لا يمكن تغيير حالة المدير الرئيسي';
        $_SESSION['alert_type'] = 'danger';
        redirect(ADMIN_URL . 'users.php');
    }

    // الحصول على الحالة الحالية
    $sql = "SELECT status FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // تغيير الحالة
    $new_status = $user['status'] == 1 ? 0 : 1;
    $sql = "UPDATE users SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $new_status, $user_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['alert_message'] = 'تم تغيير حالة المستخدم بنجاح';
        $_SESSION['alert_type'] = 'success';
    } else {
        $_SESSION['alert_message'] = 'فشل في تغيير حالة المستخدم';
        $_SESSION['alert_type'] = 'danger';
    }

    redirect(ADMIN_URL . 'users.php');
}

// معالجة إضافة أو تعديل المستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $username = cleanInput($_POST['username']);
    $email = cleanInput($_POST['email']);
    $full_name = cleanInput($_POST['full_name']);
    $user_type = (int)$_POST['user_type'];
    $status = isset($_POST['status']) ? 1 : 0;
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    // التحقق من الحقول المطلوبة
    if (empty($username)) {
        $errors[] = 'اسم المستخدم مطلوب';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'اسم المستخدم يجب أن يكون بين 3 و 50 حرفًا';
    } else {
        // التحقق من وجود اسم المستخدم
        $sql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $username, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = 'اسم المستخدم مستخدم بالفعل';
        }
    }

    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    } else {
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

    if (empty($full_name)) {
        $errors[] = 'الاسم الكامل مطلوب';
    }

    // التحقق من كلمة المرور في حالة الإضافة أو تغيير كلمة المرور
    if ($user_id === 0 || !empty($password)) {
        if (empty($password)) {
            $errors[] = 'كلمة المرور مطلوبة';
        } elseif (strlen($password) < 6) {
            $errors[] = 'كلمة المرور يجب أن تكون على الأقل 6 أحرف';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'كلمة المرور وتأكيدها غير متطابقين';
        }
    }

    // التحقق من نوع المستخدم
    if ($user_type < USER_ADMIN || $user_type > USER_NORMAL) {
        $errors[] = 'نوع المستخدم غير صالح';
    }

    // إذا لم تكن هناك أخطاء، قم بإضافة أو تعديل المستخدم
    if (empty($errors)) {
        if ($user_id === 0) {
            // إضافة مستخدم جديد
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, password, email, full_name, user_type, status) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssis", $username, $hashed_password, $email, $full_name, $user_type, $status);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['alert_message'] = 'تم إضافة المستخدم بنجاح';
                $_SESSION['alert_type'] = 'success';
                redirect(ADMIN_URL . 'users.php');
            } else {
                $errors[] = 'فشل في إضافة المستخدم: ' . mysqli_error($conn);
            }
        } else {
            // تعديل مستخدم موجود
            if (!empty($password)) {
                // تحديث مع كلمة المرور
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET username = ?, password = ?, email = ?, full_name = ?, user_type = ?, status = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssssiii", $username, $hashed_password, $email, $full_name, $user_type, $status, $user_id);
            } else {
                // تحديث بدون كلمة المرور
                $sql = "UPDATE users SET username = ?, email = ?, full_name = ?, user_type = ?, status = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssiii", $username, $email, $full_name, $user_type, $status, $user_id);
            }

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['alert_message'] = 'تم تعديل المستخدم بنجاح';
                $_SESSION['alert_type'] = 'success';
                redirect(ADMIN_URL . 'users.php');
            } else {
                $errors[] = 'فشل في تعديل المستخدم: ' . mysqli_error($conn);
            }
        }
    }
}

// عرض قائمة المستخدمين
if ($action === 'list') {
    // الحصول على قائمة المستخدمين
    $sql = "SELECT * FROM users ORDER BY id";
    $result = mysqli_query($conn, $sql);
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">إدارة المستخدمين</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>users.php?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> إضافة مستخدم جديد
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم المستخدم</th>
                    <th>الاسم الكامل</th>
                    <th>البريد الإلكتروني</th>
                    <th>نوع المستخدم</th>
                    <th>الحالة</th>
                    <th>تاريخ الإنشاء</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo $user['username']; ?></td>
                        <td><?php echo $user['full_name']; ?></td>
                        <td><?php echo $user['email']; ?></td>
                        <td>
                            <?php if ($user['user_type'] == USER_ADMIN): ?>
                                <span class="badge bg-danger">مدير</span>
                            <?php elseif ($user['user_type'] == USER_MODERATOR): ?>
                                <span class="badge bg-warning">مشرف</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">مستخدم</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['status'] == 1): ?>
                                <span class="badge bg-success">نشط</span>
                            <?php else: ?>
                                <span class="badge bg-danger">معطل</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatDate($user['created_at']); ?></td>
                        <td>
                            <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('user_edit')): ?>
                                <a href="<?php echo ADMIN_URL; ?>users.php?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                            <?php endif; ?>

                            <?php if ($user['id'] != 1 && $user['id'] != $_SESSION['user_id']): ?>
                                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('user_disable')): ?>
                                    <a href="<?php echo ADMIN_URL; ?>users.php?action=toggle_status&id=<?php echo $user['id']; ?>" class="btn btn-sm <?php echo $user['status'] == 1 ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $user['status'] == 1 ? 'تعطيل' : 'تنشيط'; ?>">
                                        <i class="fas <?php echo $user['status'] == 1 ? 'fa-ban' : 'fa-check'; ?>"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if ($_SESSION['user_type'] == USER_ADMIN || hasPermission('user_delete')): ?>
                                    <a href="<?php echo ADMIN_URL; ?>users.php?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد من رغبتك في حذف هذا المستخدم؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($user['user_type'] == USER_MODERATOR && ($_SESSION['user_type'] == USER_ADMIN || hasPermission('user_edit'))): ?>
                                <a href="<?php echo ADMIN_URL; ?>permissions.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-info" title="إدارة الصلاحيات">
                                    <i class="fas fa-key"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>

                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr>
                        <td colspan="8" class="text-center">لا يوجد مستخدمين حتى الآن.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php
} elseif ($action === 'add' || $action === 'edit') {
    // إضافة أو تعديل مستخدم
    $user_id = 0;
    $username = '';
    $email = '';
    $full_name = '';
    $user_type = USER_NORMAL;
    $status = 1;

    if ($action === 'edit' && isset($_GET['id'])) {
        $user_id = (int)$_GET['id'];

        // الحصول على بيانات المستخدم
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            $_SESSION['alert_message'] = 'المستخدم غير موجود';
            $_SESSION['alert_type'] = 'danger';
            redirect(ADMIN_URL . 'users.php');
        }

        $user = mysqli_fetch_assoc($result);
        $username = $user['username'];
        $email = $user['email'];
        $full_name = $user['full_name'];
        $user_type = $user['user_type'];
        $status = $user['status'];
    }
?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?php echo $action === 'add' ? 'إضافة مستخدم جديد' : 'تعديل المستخدم'; ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="<?php echo ADMIN_URL; ?>users.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة إلى القائمة
            </a>
        </div>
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
                        <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

                        <div class="mb-3">
                            <label for="username" class="form-label">اسم المستخدم</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo $username; ?>" required>
                            <div class="form-text">اسم المستخدم يجب أن يكون بين 3 و 50 حرفًا.</div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo $email; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="full_name" class="form-label">الاسم الكامل</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo $full_name; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="user_type" class="form-label">نوع المستخدم</label>
                            <select class="form-select" id="user_type" name="user_type" required>
                                <option value="<?php echo USER_ADMIN; ?>" <?php echo $user_type == USER_ADMIN ? 'selected' : ''; ?>>مدير</option>
                                <option value="<?php echo USER_MODERATOR; ?>" <?php echo $user_type == USER_MODERATOR ? 'selected' : ''; ?>>مشرف</option>
                                <option value="<?php echo USER_NORMAL; ?>" <?php echo $user_type == USER_NORMAL ? 'selected' : ''; ?>>مستخدم عادي</option>
                            </select>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="status" name="status" <?php echo $status == 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="status">نشط</label>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">كلمة المرور</label>
                            <input type="password" class="form-control" id="password" name="password" <?php echo $action === 'add' ? 'required' : ''; ?>>
                            <div class="form-text">
                                <?php if ($action === 'edit'): ?>
                                    اتركها فارغة إذا كنت لا ترغب في تغييرها.
                                <?php else: ?>
                                    كلمة المرور يجب أن تكون على الأقل 6 أحرف.
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" <?php echo $action === 'add' ? 'required' : ''; ?>>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'add' ? 'إضافة المستخدم' : 'تعديل المستخدم'; ?>
                            </button>
                            <a href="<?php echo ADMIN_URL; ?>users.php" class="btn btn-secondary">إلغاء</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php
}

// تضمين ملف التذييل
require_once 'includes/footer.php';
?>
<?php
// index.php - صفحة Login و Register (تبويبان)
require __DIR__ . '/../includes/config.php';

// إذا كان مسجل دخول أصلاً نوديه لصفحته
if (is_logged_in()) {
    header('Location: ' . (is_admin() ? 'admin.php' : 'browse.php'));
    exit;
}

$tab   = (isset($_GET['tab']) && $_GET['tab'] == 'register') ? 'register' : 'login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ---------- تسجيل الدخول ----------
    if (($_POST['action'] ?? '') == 'login') {
        $email    = trim($_POST['email']);
        $password = $_POST['password'];

        $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'role' => $user['role']];
            header('Location: ' . ($user['role'] == 'admin' ? 'admin.php' : 'browse.php'));
            exit;
        }
        // رسالة وحدة بدون ما نحدد أي حقل غلط (FR-6)
        $error = 'Wrong email or password';
        $tab   = 'login';
    }

    // ---------- إنشاء حساب ----------
    if (($_POST['action'] ?? '') == 'register') {
        $name     = trim($_POST['name']);
        $email    = trim($_POST['email']);
        $password = $_POST['password'];
        $tab      = 'register';

        if ($name == '' || $email == '' || $password == '') {
            $error = 'Please fill in all fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters';
        } else {
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already registered';
            } else {
                $stmt = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'user']);
                $_SESSION['user'] = ['id' => $db->lastInsertId(), 'name' => $name, 'role' => 'user'];
                header('Location: browse.php');
                exit;
            }
        }
    }
}

$page  = 'login';
$title = 'Login';
require __DIR__ . '/../includes/header.php';
?>

<div class="card auth-card">
    <div class="tabs">
        <a href="index.php"              class="<?= $tab == 'login'    ? 'active' : '' ?>">Login</a>
        <a href="index.php?tab=register" class="<?= $tab == 'register' ? 'active' : '' ?>">Register</a>
    </div>

    <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>

    <?php if ($tab == 'login'): ?>
        <form method="post">
            <input type="hidden" name="action" value="login">
            <label>Email</label>
            <input type="email" name="email" placeholder="you@example.com" required>
            <label>Password</label>
            <input type="password" name="password" placeholder="Your password" required>
            <button class="btn btn-main" type="submit">Login</button>
        </form>
        <p class="hint">Demo accounts:<br>user@paws.com / user<br>admin@paws.com / admin</p>

    <?php else: ?>
        <form method="post">
            <input type="hidden" name="action" value="register">
            <label>Full name</label>
            <input type="text" name="name" placeholder="Your full name" required>
            <label>Email</label>
            <input type="email" name="email" placeholder="you@example.com" required>
            <label>Password (8+ characters)</label>
            <input type="password" name="password" placeholder="At least 8 characters" required>
            <button class="btn btn-main" type="submit">Create account</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

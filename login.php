<?php
/**
 * SmartSales - Login Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectTo('admin/dashboard.php');
}

$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($emailInput === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $pdo = getDBConnection();
        ensureDemoUserHashes($pdo);

        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$emailInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ((int)$user['is_active'] !== 1) {
                $error = 'Your account is currently deactivated. Please contact an administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']    = (int)$user['id'];
                $_SESSION['user_name']  = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role']  = $user['role'];

                setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirectTo('admin/dashboard.php');
            }
        } else {
            $error = 'Invalid email address or password.';
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | <?= e(APP_NAME) ?></title>
    <script>
    (function () {
        const saved = localStorage.getItem('ss_theme');
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = saved === 'dark' || saved === 'light' ? saved : (prefersDark ? 'dark' : 'light');
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(baseUrl('assets/css/style.css')) ?>" rel="stylesheet">
    <style>
        body.login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-color: var(--bg);
            color: var(--text);
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background-color: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .login-header {
            padding: 28px 24px 16px;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
        .brand-badge {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background-color: var(--primary-soft);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 12px;
        }
        .login-body {
            padding: 24px;
        }
        .demo-box {
            background-color: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 0.8rem;
        }
        .login-theme-btn {
            position: fixed;
            top: 16px;
            right: 16px;
        }
    </style>
</head>
<body class="login-page">
    <button type="button" class="btn-theme-toggle login-theme-btn" id="loginThemeToggle" aria-label="Toggle Light/Dark theme">
        <i class="fa-regular fa-moon" id="loginThemeIcon"></i>
        <span id="loginThemeLabel">Dark</span>
    </button>
    <div class="login-card">
        <div class="login-header">
            <div class="brand-badge">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <h1 class="h4 fw-bold text-dark mb-1">SmartSales DSS</h1>
            <p class="text-muted small mb-0">Sign in to access sales analytics &amp; decision insights</p>
        </div>

        <div class="login-body">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-1"></i><?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <?= csrfField() ?>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fa-regular fa-envelope text-muted"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($emailInput) ?>" placeholder="name@smartsales.com" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Enter your password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
                </button>
            </form>

            <!-- <div class="demo-box mt-4">
                <div class="fw-semibold text-dark mb-2">
                    <i class="fa-solid fa-key text-primary me-1"></i>Demo Login Credentials
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span><strong>Admin:</strong> <code>admin@smartsales.com</code> / <code>Admin@123</code></span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none"
                            onclick="fillDemo('admin@smartsales.com', 'Admin@123')">Use</button>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span><strong>Manager:</strong> <code>manager@smartsales.com</code> / <code>Manager@123</code></span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none"
                            onclick="fillDemo('manager@smartsales.com', 'Manager@123')">Use</button>
                </div>
            </div> -->
        </div>
    </div>

    <script>
        function fillDemo(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
        }
        (function () {
            const btn = document.getElementById('loginThemeToggle');
            const icon = document.getElementById('loginThemeIcon');
            const label = document.getElementById('loginThemeLabel');
            function sync() {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                icon.className = isDark ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
                label.textContent = isDark ? 'Light' : 'Dark';
            }
            sync();
            btn.addEventListener('click', function () {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                const next = isDark ? 'light' : 'dark';
                if (next === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.removeAttribute('data-theme');
                }
                localStorage.setItem('ss_theme', next);
                sync();
            });
        })();
    </script>
</body>
</html>

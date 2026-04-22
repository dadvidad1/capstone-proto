<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        if (empty($username) || empty($password)) {
            $error = "Please fill in all fields.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['profile_photo'] = $user['profile_photo'] ?? null;
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: user/dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafePath - Secure Login</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Modern UI CSS -->
    <link rel="stylesheet" href="assets/css/modern-dashboard.css">
    
    <style>
        body {
            background: radial-gradient(circle at top right, rgba(67, 97, 238, 0.05), transparent),
                        radial-gradient(circle at bottom left, rgba(67, 97, 238, 0.05), transparent);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .auth-card {
            max-width: 450px;
            width: 100%;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.05);
            padding: 40px;
        }
        .form-control {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-soft);
        }
        .auth-logo {
            width: 60px;
            height: 60px;
            background: var(--primary);
            color: #fff;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 20px;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
    </style>
</head>
<body>

<div class="auth-card animate-fade-in">
    <div class="text-center mb-5">
        <a href="index.php" class="text-decoration-none">
            <div class="auth-logo">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2 class="fw-bold text-dark mb-1">Safe<span>Path</span></h2>
        </a>
        <p class="text-muted">Welcome back! Please login to your account.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger border-0 rounded-4 py-3 mb-4 small animate-fade-in">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-3">
            <label class="form-label fw-600 small text-uppercase tracking-wider">Username</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-0 rounded-start-3"><i class="fas fa-user text-muted"></i></span>
                <input type="text" name="username" class="form-control border-0 bg-light rounded-end-3" placeholder="Enter your username" required>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-600 small text-uppercase tracking-wider">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-0 rounded-start-3"><i class="fas fa-lock text-muted"></i></span>
                <input type="password" name="password" class="form-control border-0 bg-light rounded-end-3" placeholder="Enter your password" required>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember">
                <label class="form-check-label small text-muted" for="remember">Remember me</label>
            </div>
            <a href="#" class="small text-primary fw-bold text-decoration-none">Forgot password?</a>
        </div>

        <button type="submit" name="login" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm mb-4">
            Sign In <i class="fas fa-arrow-right ms-2"></i>
        </button>
    </form>

    <div class="text-center">
        <p class="text-muted small mb-0">Don't have an account? <a href="register.php" class="text-primary fw-bold text-decoration-none">Create Account</a></p>
    </div>
</div>

<script>
    // Auto-hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.remove();
                }, 500);
            }, 5000);
        });
    });
</script>

</body>
</html>

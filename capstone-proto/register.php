<?php
require_once 'includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    // Simple validation
    if (empty($username) || empty($password) || empty($full_name) || empty($email)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if username or email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = "Username or Email already exists.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, phone, role) VALUES (?, ?, ?, ?, ?, 'user')");
                $stmt->execute([$username, $hashed_password, $full_name, $email, $phone]);
                $success = "Registration successful! You can now <a href='login.php'>Login</a>.";
            } catch (PDOException $e) {
                $error = "Registration failed. Please try again.";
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
    <title>SafePath - Create Account</title>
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
            padding: 40px 20px;
        }
        .auth-card {
            max-width: 600px;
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
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: #fff;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 15px;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
    </style>
</head>
<body>

<div class="auth-card animate-fade-in">
    <div class="text-center mb-4">
        <a href="index.php" class="text-decoration-none">
            <div class="auth-logo">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2 class="fw-bold text-dark mb-1">Safe<span>Path</span></h2>
        </a>
        <p class="text-muted">Join our community and stay protected.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger border-0 rounded-4 py-3 mb-4 small animate-fade-in">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success border-0 rounded-4 py-3 mb-4 small animate-fade-in">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-600 small text-uppercase tracking-wider">Full Name</label>
                <input type="text" name="full_name" class="form-control border-0 bg-light" placeholder="John Doe" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600 small text-uppercase tracking-wider">Username</label>
                <input type="text" name="username" class="form-control border-0 bg-light" placeholder="johndoe123" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600 small text-uppercase tracking-wider">Email Address</label>
                <input type="email" name="email" class="form-control border-0 bg-light" placeholder="name@example.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600 small text-uppercase tracking-wider">Phone Number</label>
                <input type="text" name="phone" class="form-control border-0 bg-light" placeholder="09123456789" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600 small text-uppercase tracking-wider">Password</label>
                <input type="password" name="password" class="form-control border-0 bg-light" placeholder="••••••••" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600 small text-uppercase tracking-wider">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control border-0 bg-light" placeholder="••••••••" required>
            </div>
        </div>

        <div class="form-check mt-4 mb-4">
            <input class="form-check-input" type="checkbox" id="terms" required>
            <label class="form-check-label small text-muted" for="terms">
                I agree to the <a href="#" class="text-primary text-decoration-none fw-bold">Terms of Service</a> and <a href="#" class="text-primary text-decoration-none fw-bold">Privacy Policy</a>.
            </label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm mb-4">
            Create Account <i class="fas fa-user-plus ms-2"></i>
        </button>
    </form>

    <div class="text-center">
        <p class="text-muted small mb-0">Already have an account? <a href="login.php" class="text-primary fw-bold text-decoration-none">Sign In</a></p>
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

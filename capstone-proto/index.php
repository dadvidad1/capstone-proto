<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafePath - AI-Driven Disaster Response & Navigation</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --dark: #1e1e2d;
            --light: #f8f9fe;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            color: var(--dark);
            overflow-x: hidden;
        }

        /* Navbar Styling */
        .navbar {
            padding: 20px 0;
            transition: all 0.3s ease;
            background: transparent;
        }
        
        .navbar.scrolled {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 12px 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--primary) !important;
        }
        
        .nav-link {
            font-weight: 600;
            color: var(--dark) !important;
            margin: 0 15px;
            font-size: 0.95rem;
        }

        /* Hero Section */
        .hero {
            padding: 160px 0 100px;
            background: radial-gradient(circle at top right, rgba(67, 97, 238, 0.05), transparent),
                        radial-gradient(circle at bottom left, rgba(67, 97, 238, 0.05), transparent);
            position: relative;
        }
        
        .hero-title {
            font-weight: 800;
            font-size: 3.5rem;
            line-height: 1.2;
            letter-spacing: -1px;
            margin-bottom: 25px;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            color: #6c757d;
            line-height: 1.8;
            margin-bottom: 40px;
        }
        
        .btn-primary {
            background: var(--primary);
            border: none;
            padding: 14px 30px;
            border-radius: 12px;
            font-weight: 700;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(67, 97, 238, 0.3);
        }

        .hero-image-container {
            position: relative;
        }
        
        .hero-image {
            width: 100%;
            border-radius: 30px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.1);
        }

        /* Features */
        .features {
            padding: 100px 0;
            background: var(--light);
        }
        
        .feature-card {
            background: #fff;
            padding: 40px;
            border-radius: 24px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            background: var(--primary);
            color: #fff;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 25px;
            box-shadow: 0 8px 16px rgba(67, 97, 238, 0.2);
        }

        /* Stats Section */
        .stats {
            padding: 80px 0;
            background: var(--primary);
            color: #fff;
        }
        
        .stat-item h2 {
            font-weight: 800;
            font-size: 3rem;
        }

        footer {
            padding: 80px 0 40px;
            background: var(--dark);
            color: rgba(255,255,255,0.6);
        }
        
        footer h5 {
            color: #fff;
            font-weight: 700;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg fixed-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href="#"><i class="fas fa-shield-alt me-2"></i>SafePath</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">Mission</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="btn btn-primary ms-lg-3" href="<?php echo $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>">Go to Dashboard</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item">
                        <a class="btn btn-primary ms-lg-3" href="register.php">Create Free Account</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-5 mb-lg-0">
                <span class="badge bg-primary-soft text-primary px-3 py-2 mb-3 rounded-pill fw-bold">Next-Gen Disaster Response</span>
                <h1 class="hero-title">Smarter Safety for Every Community.</h1>
                <p class="hero-subtitle">SafePath combines AI-driven analytics with real-time human reporting to provide the most accurate disaster navigation system ever built.</p>
                <div class="d-flex gap-3">
                    <a href="register.php" class="btn btn-primary btn-lg">Get Started Now</a>
                    <a href="#features" class="btn btn-link text-dark text-decoration-none fw-bold p-3">
                        See how it works <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image-container">
                    <img src="https://images.unsplash.com/photo-1526628953301-3e589a6a8b74?ixlib=rb-1.2.1&auto=format&fit=crop&w=1000&q=80" alt="Dashboard Preview" class="hero-image">
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="features">
    <div class="container">
        <div class="text-center mb-5 pb-3">
            <h2 class="fw-bold display-6">Powerful Features</h2>
            <p class="text-muted lead">Everything you need to stay safe during emergencies.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-map-location-dot"></i></div>
                    <h4 class="fw-bold mb-3">Live Hazard Map</h4>
                    <p class="text-muted">Interactive map showing real-time reports of floods, fires, and road closures in your area.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-robot"></i></div>
                    <h4 class="fw-bold mb-3">AI Incident Analysis</h4>
                    <p class="text-muted">Our AI categorizes and prioritizes reports to help emergency services respond where it's needed most.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-hospital-user"></i></div>
                    <h4 class="fw-bold mb-3">Safe Zones</h4>
                    <p class="text-muted">Find the nearest evacuation centers and safe routes with automated navigation guidance.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stats text-center">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4 stat-item">
                <h2>10k+</h2>
                <p class="mb-0">Reports Processed</p>
            </div>
            <div class="col-md-4 stat-item">
                <h2>100%</h2>
                <p class="mb-0">Real-time Accuracy</p>
            </div>
            <div class="col-md-4 stat-item">
                <h2>24/7</h2>
                <p class="mb-0">Monitoring Active</p>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="navbar-brand mb-3 d-block" href="#"><i class="fas fa-shield-alt me-2"></i>SafePath</a>
                <p>Empowering individuals and emergency responders with data-driven safety solutions.</p>
            </div>
            <div class="col-lg-2 ms-auto">
                <h5>Platform</h5>
                <ul class="list-unstyled">
                    <li><a href="#" class="text-decoration-none text-reset">Map</a></li>
                    <li><a href="#" class="text-decoration-none text-reset">Alerts</a></li>
                    <li><a href="#" class="text-decoration-none text-reset">Centers</a></li>
                </ul>
            </div>
            <div class="col-lg-2">
                <h5>Support</h5>
                <ul class="list-unstyled">
                    <li><a href="#" class="text-decoration-none text-reset">Help Center</a></li>
                    <li><a href="#" class="text-decoration-none text-reset">API Docs</a></li>
                    <li><a href="#" class="text-decoration-none text-reset">Privacy</a></li>
                </ul>
            </div>
        </div>
        <hr class="my-5 opacity-10">
        <div class="text-center">
            <p class="small mb-0">&copy; 2026 SafePath AI System. Built for Resilience.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            document.getElementById('mainNav').classList.add('scrolled');
        } else {
            document.getElementById('mainNav').classList.remove('scrolled');
        }
    });
</script>
</body>
</html>

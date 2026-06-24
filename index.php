<?php
// /index.php
// Landing page for Federal University Dutse Result SMS portal

require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Federal University Dutse (FUD) - Academic Result SMS Portal</title>
    
    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --fud-green: #006633;
            --fud-green-dark: #004d26;
            --fud-gold: #C9A227;
            --fud-gold-hover: #e0b42b;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Navbar Styling */
        .fud-navbar {
            background-color: var(--fud-green-dark);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            padding: 10px 0;
            z-index: 1030;
        }
        
        .navbar-brand img {
            height: 50px;
            margin-right: 15px;
        }
        
        .navbar-brand span {
            color: var(--fud-gold);
            font-weight: 700;
            font-size: 1.4rem;
            letter-spacing: 0.5px;
        }

        .nav-link {
            color: #ffffff !important;
            font-weight: 500;
            padding: 10px 20px !important;
            transition: color 0.3s ease;
        }

        .nav-link:hover {
            color: var(--fud-gold) !important;
        }

        .btn-nav-login {
            background-color: var(--fud-gold);
            color: #0b1a10 !important;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 24px !important;
            margin-left: 15px;
            transition: all 0.3s ease;
        }

        .btn-nav-login:hover {
            background-color: var(--fud-gold-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(201, 162, 39, 0.3);
        }

        /* Hero Section Styling */
        .landing-hero {
            background: linear-gradient(135deg, #0b1a10 0%, #004d26 100%);
            flex: 1;
            display: flex;
            align-items: center;
            position: relative;
            padding: 60px 0;
            z-index: 1;
        }
        
        .fud-logo-hero {
            width: 140px;
            height: auto;
            margin-bottom: 24px;
            filter: drop-shadow(0 4px 10px rgba(201, 162, 39, 0.4));
        }

        .hero-title {
            font-size: 2.8rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #ffffff 40%, var(--fud-gold) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-accent-bar {
            width: 80px;
            height: 4px;
            background-color: var(--fud-gold);
            margin: 20px 0;
            border-radius: 2px;
        }
        
        .portal-btn {
            padding: 16px 32px;
            font-weight: 700;
            font-size: 1.05rem;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            gap: 12px;
            position: relative;
            z-index: 10;
            text-decoration: none;
        }

        .portal-btn-student {
            background-color: var(--fud-gold);
            color: #0b1a10;
            border: 2px solid var(--fud-gold);
        }

        .portal-btn-student:hover {
            background-color: var(--fud-gold-hover);
            border-color: var(--fud-gold-hover);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(201, 162, 39, 0.3);
            color: #0b1a10;
        }

        .portal-btn-admin {
            background-color: transparent;
            color: #ffffff;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .portal-btn-admin:hover {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: #ffffff;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(255, 255, 255, 0.05);
            color: #ffffff;
        }

        .feature-icon-wrapper {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background-color: rgba(201, 162, 39, 0.15);
            color: var(--fud-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 16px;
        }

        /* Footer Styling */
        .site-footer {
            background-color: #05120a;
            color: #a0aec0;
            padding: 40px 0 20px;
            border-top: 3px solid var(--fud-gold);
        }

        .footer-heading {
            color: #ffffff;
            font-weight: 700;
            margin-bottom: 20px;
            font-size: 1.2rem;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: #a0aec0;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--fud-gold);
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: rgba(255,255,255,0.05);
            border-radius: 50%;
            color: #ffffff;
            margin-right: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background-color: var(--fud-gold);
            color: #0b1a10;
            transform: translateY(-3px);
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 30px;
            padding-top: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg fud-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="assets/images/fud_logo.png" alt="FUD Logo" onerror="this.src='https://via.placeholder.com/50';">
            <span>FUD Portal</span>
        </a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list text-white fs-1"></i>
        </button>
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center">
                <li class="nav-item">
                    <a class="nav-link" href="#"><i class="bi bi-house-door me-1"></i> Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#"><i class="bi bi-info-circle me-1"></i> About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#"><i class="bi bi-telephone me-1"></i> Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link btn-nav-login" href="student/login.php">
                        <i class="bi bi-mortarboard me-1"></i> Student Login
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<section class="landing-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <!-- Left Side: Hero Text -->
            <div class="col-lg-7 text-center text-lg-start">
                
                <img src="assets/images/fud_logo.png" alt="Federal University Dutse Logo" class="fud-logo-hero" onerror="this.style.display='none';">
                
                <h1 class="hero-title">Federal University Dutse</h1>
                <h3 class="fw-light text-white-50">Academic Result SMS Portal</h3>
                
                <div class="d-flex justify-content-center justify-content-lg-start">
                    <div class="brand-accent-bar"></div>
                </div>
                
                <p class="lead text-white-50 mb-5 max-width-600">
                    A real-time academic records system designed to facilitate prompt, secure semester result publication, dynamic GPA compilation, and instant delivery of SMS performance sheets directly to students' mobile phones.
                </p>
                
                <div class="d-flex flex-column flex-sm-row justify-content-center justify-content-lg-start gap-4" style="position: relative; z-index: 100;">
                    <a href="student/login.php" class="portal-btn portal-btn-student shadow-lg">
                        <i class="bi bi-mortarboard-fill"></i> Student Portal Login
                    </a>
                    <a href="admin/login.php" class="portal-btn portal-btn-admin">
                        <i class="bi bi-shield-lock-fill"></i> Staff / Officer Login
                    </a>
                </div>
            </div>

            <!-- Right Side: Graphic Panel or Brief Details Card -->
            <div class="col-lg-5">
                <div class="card glass-card p-4 border-0 shadow-lg text-white" style="border-radius: var(--border-radius-md, 16px); background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border: 1px solid rgba(255,255,255,0.1) !important;">
                    <h5 class="fw-bold mb-4" style="color: var(--fud-gold);"><i class="bi bi-stars"></i> System Highlights</h5>
                    
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-chat-left-dots-fill"></i>
                        </div>
                        <div>
                            <h6 class="mb-1 fw-bold">Instant SMS Delivery</h6>
                            <small class="text-white-50">Get grades instantly on your mobile number using Termii's delivery network when results are published.</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-calculator-fill"></i>
                        </div>
                        <div>
                            <h6 class="mb-1 fw-bold">Automatic GPA Compilation</h6>
                            <small class="text-white-50">Administrators upload raw grades and the system computes individual GPAs and cumulative status (CGPA) automatically.</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-file-earmark-pdf-fill"></i>
                        </div>
                        <div>
                            <h6 class="mb-1 fw-bold">Official PDFs & Transcripts</h6>
                            <small class="text-white-50">Log into the student portal to generate printable result statements and unofficial academic transcript records.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Structured Footer -->
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <h5 class="footer-heading d-flex align-items-center">
                    <img src="assets/images/fud_logo.png" alt="FUD Logo" style="height: 30px; margin-right: 10px;">
                    Federal University Dutse
                </h5>
                <p class="mb-4 text-white-50">
                    Empowering academic excellence through prompt, secure, and accessible result delivery systems. Knowledge, Excellence & Service.
                </p>
                <div class="social-icons">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-twitter-x"></i></a>
                    <a href="#"><i class="bi bi-linkedin"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 offset-lg-1">
                <h5 class="footer-heading">Quick Links</h5>
                <ul class="footer-links">
                    <li><a href="#"><i class="bi bi-chevron-right small me-2"></i>Main University Website</a></li>
                    <li><a href="student/login.php"><i class="bi bi-chevron-right small me-2"></i>Student Portal Login</a></li>
                    <li><a href="admin/login.php"><i class="bi bi-chevron-right small me-2"></i>Staff Portal Login</a></li>
                    <li><a href="#"><i class="bi bi-chevron-right small me-2"></i>Academic Calendar</a></li>
                    <li><a href="#"><i class="bi bi-chevron-right small me-2"></i>Support Center</a></li>
                </ul>
            </div>
            
            <div class="col-lg-4 col-md-12">
                <h5 class="footer-heading">Contact Information</h5>
                <ul class="footer-links">
                    <li class="d-flex mb-3">
                        <i class="bi bi-geo-alt-fill text-white-50 me-3 mt-1"></i>
                        <span>Ibrahim Aliyu By-pass, P.M.B. 7156,<br>Dutse, Jigawa State, Nigeria.</span>
                    </li>
                    <li class="d-flex mb-3">
                        <i class="bi bi-envelope-fill text-white-50 me-3 mt-1"></i>
                        <span>info@fud.edu.ng<br>support@fud.edu.ng</span>
                    </li>
                    <li class="d-flex mb-3">
                        <i class="bi bi-telephone-fill text-white-50 me-3 mt-1"></i>
                        <span>+234 (0) 800 000 0000</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="row footer-bottom">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                &copy; <?php echo date('Y'); ?> Federal University Dutse. All Rights Reserved.
            </div>
            <div class="col-md-6 text-center text-md-end text-white-50">
                Developed for Academic Result & SMS Dispatching.
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

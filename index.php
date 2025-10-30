<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Portal for Innovation Excellence Indicator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        html, body {
            margin: 0; padding: 0; height: 100%; font-family: 'Segoe UI', sans-serif;
            background-color: #000;
        }
        .hero {
            background: url('https://devico.io/static/images/blog/key-metrics-for-evaluating-staff-augmentation-success/Key-metrics-for-evaluating-staff-augmentation-success.webp') no-repeat center center/cover;
            height: 100vh;
            color: white;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        .overlay {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.6);
            z-index: 1;
        }
        .hero-content {
            position: relative;
            z-index: 2;
            padding: 0 15px;
        }
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 6px rgba(0,0,0,0.7);
        }
        .hero h1 span {
            color: #ff5e14;
        }
        .hero p {
            font-size: 1.3rem;
            margin: 20px auto 40px;
            max-width: 650px;
            text-shadow: 0 1px 4px rgba(0,0,0,0.6);
        }
        .btn-orange {
            background-color: #ff5e14;
            border: none;
            padding: 14px 36px;
            font-size: 1.1rem;
            color: white;
            border-radius: 6px;
            margin: 0 10px;
            transition: background-color 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-orange:hover, .btn-orange:focus {
            background-color: #e94e0f;
            color: white;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.2rem;
            }
            .hero p {
                font-size: 1rem;
            }
            .btn-orange {
                padding: 12px 24px;
                font-size: 1rem;
                margin: 10px 5px;
            }
        }
    </style>
</head>
<body>
<div class="hero">
    <div class="overlay"></div>
    <div class="hero-content">
        <h1>WELCOME TO <span>INNOVATION EXCELLENCE</span></h1>
        <p>Empowering students and staff to excel through innovation, research, and contribution to excellence indicators.</p>
        <a href="login.php" class="btn-orange">Staff Login</a>
        <a href="login1.php" class="btn-orange">Student Login</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
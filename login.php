<?php
session_start();
require 'vendor/autoload.php'; 
include("includes/db_connect.php"); 

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($email === '' || $password === '') {
        $error = "Please enter both email and password.";
    } else {
        $user = $db->users->findOne(['email' => $email]);

        if ($user !== null) {
            $hashed_password = $user['password'];
            if (password_verify($password, $hashed_password)) {
                $db->users->updateOne(
                    ['_id' => $user['_id']],
                    ['$set' => ['last_login' => new MongoDB\BSON\UTCDateTime()]]
                );

                $_SESSION["user_id"] = (string)$user['_id'];
                $_SESSION["username"] = $user['username'];
                $_SESSION["role"] = $user['role'];

                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        html, body {
            height: 100%;
            margin: 0;
            background: url('https://devico.io/static/images/blog/key-metrics-for-evaluating-staff-augmentation-success/Key-metrics-for-evaluating-staff-augmentation-success.webp') no-repeat center center/cover;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            position: relative;
        }
        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(0,0,0,0.6);
            z-index: 0;
        }
        .container {
            position: relative;
            z-index: 1;
            max-width: 450px;
            background: rgba(255,255,255,0.95);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 6px 25px rgba(0,0,0,0.3);
        }
        h2 {
            color: #004085;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .form-control {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            border: 1.5px solid #ced4da;
            transition: border-color 0.3s ease;
        }
        .form-control:focus {
            border-color: #ff5e14;
            box-shadow: 0 0 8px rgba(255, 94, 20, 0.4);
            outline: none;
        }
        .btn-orange {
            background-color: #ff5e14;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.75rem 0;
            font-size: 1.1rem;
            transition: background-color 0.3s ease;
        }
        .btn-orange:hover {
            background-color: #e94e0f;
            box-shadow: 0 4px 10px rgba(233, 78, 15, 0.6);
        }
        .alert {
            border-radius: 8px;
            font-weight: 600;
            padding: 0.75rem 1rem;
            margin-bottom: 1rem;
        }
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        p.mt-3 {
            font-size: 0.95rem;
            color: #444;
            text-align: center;
        }
        p.mt-3 a {
            color: #ff5e14;
            font-weight: 600;
            text-decoration: none;
        }
        p.mt-3 a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="container">
        <h2>Login</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" />
            </div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Password" required />
            </div>
            <button type="submit" class="btn btn-orange w-100">Login</button>
        </form>

        <p class="mt-3">
            Don't have an account? 
            <a href="register_faculty.php">Register</a>  
        </p>
    </div>

</body>
</html>

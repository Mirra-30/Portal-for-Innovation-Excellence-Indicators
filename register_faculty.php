<?php
include("includes/db_connect.php");
$usersCollection = $db->users;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $email    = $_POST["email"];
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $role     = $_POST["role"];
    $existingUser = $usersCollection->findOne(['email' => $email]);

    if ($existingUser) {
        echo "<div class='alert alert-danger text-center'>Email already registered. <a href='staff.php'>Login here</a></div>";
    } else {
        $insertResult = $usersCollection->insertOne([
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);

        if ($insertResult->getInsertedCount() == 1) {
            echo "<div class='alert alert-success text-center'>Registered successfully! <a href='login1.php'>Login here</a></div>";
        } else {
            echo "<div class='alert alert-danger text-center'>Error: Registration failed.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        html, body {
            height: 100%;
            margin: 0;
            background: url('https://devico.io/static/images/blog/key-metrics-for-evaluating-staff-augmentation-success/Key-metrics-for-evaluating-staff-augmentation-success.webp') no-repeat center center/cover;
            position: relative;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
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
        h3 {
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
        .btn-primary {
            background-color: #ff5e14;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.75rem 0;
            font-size: 1.1rem;
            transition: background-color 0.3s ease;
        }
        .btn-primary:hover,
        .btn-primary:focus {
            background-color: #e94e0f;
            box-shadow: 0 4px 10px rgba(233, 78, 15, 0.6);
        }
        .alert {
            border-radius: 8px;
            font-weight: 600;
            padding: 0.75rem 1rem;
            margin-bottom: 1rem;
        }
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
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
    <h3>Register your Account</h3>

    <form method="post" novalidate>
        <input class="form-control mb-3" name="username" placeholder="Username" required>
        <input class="form-control mb-3" name="email" type="email" placeholder="Email" required>
        <input class="form-control mb-3" name="password" type="password" placeholder="Password" required>
        <input class="form-control mb-3" name="role" value="Faculty" readonly>
        <button class="btn btn-primary w-100" type="submit">Register</button>
    </form>

    <p class="mt-3">Already registered? <a href="login1.php">Login here</a>.</p>
</div>

</body>
</html>

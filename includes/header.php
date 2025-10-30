<?php
if (!isset($_SESSION)) session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .nav-item.profile-icon:hover .account-menu {
            display: block;
        }

        .account-menu {
            display: none;
            position: absolute;
            background-color: #212529;
            padding: 0.5rem 0;
            min-width: 220px;
            top: 100%;
            right: 0;
            z-index: 1000;
            border-radius: 0.25rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
        }

        .account-menu a {
            color: #fff;
            padding: 0.5rem 1rem;
            display: block;
            text-decoration: none;
        }

        .account-menu a:hover {
            background-color: #343a40;
        }

        @media (max-width: 991.98px) {
            .account-menu {
                position: static;
                box-shadow: none;
                border-radius: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="#">Innovation Portal</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto position-relative">
                <?php if (isset($_SESSION['username'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="performance.php">Activity</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="topics.php">Submit Indicator</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="view_my_indicators.php">View Submission</a>
                    </li>

                    <!-- Profile icon with menu -->
                    <li class="nav-item profile-icon position-relative">
                        <a class="nav-link" href="#"><i class="bi bi-person-circle fs-5"></i></a>
                        <div class="account-menu">
                            <a href="profile.php">Profile Management</a>
                            <a href="all_documents.php">All Submitted Documents</a>
                            <hr class="dropdown-divider bg-secondary m-0">
                            <a href="logout.php" class="text-danger">Logout</a>
                        </div>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

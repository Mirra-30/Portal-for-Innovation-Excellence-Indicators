<?php
require 'vendor/autoload.php'; 

session_start();
include 'includes/admin_header.php'; 

$client = new MongoDB\Client("mongodb://localhost:27017");
$collection = $client->selectCollection('innovation_portal', 'users');

$users = $collection->find()->toArray();

$studentCount = 0;
$facultyCount = 0;

foreach ($users as $user) {
    if (isset($user['role'])) {
        if ($user['role'] === 'Student') $studentCount++;
        elseif ($user['role'] === 'Faculty') $facultyCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Admin - Users Overview</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background-color: #f8f9fa; /* Light gray background */
            color: #212529; /* Bootstrap default text color */
            min-height: 100vh;
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 0 15px rgb(0 0 0 / 0.1);
        }
        .table thead th {
            border-bottom: 2px solid #dee2e6;
        }
        .badge-student {
            background-color: #0d6efd; /* Bootstrap primary blue */
        }
        .badge-faculty {
            background-color: #ffc107; /* Bootstrap warning yellow */
            color: #212529;
        }
        .container {
            max-width: 1200px;
        }
        .created-date {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .page-title {
            font-weight: 700;
            letter-spacing: 0.06em;
        }
    </style>
</head>
<body>

<div class="container py-5">

    <h1 class="page-title mb-4 text-center">User Management Dashboard</h1>

    <div class="row g-4 mb-5">
        <!-- User counts cards -->
        <div class="col-md-6 col-lg-3">
            <div class="card p-4 bg-white text-dark">
                <h5 class="mb-3">Total Students</h5>
                <p class="display-5 fw-bold"><?= $studentCount ?></p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card p-4 bg-white text-dark">
                <h5 class="mb-3">Total Faculty</h5>
                <p class="display-5 fw-bold"><?= $facultyCount ?></p>
            </div>
        </div>

        <div class="col-lg-6 d-flex justify-content-center align-items-center">
    <div class="card bg-white p-3 shadow-sm" style="max-width: 320px; width: 100%;">
        <h5 class="mb-3 text-center">User Role Distribution</h5>
        <canvas id="userChart" height="250"></canvas>
    </div>
</div>

    <h3 class="mb-3">All Users</h3>
    <div class="card bg-white p-3 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>MongoDB ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($users as $user): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= (string) $user['_id'] ?></td>
                            <td><?= htmlspecialchars($user['username'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                            <td>
                                <?php
                                    if (isset($user['role'])) {
                                        if ($user['role'] === 'Student') {
                                            echo '<span class="badge badge-student">Student</span>';
                                        } elseif ($user['role'] === 'Faculty') {
                                            echo '<span class="badge badge-faculty">Faculty</span>';
                                        } else {
                                            echo htmlspecialchars($user['role']);
                                        }
                                    } else {
                                        echo '-';
                                    }
                                ?>
                            </td>
                            <td class="created-date">
                                <?= isset($user['created_at']) ? date('Y-m-d H:i', strtotime($user['created_at'])) : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    const ctx = document.getElementById('userChart').getContext('2d');
    const userChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Students', 'Faculty'],
            datasets: [{
                data: [<?= $studentCount ?>, <?= $facultyCount ?>],
                backgroundColor: ['#0d6efd', '#ffc107'],
                borderColor: '#f8f9fa',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: { color: '#212529', font: { weight: 'bold', size: 14 } },
                    position: 'bottom'
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: '#fff',
                    titleColor: '#212529',
                    bodyColor: '#212529',
                    borderColor: '#dee2e6',
                    borderWidth: 1
                }
            }
        }
    });
</script>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

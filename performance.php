<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
include("includes/db_connect.php");
include("includes/header.php");

$user_id = $_SESSION["user_id"];
$documentsCollection = $client->innovation_portal->documents;
$categoryPipeline = [
    ['$match' => ['user_id' => $user_id]],
    ['$group' => ['_id' => '$category', 'count' => ['$sum' => 1]]],
];

$categoryResults = iterator_to_array($documentsCollection->aggregate($categoryPipeline));
$now = new DateTime();
$interval = new DateInterval('P7D');
$periods = [];

for ($i = 3; $i >= 0; $i--) {
    $start = (clone $now)->sub(new DateInterval('P' . (7 * $i) . 'D'));
    $start->setTime(0, 0, 0);
    $end = (clone $start)->add($interval)->sub(new DateInterval('PT1S'));

    $periods[] = [
        'start' => new MongoDB\BSON\UTCDateTime($start->getTimestamp() * 1000),
        'end' => new MongoDB\BSON\UTCDateTime($end->getTimestamp() * 1000),
        'label' => $start->format('M d'),
        'count' => 0,
    ];
}

foreach ($periods as &$period) {
    $count = $documentsCollection->countDocuments([
        'user_id' => $user_id,
        'submitted_at' => [
            '$gte' => $period['start'],
            '$lte' => $period['end']
        ]
    ]);
    $period['count'] = $count;
}
unset($period);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Your Performance</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        canvas {
            max-height: 250px !important;
        }
        .card {
            padding: 10px;
            border-radius: 1rem;
        }
        .container-sm {
            max-width: 960px;
        }
        h2 {
            font-size: 1.5rem;
        }
        h5 {
            font-size: 1.1rem;
        }
        .card:hover {
    transform: scale(1.02);
    transition: 0.3s ease-in-out;
}

    </style>
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="text-center mb-4">
        <h2 class="fw-bold">📊 Performance Overview</h2>
        <p class="text-muted">Welcome, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>. Here’s how you’ve been performing!</p>
    </div>

    <div class="row g-4">
        <!-- Documents by Category -->
        <div class="col-md-6">
            <div class="card shadow border-0 h-100">
                <div class="card-header bg-white border-bottom-0 text-center">
                    <h5 class="fw-semibold text-primary">📂 Documents by Category</h5>
                </div>
                <div class="card-body">
                    <canvas id="categoryChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>

        <!-- Weekly Submissions -->
        <div class="col-md-6">
            <div class="card shadow border-0 h-100">
                <div class="card-header bg-white border-bottom-0 text-center">
                    <h5 class="fw-semibold text-success">📅 Weekly Submission Trends</h5>
                </div>
                <div class="card-body">
                    <canvas id="weeklyChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="alert alert-info text-center rounded-3 shadow-sm">
                ✅ Your performance data is automatically updated every time you upload documents!
            </div>
        </div>
    </div>
</div>

<script>
const categoryLabels = <?= json_encode(array_map(fn($c) => $c['_id'] ?? 'Uncategorized', $categoryResults)); ?>;
const categoryData = <?= json_encode(array_map(fn($c) => $c['count'], $categoryResults)); ?>;

const weeklyLabels = <?= json_encode(array_map(fn($p) => $p['label'], $periods)); ?>;
const weeklyData = <?= json_encode(array_map(fn($p) => $p['count'], $periods)); ?>;

new Chart(document.getElementById('categoryChart'), {
    type: 'pie',
    data: {
        labels: categoryLabels,
        datasets: [{
            data: categoryData,
            backgroundColor: ['#007bff', '#28a745', '#ffc107', '#17a2b8', '#6f42c1', '#fd7e14']
        }]
    },
    options: {
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        responsive: true,
        maintainAspectRatio: false
    }
});

new Chart(document.getElementById('weeklyChart'), {
    type: 'bar',
    data: {
        labels: weeklyLabels,
        datasets: [{
            label: 'Documents Submitted',
            data: weeklyData,
            backgroundColor: '#0d6efd',
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>

</body>
</html>

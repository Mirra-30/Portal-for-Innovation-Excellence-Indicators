<?php
session_start();
require 'vendor/autoload.php';
require 'send_email.php';

if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['email'] ?? '';

$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$category = $_POST['document_type'] ?? '';
$predicted_category = $_POST['predicted_category'] ?? '';

if (empty($title) || empty($description) || empty($category) || empty($predicted_category)) {
    echo <<<HTML
    <div class="container mt-5">
        <div class="alert alert-danger" role="alert">
            <h4 class="alert-heading">Missing Required Fields!</h4>
            <p>Please fill in all required fields before submitting.</p>
            <hr>
            <a href="javascript:history.back()" class="btn btn-warning">Go Back to Form</a>
        </div>
    </div>
HTML;
    exit();
}

if (!isset($_FILES["file"]) || $_FILES["file"]["error"] !== UPLOAD_ERR_OK) {
    echo <<<HTML
    <div class="container mt-5">
        <div class="alert alert-danger" role="alert">
            <h4 class="alert-heading">File Upload Error!</h4>
            <p>Please select a valid file to upload.</p>
            <hr>
            <a href="javascript:history.back()" class="btn btn-warning">Try Again</a>
        </div>
    </div>
HTML;
    exit();
}

$target_dir = "uploads/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$filename = basename($_FILES["file"]["name"]);
$unique_prefix = time() . "_" . uniqid();
$target_file = $target_dir . $unique_prefix . "_" . $filename;

if (!move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
    echo <<<HTML
    <div class="container mt-5">
        <div class="alert alert-danger" role="alert">
            <h4 class="alert-heading">File Upload Failed!</h4>
            <p>Sorry, there was an error uploading your file.</p>
            <hr>
            <a href="javascript:history.back()" class="btn btn-warning">Try Again</a>
        </div>
    </div>
HTML;
    exit();
}

$videoTargetPath = null;
if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
    $videoTmpPath = $_FILES['video']['tmp_name'];
    $videoName = basename($_FILES['video']['name']);
    $videoTargetDir = 'uploads/videos/';
    if (!is_dir($videoTargetDir)) {
        mkdir($videoTargetDir, 0775, true);
    }
    $videoTargetPath = $videoTargetDir . uniqid() . '_' . $videoName;
    if (!move_uploaded_file($videoTmpPath, $videoTargetPath)) {
        $videoTargetPath = null; // fallback if upload fails
    }
}

try {
    $client = new MongoDB\Client("mongodb://localhost:27017");
    $db = $client->innovation_portal;
    $collection = $db->documents;

    $doc = [
        'username' => $username,
        'user_id' => $user_id,
        'type' => $category,
        'title' => $title,
        'description' => $description,
        'file_path' => $target_file,
        'submitted_at' => new MongoDB\BSON\UTCDateTime(),
        'category' => $category,
        'predicted_category' => $predicted_category,
        'status' => 'pending'
    ];

    if ($videoTargetPath) {
        $doc['video_path'] = $videoTargetPath;
    }

    $result = $collection->insertOne($doc);

} catch (Exception $e) {
    echo <<<HTML
    <div class="container mt-5">
        <div class="alert alert-danger" role="alert">
            <h4 class="alert-heading">Database Error!</h4>
            <p>Failed to save document: {$e->getMessage()}</p>
            <hr>
            <a href="submit_document.php" class="btn btn-warning">Try Again</a>
        </div>
    </div>
HTML;
    exit();
}

if ($result->getInsertedCount() == 1 && filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    $subject = "Your Document Has Been Submitted - Innovation Portal";
    $body = "
        <p>Dear $username,</p>
        <p>Your document titled <strong>" . htmlspecialchars($title) . "</strong> has been submitted successfully for review.</p>
        <p>Category: <strong>" . htmlspecialchars($category) . "</strong><br>
           Predicted Category: <strong>" . htmlspecialchars($predicted_category) . "</strong></p>
        <p>You will receive another email once the document is reviewed and approved or rejected by the admin.</p>
        <p>Thank you for your contribution!</p>
        <br>
        <p>Best Regards,<br>Innovation Portal Team</p>
    ";

    sendEmail($user_email, $subject, $body);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Submission Status - Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" />
    <meta http-equiv="refresh" content="8;url=dashboard.php" />
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <style>
        body {
            background: #f8f9fa;
            padding-top: 50px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 600px;
        }
        .success-card {
            background: #e6f4ea;  /* soft green */
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(0, 128, 0, 0.2);
            padding: 30px;
            color: #155724;  /* dark green text */
        }
        .thumbs-up {
            font-size: 6rem;
            color: #28a745;
            animation: popIn 0.8s ease forwards;
            margin-bottom: 20px;
        }
        @keyframes popIn {
            0% {
                transform: scale(0.5);
                opacity: 0;
            }
            70% {
                transform: scale(1.2);
                opacity: 1;
            }
            100% {
                transform: scale(1);
            }
        }
        .btn-group {
            margin-top: 25px;
        }
    </style>
</head>
<body>
<div class="container text-center">
<?php if ($result->getInsertedCount() == 1): ?>
    <div class="success-card">
        <i class="bi bi-hand-thumbs-up-fill thumbs-up"></i>
        <h3>🎉 Document Submitted Successfully!</h3>
        <p><strong>Title:</strong> <?= htmlspecialchars($title) ?></p>
        <p><strong>Category:</strong> <?= htmlspecialchars($category) ?></p>
        <p><strong>Predicted Category:</strong> <?= htmlspecialchars($predicted_category) ?></p>
        <p class="mt-4">You will be redirected to your dashboard in <span id="countdown">8</span> seconds.</p>
        <div class="btn-group">
            <a href="dashboard.php" class="btn btn-success me-2">Go to Dashboard Now</a>
            <a href="topics.php" class="btn btn-outline-success">Submit Another Document</a>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-danger">
        <h3><i class="bi bi-x-circle-fill"></i> Failed to Save Document</h3>
        <p>Sorry, we could not save your document at this time. Please try again later.</p>
        <a href="submit_document.php" class="btn btn-warning">Try Again</a>
    </div>
<?php endif; ?>
</div>

<script>
    let count = 8;
    const countdownEl = document.getElementById('countdown');
    if(countdownEl){
        const timer = setInterval(() => {
            count--;
            countdownEl.textContent = count;
            if (count <= 0) {
                clearInterval(timer);
                window.location.href = 'dashboard.php';
            }
        }, 1000);
    }

    window.onload = function() {
        <?php if ($result->getInsertedCount() == 1): ?>
        var duration = 3 * 1000;
        var end = Date.now() + duration;

        (function frame() {
            confetti({
                particleCount: 6,
                angle: 60,
                spread: 55,
                origin: { x: 0 }
            });
            confetti({
                particleCount: 6,
                angle: 120,
                spread: 55,
                origin: { x: 1 }
            });

            if (Date.now() < end) {
                requestAnimationFrame(frame);
            }
        })();
        <?php endif; ?>
    };
</script>
</body>
</html>

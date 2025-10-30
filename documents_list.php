<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

include("includes/db_connect.php");
include("includes/header.php");

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"] ?? 'user';

$type = $_GET['type'] ?? '';
$type = str_replace('_', ' ', $type);

$documentsCollection = $client->innovation_portal->documents;
$usersCollection = $client->innovation_portal->users;

$filter = ['type' => str_replace(' ', '_', $type)];
if ($user_role !== 'admin') {
    $filter['status'] = 'Approved';
}

$docsCursor = $documentsCollection->find($filter, ['sort' => ['submitted_at' => -1]]);
$documents = iterator_to_array($docsCursor);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($type); ?> Documents - Innovation Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
        }
        .card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
        }
        .badge-category {
            background-color: #e0f2fe;
            color: #0284c7;
            font-size: 0.75rem;
        }
        .card-title {
            font-weight: 600;
        }
        .empty-msg {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            color: #856404;
        }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <h3 class="text-center mb-4 text-primary">
        <i class="bi bi-files"></i> <?php echo htmlspecialchars($type); ?> Documents
    </h3>

    <?php if (count($documents) > 0): ?>
        <div class="row g-4">
            <?php foreach ($documents as $doc): 
                $docDate = isset($doc['submitted_at']) && $doc['submitted_at'] instanceof MongoDB\BSON\UTCDateTime
                    ? date('M d, Y', $doc['submitted_at']->toDateTime()->getTimestamp())
                    : 'Unknown date';

                $uploaderName = "Unknown User";
                if (!empty($doc['user_id'])) {
                    try {
                        $userIdObj = new MongoDB\BSON\ObjectId($doc['user_id']);
                        $userDoc = $usersCollection->findOne(['_id' => $userIdObj]);
                        if ($userDoc && isset($userDoc['full_name'])) {
                            $uploaderName = $userDoc['full_name'];
                        }
                    } catch (Exception $e) {}
                }
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge badge-category text-uppercase"><?php echo htmlspecialchars($type); ?></span>
                        <small class="text-muted"><i class="bi bi-calendar-event"></i> <?php echo $docDate; ?></small>
                    </div>
                    <h5 class="card-title mb-2">
                        <i class="bi bi-file-earmark-text"></i>
                        <?php echo htmlspecialchars($doc['title'] ?? $doc['filename'] ?? 'Untitled'); ?>
                    </h5>
                    <p class="text-muted mb-3"><i class="bi bi-person"></i> Uploaded by <strong><?php echo htmlspecialchars($uploaderName); ?></strong></p>
                    <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-box-arrow-up-right"></i> View Document
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-msg mt-4">
            <h5><i class="bi bi-exclamation-circle"></i> No documents found</h5>
            <p>No documents available in <strong><?php echo htmlspecialchars($type); ?></strong> category.</p>
        </div>
    <?php endif; ?>

    <div class="mt-5 text-center">
        <a href="all_documents.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left-circle"></i> Back to All Documents
        </a>
    </div>
</div>

</body>
</html>

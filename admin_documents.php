<?php
session_start();
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? '') !== 'admin') {
    header("Location: admin_login.php");
    exit();
}
require 'vendor/autoload.php'; 
include('includes/db_connect.php'); 
include('includes/admin_header.php');
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
$announcementsCollection = $client->innovation_portal->announcements;
$message = null;
$message_type = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_announcement'])) {
        $title = trim($_POST['title'] ?? '');
        $messageText = trim($_POST['message'] ?? '');
        $is_active = isset($_POST['is_active']) ? true : false;

        if ($title === '' || $messageText === '') {
            $message = "Title and Message are required.";
            $message_type = 'danger';
        } else {
            $announcementsCollection->insertOne([
                'title' => $title,
                'message' => $messageText,
                'is_active' => $is_active,
                'created_at' => new UTCDateTime()
            ]);
            $message = "Announcement added successfully.";
            $message_type = 'success';
        }
    }
    if (isset($_POST['toggle_status']) || isset($_POST['delete_announcement'])) {
        $id = null;
        try {
            $id = new ObjectId($_POST['announcement_id']);
        } catch (Exception $e) {
            $message = "Invalid announcement ID.";
            $message_type = 'danger';
        }

        if ($id) {
            if (isset($_POST['toggle_status'])) {
                $announcement = $announcementsCollection->findOne(['_id' => $id]);
                if ($announcement) {
                    $newStatus = empty($announcement['is_active']) ? true : false;
                    $announcementsCollection->updateOne(
                        ['_id' => $id],
                        ['$set' => ['is_active' => $newStatus]]
                    );
                    $message = "Announcement status updated.";
                    $message_type = 'success';
                }
            }

            if (isset($_POST['delete_announcement'])) {
                $announcementsCollection->deleteOne(['_id' => $id]);
                $message = "Announcement deleted.";
                $message_type = 'success';
            }
        }
    }
}
$announcements = $announcementsCollection->find([], ['sort' => ['created_at' => -1]]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Admin - Manage Announcements</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container py-4">
    <h2 class="mb-4">Admin - Manage Announcements</h2>

    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($message_type) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <div class="card mb-4">
        <div class="card-header">Add New Announcement</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="add_announcement" value="1" />
                <div class="col-md-6">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" required />
                </div>
                <div class="col-md-6 d-flex align-items-center">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="is_active">
                            Active
                        </label>
                    </div>
                </div>
                <div class="col-12">
                    <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                    <textarea id="message" name="message" class="form-control" rows="3" required></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Add Announcement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Announcements List -->
    <div class="row row-cols-1 row-cols-md-2 g-4">
        <?php foreach ($announcements as $announcement): ?>
            <div class="col">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($announcement['title'] ?? 'Untitled') ?></h5>
                        <p class="card-text"><?= nl2br(htmlspecialchars($announcement['message'] ?? '')) ?></p>
                        <p>
                            <strong>Status:</strong>
                            <span class="badge bg-<?= !empty($announcement['is_active']) ? 'success' : 'secondary' ?>">
                                <?= !empty($announcement['is_active']) ? 'Active' : 'Inactive' ?>
                            </span>
                        </p>

                        <form method="post" class="d-flex gap-2">
                            <input type="hidden" name="announcement_id" value="<?= htmlspecialchars((string)$announcement['_id']) ?>" />
                            <button type="submit" name="toggle_status" class="btn btn-sm btn-outline-<?= !empty($announcement['is_active']) ? 'warning' : 'success' ?>">
                                <?= !empty($announcement['is_active']) ? 'Deactivate' : 'Activate' ?>
                            </button>
                            <button type="submit" name="delete_announcement" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this announcement?');">Delete</button>
                        </form>
                    </div>
                    <div class="card-footer text-muted small">
                        Created on: <?= isset($announcement['created_at']) && $announcement['created_at'] instanceof MongoDB\BSON\UTCDateTime
                            ? $announcement['created_at']->toDateTime()->format('Y-m-d H:i') : 'N/A' ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

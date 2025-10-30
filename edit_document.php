<?php
session_start();
require 'vendor/autoload.php';  

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

use MongoDB\BSON\ObjectId;

$client = new MongoDB\Client("mongodb://localhost:27017");
$db = $client->innovation_portal;
$collection = $db->documents;

$user_id = $_SESSION["user_id"];
$doc_id = $_GET['id'] ?? '';

// ✅ Validate ObjectId format
if (empty($doc_id) || !preg_match('/^[a-f\d]{24}$/i', $doc_id)) {
    echo "Invalid document ID.";
    exit();
}

$docObjectId = new ObjectId($doc_id);

// 🔍 Find document belonging to user
$document = $collection->findOne([
    '_id' => $docObjectId,
    'user_id' => $user_id
]);

if (!$document) {
    echo "Document not found or access denied.";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $predicted_category = trim($_POST['predicted_category']);

    if (empty($title) || empty($description) || empty($predicted_category)) {
        echo "Please fill in all required fields.";
        exit();
    }

    $file_path = $document['file_path'] ?? '';

    // 📁 Handle new file upload
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $new_filename = time() . '_' . basename($_FILES['file']['name']);
        $target_path = $upload_dir . $new_filename;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
            // Delete old file if it exists
            if (!empty($file_path) && file_exists($file_path)) {
                unlink($file_path);
            }
            $file_path = $target_path;
        } else {
            echo "Error uploading new file.";
            exit();
        }
    }

    // 🔄 Update the document
    $updateResult = $collection->updateOne(
        [
            '_id' => $docObjectId,
            'user_id' => $user_id
        ],
        [
            '$set' => [
                'title' => $title,
                'description' => $description,
                'predicted_category' => $predicted_category,
                'file_path' => $file_path,
                'submitted_at' => new MongoDB\BSON\UTCDateTime(),
                'status' => 'Pending'
            ]
        ]
    );

    if ($updateResult->getModifiedCount() === 1) {
        header("Location: view_my_indicators.php?msg=updated");
        exit();
    } else {
        echo "No changes were made or error updating document.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Document</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include("includes/header.php"); ?>

<div class="container mt-4">
    <h3>Edit Document</h3>
    <form action="" method="POST" enctype="multipart/form-data" class="mt-4">
        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($document['title']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="4" required><?= htmlspecialchars($document['description']) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Category</label>
            <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($document['category']) ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label">Predicted Category</label>
            <input type="text" name="predicted_category" class="form-control" value="<?= htmlspecialchars($document['predicted_category']) ?>" required>
        </div>

        <input type="hidden" name="type" value="<?= htmlspecialchars($document['type']) ?>">

        <div class="mb-3">
            <label class="form-label">Current File:</label><br>
            <?php if (!empty($document['file_path'])): ?>
                <a href="<?= htmlspecialchars($document['file_path']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">View Current File</a>
                <p class="mt-2"><?= basename($document['file_path']) ?></p>
            <?php else: ?>
                <span class="text-muted">No file uploaded</span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label class="form-label">Replace File (Optional)</label>
            <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx">
        </div>

        <button type="submit" class="btn btn-success">Update Document</button>
        <a href="view_my_indicators.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

</body>
</html>

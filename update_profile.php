<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'vendor/autoload.php';
include("includes/db_connect.php"); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $collection = $client->innovation_portal->users;
    $userId = $_SESSION['user_id'];

    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $updateFields = [
        'full_name' => $full_name,
        'phone' => $phone,
        'address' => $address,
    ];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['avatar']['tmp_name'];
        $fileName = $_FILES['avatar']['name'];
        $fileSize = $_FILES['avatar']['size'];
        $fileType = $_FILES['avatar']['type'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($fileExtension, $allowedfileExtensions)) {
            $uploadFileDir = 'uploads/avatars/';
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = $uploadFileDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $updateFields['avatar_url'] = $dest_path;
            } else {
                $_SESSION['error'] = "There was an error moving the uploaded file.";
                header("Location: profile.php");
                exit();
            }
        } else {
            $_SESSION['error'] = "Upload failed. Allowed file types: " . implode(", ", $allowedfileExtensions);
            header("Location: profile.php");
            exit();
        }
    }

    try {
        $result = $collection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($userId)],
            ['$set' => $updateFields]
        );
        $_SESSION['message'] = "Profile updated successfully.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid request method.";
}

header("Location: profile.php");
exit();

<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'vendor/autoload.php';
$client = new MongoDB\Client("mongodb://localhost:27017");
$collection = $client->innovation_portal->users;

$userId = $_SESSION['user_id'];
$user = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($userId)]);

$current = $_POST['current_password'];
$new     = $_POST['new_password'];
$confirm = $_POST['confirm_password'];

if (!password_verify($current, $user['password'])) {
    $_SESSION['message'] = "Current password is incorrect.";
} elseif ($new !== $confirm) {
    $_SESSION['message'] = "New passwords do not match.";
} else {
    $newHash = password_hash($new, PASSWORD_DEFAULT);
    $collection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($userId)],
        ['$set' => ['password' => $newHash]]
    );
    $_SESSION['message'] = "Password updated successfully.";
}

header("Location: profile.php");
exit();
?>

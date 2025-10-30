<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php"); 
    exit();
}

require 'vendor/autoload.php';
require_once __DIR__ . '/aiml/aiml.php'; 

use MongoDB\BSON\ObjectId;

function isValidObjectId($id) {
    return preg_match('/^[a-f\d]{24}$/i', $id) === 1;
}

$user_id = $_SESSION["user_id"];
$doc_id = $_GET['id'] ?? '';

if (empty($doc_id) || !isValidObjectId($doc_id)) {
    echo "Invalid document ID.";
    exit();
}

$docObjectId = new ObjectId($doc_id);

$client = new MongoDB\Client("mongodb://localhost:27017");
$db = $client->innovation_portal;
$collection = $db->documents;
$document = $collection->findOne([
    '_id' => $docObjectId,
    'user_id' => $user_id
]);

if (!$document) {
    echo "Document not found or access denied.";
    exit();
}

$file_path = $document['file_path'] ?? '';
$deleteResult = $collection->deleteOne([
    '_id' => $docObjectId,
    'user_id' => $user_id
]);

if ($deleteResult->getDeletedCount() === 1) {
    if (!empty($file_path) && file_exists($file_path)) {
        unlink($file_path);
    }
    $bot = new AIMLBot();
    $response = $bot->getBotResponse("DOCUMENT DELETED");

    echo "<script>alert(" . json_encode($response) . "); window.location.href='view_my_indicators.php?msg=deleted';</script>";
    exit();
} else {
    echo "Error deleting document.";
}
?>

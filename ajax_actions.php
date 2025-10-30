<?php
session_start();
header('Content-Type: application/json');
require 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$document_id = $_POST['document_id'] ?? '';

if (!$document_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing document_id']);
    exit;
}

use MongoDB\BSON\ObjectId;

$likesCol = $client->innovation_portal->likes;
$feedbackCol = $client->innovation_portal->feedback;
$usersCol = $client->innovation_portal->users;

try {
    $docIdObj = new ObjectId($document_id);
    $userIdObj = new ObjectId($user_id);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID format']);
    exit;
}

if ($action === 'like') {
    $existing = $likesCol->findOne([
        'document_id' => $docIdObj,
        'user_id' => $userIdObj
    ]);

    if (!$existing) {
        $likesCol->insertOne([
            'document_id' => $docIdObj,
            'user_id' => $userIdObj,
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);
    }

    $likeCount = $likesCol->countDocuments(['document_id' => $docIdObj]);

    echo json_encode(['status' => 'success', 'like_count' => $likeCount]);
    exit;
}

if ($action === 'feedback') {
    $feedbackText = trim($_POST['feedback'] ?? '');
    if ($feedbackText === '') {
        echo json_encode(['status' => 'error', 'message' => 'Feedback cannot be empty']);
        exit;
    }

    $feedbackCol->insertOne([
        'document_id' => $docIdObj,
        'user_id' => $userIdObj,
        'feedback' => $feedbackText,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);

    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'get_likes_feedback') {
    
    $likeCount = $likesCol->countDocuments(['document_id' => $docIdObj]);
    $feedbackCursor = $feedbackCol->find(['document_id' => $docIdObj], [
        'sort' => ['created_at' => -1]
    ]);

    $feedbackList = [];

    foreach ($feedbackCursor as $fb) {
        $userObj = null;
        try {
            $userObj = $usersCol->findOne(['_id' => $fb['user_id']]);
        } catch (Exception $e) {}

        $feedbackList[] = [
            'user' => $userObj['full_name'] ?? $userObj['username'] ?? 'Unknown',
            'text' => $fb['feedback']
        ];
    }

    echo json_encode([
        'status' => 'success',
        'likes' => $likeCount,
        'feedback' => $feedbackList
    ]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
exit;

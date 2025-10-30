<?php
session_start();

if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? '') !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include("includes/db_connect.php");
require_once("send_email.php");

use MongoDB\BSON\ObjectId;

if (!isset($_GET['id'], $_GET['action'])) {
    die("Invalid request.");
}

$id = $_GET['id'];
$action = strtolower($_GET['action']);

if (!in_array($action, ['approve', 'reject'])) {
    die("Invalid action.");
}

try {
    $docId = new ObjectId($id);
} catch (Exception $e) {
    die("Invalid document ID.");
}

$documentsCollection = $client->innovation_portal->documents;
$usersCollection = $client->innovation_portal->users;

$document = $documentsCollection->findOne(['_id' => $docId]);
if (!$document) {
    die("Document not found.");
}

$user = $usersCollection->findOne(['_id' => new ObjectId($document['user_id'])]);
$user_email = $user['email'] ?? null;
$title = htmlspecialchars($document['title'] ?? 'Your document', ENT_QUOTES, 'UTF-8');

if ($action === 'approve') {
    $documentsCollection->updateOne(
        ['_id' => $docId],
        ['$set' => ['status' => 'Approved', 'approved_at' => new MongoDB\BSON\UTCDateTime()]]
    );

    if ($user_email) {
        $subject = "Your Document Has Been Approved";
        $body = "
            <p>Dear user,</p>
            <p>Your document titled <strong>{$title}</strong> has been <strong>Approved</strong>.</p>
            <p>You may now view it in your dashboard.</p>
            <p>Regards,<br>Innovation Portal Admin</p>
        ";
        sendEmail($user_email, $subject, $body);
    }

    $_SESSION['admin_message'] = "Document approved successfully.";
} else {
   
    $documentsCollection->updateOne(
        ['_id' => $docId],
        ['$set' => ['status' => 'Rejected', 'rejected_at' => new MongoDB\BSON\UTCDateTime()]]
    );

    if ($user_email) {
        $subject = "Your Document Has Been Rejected";
        $body = "
            <p>Dear user,</p>
            <p>We regret to inform you that your document titled <strong>{$title}</strong> has been <strong>Rejected</strong>.</p>
            <p>The document remains in your dashboard for your records.</p>
            <p>Regards,<br>Innovation Portal Admin</p>
        ";
        sendEmail($user_email, $subject, $body);
    }

    $_SESSION['admin_message'] = "Document marked as rejected.";
}

header("Location: admin_dashboard.php");
exit();

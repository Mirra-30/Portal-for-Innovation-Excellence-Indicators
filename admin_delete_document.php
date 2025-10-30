<?php
session_start();

if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_role"] ?? '') !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include("includes/admin_header.php");
include("includes/db_connect.php");
use MongoDB\BSON\ObjectId;

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$id = $_GET['id'];

try {
    $docId = new ObjectId($id);
} catch (Exception $e) {
    die("Invalid document ID.");
}

$documentsCollection = $client->innovation_portal->documents;

$documentsCollection->deleteOne(['_id' => $docId]);

header("Location: admin_dashboard.php");
exit();

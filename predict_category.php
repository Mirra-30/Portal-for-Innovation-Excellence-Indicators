<?php
if (!isset($_GET['title']) || !isset($_GET['description'])) {
    echo "Error: Missing input.";
    exit;
}
$title = $_GET['title'];
$description = $_GET['description'];
$title_safe = escapeshellarg($title);
$description_safe = escapeshellarg($description);
$command = "python predict_category.py $title_safe $description_safe";
$output = shell_exec($command);
if ($output === null) {
    echo "Error: Could not run Python script.";
} else {
    echo trim($output);
}
?>

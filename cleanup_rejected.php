
<?php
require_once("includes/db_connect.php");
$collection = $client->innovation_portal->documents;
$cutoff = new MongoDB\BSON\UTCDateTime((time() - 2 * 24 * 60 * 60) * 1000);
$deleteResult = $collection->deleteMany([
    'status' => 'Rejected',
    'rejected_at' => ['$lte' => $cutoff]
]);
echo "Deleted " . $deleteResult->getDeletedCount() . " old rejected documents.\n";

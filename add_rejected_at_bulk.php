<?php
require 'vendor/autoload.php'; 

use MongoDB\Client;
use MongoDB\BSON\UTCDateTime;

try {
    $client = new Client("mongodb://localhost:27017");
    $collection = $client->innovation_portal->documents;
    $now = new UTCDateTime();
    $updateResult = $collection->updateMany(
        [
            'status' => 'Rejected',
            'rejected_at' => ['$exists' => false]  
        ],
        [
            '$set' => ['rejected_at' => $now]
        ]
    );

    echo "Updated " . $updateResult->getModifiedCount() . " documents with rejected_at timestamp.\n";

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

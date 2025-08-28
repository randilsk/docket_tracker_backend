<?php
header('Content-Type: application/json');

echo json_encode([
    'message' => 'LECO Docket Tracker API',
    'version' => '1.0.0',
    'status' => 'active',
    'endpoints' => [
        'POST /POSTDocketDetails.php' => 'Create new docket record',
        'GET /GETDocketDetails.php' => 'Get all docket records'
    ],
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
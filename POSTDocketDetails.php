<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Railway PostgreSQL connection using environment variables
        $host = $_ENV['PGHOST'] ?? getenv('PGHOST');
        $port = $_ENV['PGPORT'] ?? getenv('PGPORT') ?? '5432';
        $dbname = $_ENV['PGDATABASE'] ?? getenv('PGDATABASE');
        $user = $_ENV['PGUSER'] ?? getenv('PGUSER');
        $password = $_ENV['PGPASSWORD'] ?? getenv('PGPASSWORD');
        
        // Create connection string
        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
        
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        // Get POST data
        $depot = $_POST['Depot'] ?? '';
        $docketType = $_POST['DocketType'] ?? '';
        $imageName = $_POST['ImageName'] ?? '';
        $uploadedBy = $_POST['UploadedBy'] ?? '';
        $uploadedTime = $_POST['UploadedTime'] ?? '';
        $assignedTo = $_POST['AssignedTo'] ?? '';
        $assignedTime = $_POST['AssignedTime'] ?? null;
        $completedTime = $_POST['CompletedTime'] ?? null;
        $docketSerial = $_POST['DocketSerial'] ?? '';
        
        // Validation
        if (empty($docketType) || empty($imageName)) {
            echo json_encode([
                'success' => false,
                'error' => 'DocketType and ImageName are required'
            ]);
            exit;
        }
        
        // Insert query (PostgreSQL syntax with RETURNING)
        $sql = "INSERT INTO docketdetails (
                    depot, dockettype, imagename, uploadedby, uploadedtime, 
                    assignedto, assignedtime, completedtime, docketserial
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $depot, $docketType, $imageName, $uploadedBy, $uploadedTime,
            $assignedTo, $assignedTime, $completedTime, $docketSerial
        ]);
        
        $newId = $stmt->fetchColumn();
        
        echo json_encode([
            'success' => true,
            'id' => $newId,
            'message' => 'Docket details saved successfully',
            'data' => [
                'depot' => $depot,
                'docketType' => $docketType,
                'imageName' => $imageName,
                'uploadedBy' => $uploadedBy,
                'uploadedTime' => $uploadedTime,
                'assignedTo' => $assignedTo,
                'docketSerial' => $docketSerial
            ]
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Database error: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'General error: ' . $e->getMessage()
        ]);
    }
    
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Only POST method allowed'
    ]);
}
?>
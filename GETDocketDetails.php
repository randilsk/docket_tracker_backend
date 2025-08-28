<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    // Railway PostgreSQL connection
    $host = $_ENV['PGHOST'] ?? getenv('PGHOST');
    $port = $_ENV['PGPORT'] ?? getenv('PGPORT') ?? '5432';
    $dbname = $_ENV['PGDATABASE'] ?? getenv('PGDATABASE');
    $user = $_ENV['PGUSER'] ?? getenv('PGUSER');
    $password = $_ENV['PGPASSWORD'] ?? getenv('PGPASSWORD');
    
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // Optional query parameters
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
    $docketType = $_GET['docketType'] ?? null;
    
    // Build query with optional filtering
    $sql = "SELECT * FROM docketdetails";
    $params = [];
    
    if ($docketType) {
        $sql .= " WHERE dockettype ILIKE ?";
        $params[] = "%$docketType%";
    }
    
    $sql .= " ORDER BY id DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $results = $stmt->fetchAll();
    
    // Get total count
    $countSql = "SELECT COUNT(*) FROM docketdetails";
    $countParams = [];
    
    if ($docketType) {
        $countSql .= " WHERE dockettype ILIKE ?";
        $countParams[] = "%$docketType%";
    }
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $totalCount = $countStmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'data' => $results,
        'pagination' => [
            'total' => intval($totalCount),
            'count' => count($results),
            'limit' => $limit,
            'offset' => $offset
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
?>
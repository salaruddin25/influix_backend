<?php
require_once 'config.php';

$userId = requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

switch ($endpoint) {
    case '':
    case 'list':
        handleApplicationList();
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}

function handleApplicationList() {
    global $userId;

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }

    $pdo = getDBConnection();

    // Get user role
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user['role'] === 'brand') {
        // Brands see applications to their campaigns
        $stmt = $pdo->prepare("
            SELECT ca.*, c.name as campaign_name, c.brand_name, u.full_name as creator_name, u.email as creator_email
            FROM campaign_applications ca
            JOIN campaigns c ON ca.campaign_id = c.id
            JOIN users u ON ca.creator_id = u.id
            WHERE c.brand_id = ?
            ORDER BY ca.applied_at DESC
        ");
        $stmt->execute([$userId]);
    } else {
        // Creators see their applications
        $stmt = $pdo->prepare("
            SELECT ca.*, c.name as campaign_name, c.brand_name, c.status as campaign_status
            FROM campaign_applications ca
            JOIN campaigns c ON ca.campaign_id = c.id
            WHERE ca.creator_id = ?
            ORDER BY ca.applied_at DESC
        ");
        $stmt->execute([$userId]);
    }

    $applications = $stmt->fetchAll();

    echo json_encode($applications);
}
?>
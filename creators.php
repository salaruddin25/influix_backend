<?php
require_once 'config.php';

$userId = requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

switch ($endpoint) {
    case '':
    case 'discover':
        handleCreatorDiscovery();
        break;
    default:
        // Check if it's a creator ID
        if (is_numeric($endpoint)) {
            $creatorId = (int)$endpoint;
            handleCreatorProfile($creatorId);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
        }
        break;
}

function handleCreatorDiscovery() {
    global $userId;

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }

    // Verify user is a brand
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user['role'] !== 'brand') {
        http_response_code(403);
        echo json_encode(['error' => 'Only brands can discover creators']);
        return;
    }

    // Get query parameters for filtering
    $minFollowers = (int)($_GET['min_followers'] ?? 0);
    $location = sanitizeInput($_GET['location'] ?? '');
    $audienceType = sanitizeInput($_GET['audience_type'] ?? '');
    $limit = (int)($_GET['limit'] ?? 20);
    $offset = (int)($_GET['offset'] ?? 0);

    // Build query
    $whereConditions = ["u.role = 'creator'"];
    $params = [];

    if ($minFollowers > 0) {
        // Note: This assumes we have a followers field, but it's not in the current schema
        // You might want to add this to creator_profiles table
        // For now, we'll skip this filter
    }

    if (!empty($location)) {
        $whereConditions[] = "(cp.country LIKE ? OR cp.state LIKE ? OR cp.city LIKE ?)";
        $params[] = "%$location%";
        $params[] = "%$location%";
        $params[] = "%$location%";
    }

    if (!empty($audienceType)) {
        $whereConditions[] = "JSON_CONTAINS(cp.audience_type, ?)";
        $params[] = "\"$audienceType\"";
    }

    $whereClause = implode(' AND ', $whereConditions);

    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, cp.*
        FROM users u
        JOIN creator_profiles cp ON u.id = cp.user_id
        WHERE $whereClause
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?
    ");

    $params[] = $limit;
    $params[] = $offset;

    $stmt->execute($params);
    $creators = $stmt->fetchAll();

    // Decode JSON fields
    foreach ($creators as &$creator) {
        $creator['audience_type'] = json_decode($creator['audience_type'] ?? '[]', true);
        $creator['age_ranges'] = json_decode($creator['age_ranges'] ?? '[]', true);
        $creator['languages'] = json_decode($creator['languages'] ?? '[]', true);
    }

    echo json_encode($creators);
}

function handleCreatorProfile($creatorId) {
    global $userId;

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }

    // Verify user is a brand
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user['role'] !== 'brand') {
        http_response_code(403);
        echo json_encode(['error' => 'Only brands can view creator profiles']);
        return;
    }

    // Get creator profile
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, cp.*
        FROM users u
        JOIN creator_profiles cp ON u.id = cp.user_id
        WHERE u.id = ? AND u.role = 'creator'
    ");
    $stmt->execute([$creatorId]);
    $creator = $stmt->fetch();

    if (!$creator) {
        http_response_code(404);
        echo json_encode(['error' => 'Creator not found']);
        return;
    }

    // Decode JSON fields
    $creator['audience_type'] = json_decode($creator['audience_type'] ?? '[]', true);
    $creator['age_ranges'] = json_decode($creator['age_ranges'] ?? '[]', true);
    $creator['languages'] = json_decode($creator['languages'] ?? '[]', true);

    // Add pricing information
    $pricing = [];
    if ($creator['pricing_reel']) $pricing[] = ['type' => 'reel', 'price' => $creator['pricing_reel']];
    if ($creator['pricing_story']) $pricing[] = ['type' => 'story', 'price' => $creator['pricing_story']];
    if ($creator['pricing_static_post']) $pricing[] = ['type' => 'static_post', 'price' => $creator['pricing_static_post']];
    if ($creator['pricing_long_form_video']) $pricing[] = ['type' => 'long_form_video', 'price' => $creator['pricing_long_form_video']];

    $creator['pricing'] = $pricing;

    echo json_encode($creator);
}
?>
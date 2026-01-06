<?php
require_once 'config.php';

$userId = requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

switch ($endpoint) {
    case '':
    case 'list':
        handleCampaignList();
        break;
    case 'create':
        handleCampaignCreate();
        break;
    default:
        // Check if it's a campaign ID
        if (is_numeric($endpoint)) {
            $campaignId = (int)$endpoint;
            handleCampaignDetail($campaignId);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
        }
        break;
}

function handleCampaignList() {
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
        // Brands see their own campaigns
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   (SELECT COUNT(*) FROM campaign_applications WHERE campaign_id = c.id) as applications_count
            FROM campaigns c 
            WHERE c.brand_id = ? 
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$userId]);
    } else {
        // Creators see public campaigns they haven't applied to
        $stmt = $pdo->prepare("
            SELECT c.*, u.full_name as brand_name,
                   (SELECT COUNT(*) FROM campaign_applications WHERE campaign_id = c.id) as applications_count,
                   CASE WHEN ca.id IS NOT NULL THEN 1 ELSE 0 END as has_applied
            FROM campaigns c 
            JOIN users u ON c.brand_id = u.id
            LEFT JOIN campaign_applications ca ON c.id = ca.campaign_id AND ca.creator_id = ?
            WHERE c.visibility = 'public' 
            AND c.status = 'active'
            AND c.application_close_date >= CURDATE()
            AND ca.id IS NULL
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$userId]);
    }

    $campaigns = $stmt->fetchAll();

    // Format the response
    foreach ($campaigns as &$campaign) {
        $campaign['deliverables'] = json_decode($campaign['deliverables'], true);
        $campaign['talking_points'] = json_decode($campaign['talking_points'] ?? '[]', true);
        $campaign['hashtags'] = json_decode($campaign['hashtags'] ?? '[]', true);
        $campaign['mentions'] = json_decode($campaign['mentions'] ?? '[]', true);
        $campaign['dos'] = json_decode($campaign['dos'] ?? '[]', true);
        $campaign['donts'] = json_decode($campaign['donts'] ?? '[]', true);
    }

    echo json_encode($campaigns);
}

function handleCampaignCreate() {
    global $userId;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
        echo json_encode(['error' => 'Only brands can create campaigns']);
        return;
    }

    // Get form data
    $name = sanitizeInput($_POST['name'] ?? '');
    $brandName = sanitizeInput($_POST['brand_name'] ?? '');
    $objective = sanitizeInput($_POST['objective'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $productDescription = sanitizeInput($_POST['product_description'] ?? '');
    $platform = sanitizeInput($_POST['platform'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $applicationCloseDate = $_POST['application_close_date'] ?? '';
    $payoutPerCreator = (int)($_POST['payout_per_creator'] ?? 0);
    $slots = (int)($_POST['slots'] ?? 0);
    $minFollowers = (int)($_POST['min_followers'] ?? 0);
    $maxFollowers = (int)($_POST['max_followers'] ?? 0);
    $locationReq = sanitizeInput($_POST['location_req'] ?? '');
    $languageReq = sanitizeInput($_POST['language_req'] ?? '');
    $contentBrief = sanitizeInput($_POST['content_brief'] ?? '');
    $visibility = sanitizeInput($_POST['visibility'] ?? 'public');

    // Validation
    if (empty($name) || empty($brandName) || empty($objective) || empty($platform) || empty($startDate) || empty($endDate)) {
        http_response_code(400);
        echo json_encode(['error' => 'Required fields are missing']);
        return;
    }

    if (!in_array($objective, ['Awareness', 'Traffic', 'Sales'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid objective']);
        return;
    }

    if (!in_array($platform, ['instagram', 'youtube'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid platform']);
        return;
    }

    if (!in_array($visibility, ['public', 'private'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid visibility']);
        return;
    }

    // Handle deliverables
    $deliverables = [];
    if (isset($_POST['deliverables'])) {
        $deliverables = json_decode($_POST['deliverables'], true);
        if (!is_array($deliverables)) {
            $deliverables = [];
        }
    }

    // Handle arrays
    $talkingPoints = isset($_POST['talking_points']) ? json_decode($_POST['talking_points'], true) : [];
    $hashtags = isset($_POST['hashtags']) ? json_decode($_POST['hashtags'], true) : [];
    $mentions = isset($_POST['mentions']) ? json_decode($_POST['mentions'], true) : [];
    $dos = isset($_POST['dos']) ? json_decode($_POST['dos'], true) : [];
    $donts = isset($_POST['donts']) ? json_decode($_POST['donts'], true) : [];

    $totalBudget = $payoutPerCreator * $slots;

    // Create campaign
    $stmt = $pdo->prepare("
        INSERT INTO campaigns (
            brand_id, name, brand_name, objective, description, product_description,
            platform, deliverables, start_date, end_date, application_close_date,
            payout_per_creator, slots, total_budget, min_followers, max_followers,
            location_req, language_req, content_brief, talking_points, hashtags,
            mentions, dos, donts, app_store_link, play_store_link, website_link, visibility
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId, $name, $brandName, $objective, $description, $productDescription,
        $platform, json_encode($deliverables), $startDate, $endDate, $applicationCloseDate,
        $payoutPerCreator, $slots, $totalBudget, $minFollowers, $maxFollowers,
        $locationReq, $languageReq, $contentBrief, json_encode($talkingPoints),
        json_encode($hashtags), json_encode($mentions), json_encode($dos),
        json_encode($donts), $_POST['app_store_link'] ?? '', $_POST['play_store_link'] ?? '',
        $_POST['website_link'] ?? '', $visibility
    ]);

    $campaignId = $pdo->lastInsertId();

    echo json_encode([
        'message' => 'Campaign created successfully',
        'campaign_id' => $campaignId
    ]);
}

function handleCampaignDetail($campaignId) {
    global $userId;

    $pdo = getDBConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get campaign details
        $stmt = $pdo->prepare("
            SELECT c.*, u.full_name as brand_name,
                   (SELECT COUNT(*) FROM campaign_applications WHERE campaign_id = c.id) as applications_count,
                   CASE WHEN ca.id IS NOT NULL THEN 1 ELSE 0 END as has_applied
            FROM campaigns c 
            JOIN users u ON c.brand_id = u.id
            LEFT JOIN campaign_applications ca ON c.id = ca.campaign_id AND ca.creator_id = ?
            WHERE c.id = ?
        ");
        $stmt->execute([$userId, $campaignId]);
        $campaign = $stmt->fetch();

        if (!$campaign) {
            http_response_code(404);
            echo json_encode(['error' => 'Campaign not found']);
            return;
        }

        // Decode JSON fields
        $campaign['deliverables'] = json_decode($campaign['deliverables'], true);
        $campaign['talking_points'] = json_decode($campaign['talking_points'] ?? '[]', true);
        $campaign['hashtags'] = json_decode($campaign['hashtags'] ?? '[]', true);
        $campaign['mentions'] = json_decode($campaign['mentions'] ?? '[]', true);
        $campaign['dos'] = json_decode($campaign['dos'] ?? '[]', true);
        $campaign['donts'] = json_decode($campaign['donts'] ?? '[]', true);

        echo json_encode($campaign);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/apply') !== false) {
        // Apply to campaign
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user['role'] !== 'creator') {
            http_response_code(403);
            echo json_encode(['error' => 'Only creators can apply to campaigns']);
            return;
        }

        // Check if already applied
        $stmt = $pdo->prepare("SELECT id FROM campaign_applications WHERE campaign_id = ? AND creator_id = ?");
        $stmt->execute([$campaignId, $userId]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'Already applied to this campaign']);
            return;
        }

        // Check if campaign is still accepting applications
        $stmt = $pdo->prepare("SELECT application_close_date, status FROM campaigns WHERE id = ?");
        $stmt->execute([$campaignId]);
        $campaign = $stmt->fetch();

        if (!$campaign || $campaign['status'] !== 'active' || strtotime($campaign['application_close_date']) < time()) {
            http_response_code(400);
            echo json_encode(['error' => 'Campaign is not accepting applications']);
            return;
        }

        // Create application
        $stmt = $pdo->prepare("INSERT INTO campaign_applications (campaign_id, creator_id) VALUES (?, ?)");
        $stmt->execute([$campaignId, $userId]);

        echo json_encode(['message' => 'Application submitted successfully']);

    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
    }
}
?>
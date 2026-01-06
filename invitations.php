<?php
require_once 'config.php';

$userId = requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

switch ($endpoint) {
    case '':
    case 'list':
        handleInvitationList();
        break;
    case 'send':
        handleSendInvitation();
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}

function handleInvitationList() {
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
        // Brands see invitations they've sent
        $stmt = $pdo->prepare("
            SELECT ci.*, c.name as campaign_name, u.full_name as creator_name, u.email as creator_email
            FROM campaign_invitations ci
            JOIN campaigns c ON ci.campaign_id = c.id
            JOIN users u ON ci.creator_id = u.id
            WHERE c.brand_id = ?
            ORDER BY ci.invited_at DESC
        ");
        $stmt->execute([$userId]);
    } else {
        // Creators see invitations they've received
        $stmt = $pdo->prepare("
            SELECT ci.*, c.name as campaign_name, c.brand_name, u.full_name as brand_contact_name
            FROM campaign_invitations ci
            JOIN campaigns c ON ci.campaign_id = c.id
            JOIN users u ON c.brand_id = u.id
            WHERE ci.creator_id = ?
            ORDER BY ci.invited_at DESC
        ");
        $stmt->execute([$userId]);
    }

    $invitations = $stmt->fetchAll();

    echo json_encode($invitations);
}

function handleSendInvitation() {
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
        echo json_encode(['error' => 'Only brands can send invitations']);
        return;
    }

    $campaignId = (int)($_POST['campaign_id'] ?? 0);
    $creatorId = (int)($_POST['creator_id'] ?? 0);

    if (!$campaignId || !$creatorId) {
        http_response_code(400);
        echo json_encode(['error' => 'Campaign ID and Creator ID are required']);
        return;
    }

    // Verify campaign belongs to brand
    $stmt = $pdo->prepare("SELECT id FROM campaigns WHERE id = ? AND brand_id = ?");
    $stmt->execute([$campaignId, $userId]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Campaign not found or access denied']);
        return;
    }

    // Check if invitation already exists
    $stmt = $pdo->prepare("SELECT id FROM campaign_invitations WHERE campaign_id = ? AND creator_id = ?");
    $stmt->execute([$campaignId, $creatorId]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Invitation already sent']);
        return;
    }

    // Check if creator already applied
    $stmt = $pdo->prepare("SELECT id FROM campaign_applications WHERE campaign_id = ? AND creator_id = ?");
    $stmt->execute([$campaignId, $creatorId]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Creator already applied to this campaign']);
        return;
    }

    // Send invitation
    $stmt = $pdo->prepare("INSERT INTO campaign_invitations (campaign_id, creator_id) VALUES (?, ?)");
    $stmt->execute([$campaignId, $creatorId]);

    echo json_encode(['message' => 'Invitation sent successfully']);
}
?>
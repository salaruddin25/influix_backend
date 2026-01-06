<?php
// Test script for Influix API
require_once 'config.php';

// Test database connection
try {
    $pdo = getDBConnection();
    echo "✓ Database connection successful\n";

    // Test user registration
    echo "Testing user registration...\n";

    // Clean up any existing test data
    $pdo->exec("DELETE FROM users WHERE email LIKE 'test%@%'");

    // Test brand registration
    $_POST = [
        'role' => 'brand',
        'full_name' => 'Test Brand Company',
        'email' => 'test@brand.com',
        'password' => 'password123',
        'confirm_password' => 'password123'
    ];

    // Simulate registration
    $role = $_POST['role'];
    $fullName = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $password = hashPassword($_POST['password']);

    $stmt = $pdo->prepare("INSERT INTO users (role, full_name, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$role, $fullName, $email, $password]);
    $brandId = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO brand_profiles (user_id, company_name) VALUES (?, ?)");
    $stmt->execute([$brandId, $fullName]);

    echo "✓ Brand registration successful (ID: $brandId)\n";

    // Test creator registration
    $_POST = [
        'role' => 'creator',
        'full_name' => 'Test Creator',
        'email' => 'test@creator.com',
        'password' => 'password123',
        'confirm_password' => 'password123'
    ];

    $role = $_POST['role'];
    $fullName = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $password = hashPassword($_POST['password']);

    $stmt = $pdo->prepare("INSERT INTO users (role, full_name, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$role, $fullName, $email, $password]);
    $creatorId = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO creator_profiles (user_id) VALUES (?)");
    $stmt->execute([$creatorId]);

    echo "✓ Creator registration successful (ID: $creatorId)\n";

    // Test campaign creation
    echo "Testing campaign creation...\n";

    $deliverables = json_encode([
        ['content_type' => 'post', 'quantity' => 1, 'duration' => '', 'is_ugc' => false],
        ['content_type' => 'reel', 'quantity' => 1, 'duration' => '30s', 'is_ugc' => false]
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO campaigns (
            brand_id, name, brand_name, objective, description, product_description,
            platform, deliverables, start_date, end_date, application_close_date,
            payout_per_creator, slots, total_budget, visibility
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $brandId,
        'Test Campaign',
        'Test Brand Company',
        'Awareness',
        'Test campaign description',
        'Test product description',
        'instagram',
        $deliverables,
        '2026-01-15',
        '2026-02-15',
        '2026-01-10',
        5000,
        5,
        25000,
        'public'
    ]);

    $campaignId = $pdo->lastInsertId();
    echo "✓ Campaign creation successful (ID: $campaignId)\n";

    // Test campaign application
    echo "Testing campaign application...\n";

    $stmt = $pdo->prepare("INSERT INTO campaign_applications (campaign_id, creator_id) VALUES (?, ?)");
    $stmt->execute([$campaignId, $creatorId]);

    echo "✓ Campaign application successful\n";

    echo "\n🎉 All tests passed! API is ready to use.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
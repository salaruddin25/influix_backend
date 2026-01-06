<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

switch ($endpoint) {
    case 'register':
        handleRegister();
        break;
    case 'login':
        handleLogin();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'profile':
        handleProfile();
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}

function handleRegister() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }

    // Get form data
    $role = $_POST['role'] ?? '';
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($role) || !in_array($role, ['brand', 'creator'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid role']);
        return;
    }

    if (empty($fullName) || empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'All fields are required']);
        return;
    }

    if (!validateEmail($email)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid email format']);
        return;
    }

    if (strlen($password) < 8) {
        http_response_code(400);
        echo json_encode(['error' => 'Password must be at least 8 characters']);
        return;
    }

    if ($password !== $confirmPassword) {
        http_response_code(400);
        echo json_encode(['error' => 'Passwords do not match']);
        return;
    }

    $pdo = getDBConnection();

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already registered']);
        return;
    }

    // Create user
    $hashedPassword = hashPassword($password);
    $stmt = $pdo->prepare("INSERT INTO users (role, full_name, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$role, $fullName, $email, $hashedPassword]);
    $userId = $pdo->lastInsertId();

    // Create profile based on role
    if ($role === 'brand') {
        $stmt = $pdo->prepare("INSERT INTO brand_profiles (user_id, company_name) VALUES (?, ?)");
        $stmt->execute([$userId, $fullName]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO creator_profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);
    }

    // Generate session token
    $token = generateToken();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $stmt = $pdo->prepare("INSERT INTO sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $token, $expiresAt]);

    echo json_encode([
        'message' => 'Registration successful',
        'token' => $token,
        'user' => [
            'id' => $userId,
            'role' => $role,
            'full_name' => $fullName,
            'email' => $email
        ]
    ]);
}

function handleLogin() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }

    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Email and password are required']);
        return;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, role, full_name, email, password FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !verifyPassword($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        return;
    }

    // Generate session token
    $token = generateToken();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $stmt = $pdo->prepare("INSERT INTO sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$user['id'], $token, $expiresAt]);

    echo json_encode([
        'message' => 'Login successful',
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'role' => $user['role'],
            'full_name' => $user['full_name'],
            'email' => $user['email']
        ]
    ]);
}

function handleLogout() {
    $userId = requireAuth();

    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        $token = $matches[1];
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_token = ?");
        $stmt->execute([$token]);
    }

    echo json_encode(['message' => 'Logged out successfully']);
}

function handleProfile() {
    $userId = requireAuth();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get profile
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT role, full_name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        $profile = $user;

        if ($user['role'] === 'brand') {
            $stmt = $pdo->prepare("SELECT * FROM brand_profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $brandProfile = $stmt->fetch();
            if ($brandProfile) {
                $profile = array_merge($profile, $brandProfile);
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM creator_profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $creatorProfile = $stmt->fetch();
            if ($creatorProfile) {
                $profile = array_merge($profile, $creatorProfile);
            }
        }

        echo json_encode($profile);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update profile
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user['role'] === 'brand') {
            // Update brand profile
            $fields = [];
            $values = [];

            $allowedFields = ['company_name', 'contact_name', 'work_email', 'industry', 'website', 'instagram', 'goal'];
            foreach ($allowedFields as $field) {
                if (isset($_POST[$field])) {
                    $fields[] = "$field = ?";
                    $values[] = sanitizeInput($_POST[$field]);
                }
            }

            if (!empty($fields)) {
                $values[] = $userId;
                $stmt = $pdo->prepare("UPDATE brand_profiles SET " . implode(', ', $fields) . " WHERE user_id = ?");
                $stmt->execute($values);
            }
        } else {
            // Update creator profile
            $fields = [];
            $values = [];

            $allowedFields = ['audience_type', 'age_ranges', 'gender_split', 'country', 'state', 'city', 'languages', 'pricing_reel', 'pricing_story', 'pricing_static_post', 'pricing_long_form_video'];
            foreach ($allowedFields as $field) {
                if (isset($_POST[$field])) {
                    if (in_array($field, ['audience_type', 'age_ranges', 'languages'])) {
                        $fields[] = "$field = ?";
                        $values[] = json_encode($_POST[$field]);
                    } else {
                        $fields[] = "$field = ?";
                        $values[] = is_numeric($_POST[$field]) ? (int)$_POST[$field] : sanitizeInput($_POST[$field]);
                    }
                }
            }

            if (!empty($fields)) {
                $values[] = $userId;
                $stmt = $pdo->prepare("UPDATE creator_profiles SET " . implode(', ', $fields) . " WHERE user_id = ?");
                $stmt->execute($values);
            }
        }

        echo json_encode(['message' => 'Profile updated successfully']);
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
    }
}
?>
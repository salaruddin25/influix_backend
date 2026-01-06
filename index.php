<?php
// Main API router
require_once 'config.php';

// Get the request URI and remove the base path
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = '/influix_api/';

// Remove base path from URI
if (strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}

// Split the URI into segments
$segments = explode('/', trim($requestUri, '/'));
$apiEndpoint = $segments[0] ?? '';

// Route to appropriate API file
switch ($apiEndpoint) {
    case 'auth':
        require_once 'auth.php';
        break;
    case 'campaigns':
        require_once 'campaigns.php';
        break;
    case 'applications':
        require_once 'applications.php';
        break;
    case 'invitations':
        require_once 'invitations.php';
        break;
    case 'creators':
        require_once 'creators.php';
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'API endpoint not found']);
        break;
}
?>
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user has valid reset session
if (!isset($_SESSION['reset_token']) || !isset($_SESSION['reset_user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please try again.']);
    exit;
}

$token = $_SESSION['reset_token'];
$userId = $_SESSION['reset_user_id'];
$password = $_POST['password'] ?? '';

if (empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Password is required']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Verify token is still valid
$stmt = $pdo->prepare("SELECT id, email FROM users WHERE id = ? AND reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$userId, $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Session expired. Please try again.']);
    exit;
}

// Hash new password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Update password and clear reset token
$stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
if ($stmt->execute([$hashedPassword, $userId])) {
    // Clear session reset data
    unset($_SESSION['reset_token']);
    unset($_SESSION['reset_user_id']);

    // Log the user in
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];

    // Generate auth token for frontend
    $authToken = base64_encode(json_encode([
        'user_id' => $user['id'],
        'email' => $user['email'],
        'exp' => time() + 86400 // 24 hours
    ]));

    echo json_encode([
        'success' => true,
        'message' => 'Password updated successfully',
        'token' => $authToken,
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => explode('@', $user['email'])[0]
        ],
        'redirect' => 'home.html'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update password']);
}
?>
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

require_once 'config.php';

// Simple in-memory storage for demo (use database in production)
if (!isset($_SESSION['otps'])) {
    $_SESSION['otps'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';
$otp = $input['otp'] ?? '';
$password = $input['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

if (strlen($otp) !== 6 || !is_numeric($otp)) {
    echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Check if OTP exists and is valid
if (!isset($_SESSION['otps'][$email]) || $_SESSION['otps'][$email]['otp'] !== $otp) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP']);
    exit;
}

// Check if OTP is expired (10 minutes)
if (time() - $_SESSION['otps'][$email]['timestamp'] > 600) {
    unset($_SESSION['otps'][$email]);
    echo json_encode(['success' => false, 'message' => 'OTP expired']);
    exit;
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if user already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'User already exists']);
    exit;
}

// Save to database
$stmt = $pdo->prepare("INSERT INTO users (email, password, created_at) VALUES (?, ?, NOW())");
if ($stmt->execute([$email, $hashedPassword])) {
    $userId = $pdo->lastInsertId();
    $user = [
        'id' => $userId,
        'email' => $email,
        'name' => explode('@', $email)[0],
        'created_at' => date('Y-m-d H:i:s')
    ];

    // Generate a simple token (use JWT in production)
    $token = base64_encode(json_encode([
        'user_id' => $userId,
        'email' => $email,
        'exp' => time() + 86400 // 24 hours
    ]));

    // Clean up used OTP
    unset($_SESSION['otps'][$email]);

    echo json_encode([
        'success' => true,
        'message' => 'Account created successfully',
        'token' => $token,
        'user' => $user
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create account']);
}
?>
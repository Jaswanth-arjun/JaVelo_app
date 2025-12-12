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

$input = json_decode(file_get_contents('php://input'), true);
$mobile = $input['mobile'] ?? '';
$otp = $input['otp'] ?? '';

if (empty($mobile) || empty($otp)) {
    echo json_encode(['success' => false, 'message' => 'Mobile number and OTP are required']);
    exit;
}

// Check if OTP matches (development mode)
$developmentMode = true; // Set to false in production

if ($developmentMode) {
    // In development, check session first, then database
    if (isset($_SESSION['mobile_otps'][$mobile])) {
        $storedOtp = $_SESSION['mobile_otps'][$mobile];

        if ($storedOtp['otp'] !== $otp) {
            echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
            exit;
        }

        if (time() - $storedOtp['timestamp'] > 600) { // 10 minutes expiry
            unset($_SESSION['mobile_otps'][$mobile]);
            echo json_encode(['success' => false, 'message' => 'OTP has expired']);
            exit;
        }

        $token = $storedOtp['token'];

        // Clear the OTP
        unset($_SESSION['mobile_otps'][$mobile]);
    } else {
        // Fallback: check if OTP matches token in database
        $stmt = $pdo->prepare("SELECT id FROM users WHERE mobile = ? AND reset_token = ? AND reset_expiry > NOW()");
        $stmt->execute([$mobile, $otp]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code']);
            exit;
        }
        $token = $otp;
    }
} else {
    // Production: verify against session
    if (!isset($_SESSION['mobile_otps'][$mobile])) {
        echo json_encode(['success' => false, 'message' => 'No OTP found for this mobile number']);
        exit;
    }

    $storedOtp = $_SESSION['mobile_otps'][$mobile];

    if ($storedOtp['otp'] !== $otp) {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
        exit;
    }

    if (time() - $storedOtp['timestamp'] > 600) { // 10 minutes expiry
        unset($_SESSION['mobile_otps'][$mobile]);
        echo json_encode(['success' => false, 'message' => 'OTP has expired']);
        exit;
    }

    $token = $storedOtp['token'];

    // Clear the OTP
    unset($_SESSION['mobile_otps'][$mobile]);
}

// Find user with valid token
$stmt = $pdo->prepare("SELECT id, mobile FROM users WHERE mobile = ? AND reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$mobile, $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code']);
    exit;
}

// Store token in session for the reset page
$_SESSION['reset_token'] = $token;
$_SESSION['reset_user_id'] = $user['id'];
$_SESSION['reset_type'] = 'mobile';

echo json_encode([
    'success' => true,
    'message' => 'Mobile verified successfully',
    'redirect' => 'reset-password.html'
]);
?>
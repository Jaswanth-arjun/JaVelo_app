<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

// Generate 6-digit OTP
$otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

// Store OTP in session with timestamp
if (!isset($_SESSION['otps'])) {
    $_SESSION['otps'] = [];
}
$_SESSION['otps'][$email] = [
    'otp' => $otp,
    'timestamp' => time()
];

// For development/testing, skip actual email sending
$developmentMode = false; // Set to false in production

if ($developmentMode) {
    // Skip PHPMailer, just return success with OTP
    echo json_encode([
        'success' => true,
        'message' => 'OTP generated successfully (development mode)',
        'testOtp' => $otp,
        'note' => 'In development mode, check console for OTP. Configure SMTP credentials for production.'
    ]);
    exit;
}

// Try Resend API (modern, good free tier, no IP restrictions)
$resendApiKey = 're_7jLZJ1fZ_PhQaqMX5A26t9ZqU1M49UXWc'; // Replace with your Resend API key

$emailData = [
    'from' => 'JaVelo App <onboarding@resend.dev>', // Resend provides this sender
    'to' => [$email],
    'subject' => 'Your JaVelo OTP Code',
    'html' => "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #0044ff;'>Welcome to JaVelo!</h2>
            <p>Your OTP code for email verification is:</p>
            <div style='font-size: 24px; font-weight: bold; color: #0044ff; text-align: center; margin: 20px 0;'>
                $otp
            </div>
            <p>This code will expire in 10 minutes.</p>
            <p>If you didn't request this code, please ignore this email.</p>
            <br>
            <p>Best regards,<br>JaVelo Team</p>
        </div>
    ",
    'text' => "Your JaVelo OTP code is: $otp\nThis code will expire in 10 minutes."
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.resend.com/emails');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($emailData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $resendApiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($httpCode === 200) {
    // Success
    echo json_encode([
        'success' => true,
        'message' => 'OTP sent successfully via Resend API',
        'testOtp' => $otp,
        'note' => 'Check your inbox for the OTP.'
    ]);
} else {
    // API failed - return details for debugging
    echo json_encode([
        'success' => false,
        'message' => 'Resend API failed',
        'httpCode' => $httpCode,
        'response' => $response,
        'error' => $error,
        'testOtp' => $otp,
        'note' => 'Check console for OTP. API Error details above.'
    ]);
}
?>
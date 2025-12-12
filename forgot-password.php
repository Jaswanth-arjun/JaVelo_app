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
$identifier = $input['identifier'] ?? '';
$type = $input['type'] ?? 'email'; // 'email' or 'mobile'

if ($type === 'email') {
    if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email address']);
        exit;
    }

    // Check if email exists in database
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$identifier]);
    if (!$stmt->fetch()) {
        // Don't reveal if email exists or not for security
        echo json_encode(['success' => true, 'message' => 'If this email is registered, you will receive a password reset link.']);
        exit;
    }

    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));

    // Store reset token in database with MySQL timestamp
    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE email = ?");
    $stmt->execute([$resetToken, $identifier]);

    // Send reset email using Resend API
    $resendApiKey = 're_7jLZJ1fZ_PhQaqMX5A26t9ZqU1M49UXWc'; // Your Resend API key

    $verificationLink = "http://localhost/JaVelo_app/verify-login.php?token=" . $resetToken;

    $emailData = [
        'from' => 'JaVelo App <onboarding@resend.dev>',
        'to' => [$identifier],
        'subject' => 'Login to Your JaVelo Account',
        'html' => "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #0044ff;'>Login to JaVelo</h2>
                <p>You requested to login to your JaVelo account.</p>
                <p>Click the link below to verify and login:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$verificationLink' style='background: #0044ff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;'>Verify & Login</a>
                </div>
                <p>This link will expire in 1 hour.</p>
                <p>If you didn't request this, please ignore this email.</p>
                <br>
                <p>Best regards,<br>JaVelo Team</p>
            </div>
        ",
        'text' => "Login to JaVelo: $verificationLink\nThis link expires in 1 hour."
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
    curl_close($ch);

    if ($httpCode === 200) {
        echo json_encode(['success' => true, 'message' => 'Successfully sent email verification link.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send verification email. Please try again.']);
    }

} else {
    // Mobile forgot password
    if (!preg_match('/^[\+]?[1-9][\d]{0,15}$/', $identifier) || strlen(preg_replace('/\D/', '', $identifier)) < 10) {
        echo json_encode(['success' => false, 'message' => 'Invalid mobile number']);
        exit;
    }

    // Check if mobile exists in database
    $stmt = $pdo->prepare("SELECT id FROM users WHERE mobile = ?");
    $stmt->execute([$identifier]);
    if (!$stmt->fetch()) {
        // Don't reveal if mobile exists or not for security
        echo json_encode(['success' => true, 'message' => 'If this mobile number is registered, you will receive a password reset OTP.']);
        exit;
    }

    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));

    // Store reset token in database with MySQL timestamp
    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE mobile = ?");
    $stmt->execute([$resetToken, $identifier]);

    // For development/demo: simulate SMS sending
    // In production, integrate with SMS service like Twilio, AWS SNS, etc.
    $developmentMode = true; // Set to false in production

    if ($developmentMode) {
        // Store OTP in session for development testing
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        if (!isset($_SESSION['mobile_otps'])) {
            $_SESSION['mobile_otps'] = [];
        }
        $_SESSION['mobile_otps'][$identifier] = [
            'otp' => $otp,
            'token' => $resetToken,
            'timestamp' => time()
        ];

        echo json_encode([
            'success' => true,
            'message' => 'Password reset OTP sent to your mobile.',
            'testOtp' => $otp,
            'note' => 'Development mode: Check console/session for OTP. Integrate SMS service for production.'
        ]);
    } else {
        // Production SMS sending code would go here
        // Example with Twilio:
        /*
        require_once 'vendor/autoload.php';
        $twilio = new Client($twilioSid, $twilioToken);
        $message = $twilio->messages->create(
            $identifier,
            [
                'from' => $twilioNumber,
                'body' => "Your password reset verification code is: $resetToken\nThis code expires in 1 hour."
            ]
        );
        */

        echo json_encode(['success' => true, 'message' => 'Password reset OTP sent to your mobile.']);
    }
}
?>
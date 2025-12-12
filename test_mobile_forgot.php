<?php
session_start();
require_once 'config.php';

// Test mobile forgot password
$data = [
    'identifier' => '+919876543210',
    'type' => 'mobile'
];

// Simulate the forgot-password.php logic
$identifier = $data['identifier'];
$type = $data['type'];

if ($type === 'mobile') {
    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));

    // Store reset token in database
    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE mobile = ?");
    $stmt->execute([$resetToken, $identifier]);

    // Generate OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

    // Store OTP in session
    if (!isset($_SESSION['mobile_otps'])) {
        $_SESSION['mobile_otps'] = [];
    }
    $_SESSION['mobile_otps'][$identifier] = [
        'otp' => $otp,
        'token' => $resetToken,
        'timestamp' => time()
    ];

    echo 'Forgot Password: OTP generated: ' . $otp . PHP_EOL;

    // Now test verification
    $mobile = '+919876543210';
    $testOtp = $otp;

    echo 'Testing verification with OTP: ' . $testOtp . PHP_EOL;

    // Check session
    if (isset($_SESSION['mobile_otps'][$mobile])) {
        $storedOtp = $_SESSION['mobile_otps'][$mobile];

        if ($storedOtp['otp'] === $testOtp) {
            echo 'OTP verification successful!' . PHP_EOL;
            $token = $storedOtp['token'];

            // Find user
            $stmt = $pdo->prepare("SELECT id, mobile FROM users WHERE mobile = ? AND reset_token = ? AND reset_expiry > NOW()");
            $stmt->execute([$mobile, $token]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                echo 'User found, verification complete!' . PHP_EOL;
                // Clear OTP
                unset($_SESSION['mobile_otps'][$mobile]);
            } else {
                echo 'User not found or token expired' . PHP_EOL;
            }
        } else {
            echo 'OTP mismatch' . PHP_EOL;
        }
    } else {
        echo 'No OTP in session' . PHP_EOL;
    }
}
?>
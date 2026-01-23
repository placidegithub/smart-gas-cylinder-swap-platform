<?php
/**
 * Notification Configuration Checker
 * 
 * This script helps you diagnose why SMS/Email notifications aren't working
 * 
 * Usage: Open in browser: http://localhost/your-project-path/check_notifications.php
 */

require_once __DIR__ . '/src/bootstrap.php';

use App\Config;

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Notification Configuration Check</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .check { padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 30px; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔍 Notification Configuration Checker</h1>
    <p>This tool checks if your SMS and Email notifications are configured correctly.</p>

    <?php
    $hasErrors = false;
    $hasWarnings = false;

    // Check Email Configuration
    echo '<h2>📧 Email Configuration</h2>';
    
    if (empty(Config::SMTP_USERNAME) || Config::SMTP_USERNAME === 'your-email@gmail.com') {
        echo '<div class="check error">';
        echo '<strong>❌ SMTP Username not configured</strong><br>';
        echo 'Update <code>SMTP_USERNAME</code> in <code>src/config.php</code>';
        $hasErrors = true;
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ SMTP Username:</strong> ' . htmlspecialchars(Config::SMTP_USERNAME);
        echo '</div>';
    }

    if (empty(Config::SMTP_PASSWORD) || Config::SMTP_PASSWORD === 'your-app-password') {
        echo '<div class="check error">';
        echo '<strong>❌ SMTP Password not configured</strong><br>';
        echo 'Update <code>SMTP_PASSWORD</code> in <code>src/config.php</code><br>';
        echo '<small>For Gmail: Use App Password (not regular password). Get it from: <a href="https://myaccount.google.com/apppasswords" target="_blank">https://myaccount.google.com/apppasswords</a></small>';
        $hasErrors = true;
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ SMTP Password:</strong> Configured (hidden)';
        echo '</div>';
    }

    // Check for FROM email constant (could be SMTP_FROM_EMAIL or EMAIL_FROM)
    $reflection = new \ReflectionClass(Config::class);
    $fromEmail = null;
    $fromEmailConstName = null;
    
    if ($reflection->hasConstant('SMTP_FROM_EMAIL')) {
        $fromEmail = Config::SMTP_FROM_EMAIL;
        $fromEmailConstName = 'SMTP_FROM_EMAIL';
    } elseif ($reflection->hasConstant('EMAIL_FROM')) {
        $fromEmail = Config::EMAIL_FROM;
        $fromEmailConstName = 'EMAIL_FROM';
    }
    
    if (empty($fromEmail) || $fromEmail === 'your-email@gmail.com') {
        echo '<div class="check warning">';
        echo '<strong>⚠️ From Email not configured</strong><br>';
        echo 'Update <code>EMAIL_FROM</code> or <code>SMTP_FROM_EMAIL</code> in <code>src/config.php</code>';
        $hasWarnings = true;
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ From Email (' . htmlspecialchars($fromEmailConstName ?? 'EMAIL_FROM') . '):</strong> ' . htmlspecialchars($fromEmail);
        echo '</div>';
    }

    // Check SMS Configuration
    echo '<h2>📱 SMS Configuration (Twilio)</h2>';
    
    if (empty(Config::TWILIO_SID) || Config::TWILIO_SID === 'YOUR_TWILIO_SID_HERE') {
        echo '<div class="check error">';
        echo '<strong>❌ Twilio SID not configured</strong><br>';
        echo 'Update <code>TWILIO_SID</code> in <code>src/config.php</code><br>';
        echo '<small>Get it from: <a href="https://www.twilio.com/console" target="_blank">https://www.twilio.com/console</a></small>';
        $hasErrors = true;
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ Twilio SID:</strong> ' . htmlspecialchars(substr(Config::TWILIO_SID, 0, 10)) . '...';
        echo '</div>';
    }

    if (empty(Config::TWILIO_AUTH_TOKEN) || Config::TWILIO_AUTH_TOKEN === 'YOUR_TWILIO_AUTH_TOKEN_HERE') {
        echo '<div class="check error">';
        echo '<strong>❌ Twilio Auth Token not configured</strong><br>';
        echo 'Update <code>TWILIO_AUTH_TOKEN</code> in <code>src/config.php</code><br>';
        echo '<small>Get it from: <a href="https://www.twilio.com/console" target="_blank">https://www.twilio.com/console</a></small>';
        $hasErrors = true;
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ Twilio Auth Token:</strong> Configured (hidden)';
        echo '</div>';
    }

    if (empty(Config::TWILIO_FROM_NUMBER) || Config::TWILIO_FROM_NUMBER === 'YOUR_TWILIO_NUMBER_HERE') {
        echo '<div class="check error">';
        echo '<strong>❌ Twilio From Number not configured</strong><br>';
        echo 'Update <code>TWILIO_FROM_NUMBER</code> in <code>src/config.php</code><br>';
        echo '<small>Get your free trial number from: <a href="https://www.twilio.com/console/phone-numbers" target="_blank">Twilio Console → Phone Numbers</a></small>';
        $hasErrors = true;
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ Twilio From Number:</strong> ' . htmlspecialchars(Config::TWILIO_FROM_NUMBER);
        echo '</div>';
    }

    // Check Log Files
    echo '<h2>📋 Recent Notification Logs</h2>';
    
    $emailErrorLog = __DIR__ . '/logs/email_error.log';
    $smsErrorLog = __DIR__ . '/logs/sms_twilio_error.log';
    
    if (file_exists($emailErrorLog)) {
        $emailErrors = file_get_contents($emailErrorLog);
        $emailErrorLines = explode("\n", $emailErrors);
        $recentEmailErrors = array_slice(array_filter($emailErrorLines), -5);
        
        if (!empty($recentEmailErrors)) {
            echo '<div class="check error">';
            echo '<strong>Recent Email Errors:</strong>';
            echo '<pre>' . htmlspecialchars(implode("\n", $recentEmailErrors)) . '</pre>';
            echo '</div>';
        } else {
            echo '<div class="check success">';
            echo '<strong>✅ No recent email errors found</strong>';
            echo '</div>';
        }
    } else {
        echo '<div class="check info">';
        echo '<strong>ℹ️ Email error log file not found</strong><br>';
        echo 'This is normal if you haven\'t tried sending emails yet.';
        echo '</div>';
    }

    if (file_exists($smsErrorLog)) {
        $smsErrors = file_get_contents($smsErrorLog);
        $smsErrorLines = explode("\n", $smsErrors);
        $recentSmsErrors = array_slice(array_filter($smsErrorLines), -5);
        
        if (!empty($recentSmsErrors)) {
            echo '<div class="check error">';
            echo '<strong>Recent SMS Errors:</strong>';
            echo '<pre>' . htmlspecialchars(implode("\n", $recentSmsErrors)) . '</pre>';
            echo '</div>';
        } else {
            echo '<div class="check success">';
            echo '<strong>✅ No recent SMS errors found</strong>';
            echo '</div>';
        }
    } else {
        echo '<div class="check info">';
        echo '<strong>ℹ️ SMS error log file not found</strong><br>';
        echo 'This is normal if you haven\'t tried sending SMS yet.';
        echo '</div>';
    }

    // Summary
    echo '<h2>📊 Summary</h2>';
    if ($hasErrors) {
        echo '<div class="check error">';
        echo '<strong>❌ Configuration Issues Found</strong><br>';
        echo 'Please fix the errors above to enable SMS/Email notifications.<br>';
        echo 'Check <code>src/config.php</code> and update the configuration values.';
        echo '</div>';
    } elseif ($hasWarnings) {
        echo '<div class="check warning">';
        echo '<strong>⚠️ Some Warnings</strong><br>';
        echo 'Notifications should work, but some optional settings need attention.';
        echo '</div>';
    } else {
        echo '<div class="check success">';
        echo '<strong>✅ Configuration Looks Good!</strong><br>';
        echo 'If notifications still don\'t work, check the error logs above for details.';
        echo '</div>';
    }
    ?>

    <hr style="margin: 30px 0;">
    
    <h2>📚 Help & Documentation</h2>
    <div class="check info">
        <p><strong>Email Setup Guide:</strong></p>
        <ul>
            <li>See <code>EMAIL_SETUP_GUIDE.md</code> for detailed email configuration</li>
            <li>For Gmail: Use <strong>App Password</strong> (not your regular password)</li>
            <li>Enable "Less secure app access" OR use App Password</li>
        </ul>
        
        <p><strong>SMS Setup Guide:</strong></p>
        <ul>
            <li>See <code>NOTIFICATION_SETUP_GUIDE.md</code> for SMS setup</li>
            <li>Get free Twilio account: <a href="https://www.twilio.com/try-twilio" target="_blank">https://www.twilio.com/try-twilio</a></li>
            <li>Verify recipient phone numbers in Twilio Console</li>
        </ul>
    </div>

    <p style="margin-top: 30px;">
        <a href="index.php">← Back to Application</a>
    </p>
</body>
</html>


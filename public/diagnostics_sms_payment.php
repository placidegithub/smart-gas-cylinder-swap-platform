<?php
/**
 * SMS Payment Notification Diagnostic Tool
 * Run this script to diagnose SMS issues in payment flow
 */

require_once __DIR__ . '/src/bootstrap.php';

use App\Config;
use App\Models\Notification;
use App\Models\Payment;

?><!DOCTYPE html>
<html>
<head>
    <title>SMS Payment Notification Diagnostics</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #0066cc; padding-bottom: 10px; }
        h2 { color: #0066cc; margin-top: 30px; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0066cc; }
        .status { display: inline-block; padding: 5px 15px; border-radius: 3px; font-weight: bold; }
        .status.ok { background: #d4edda; color: #155724; }
        .status.error { background: #f8d7da; color: #721c24; }
        .status.warning { background: #fff3cd; color: #856404; }
        .config-item { margin: 10px 0; font-family: monospace; }
        .value { background: #e8f4f8; padding: 8px; border-radius: 3px; word-break: break-all; }
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        table th { background: #f0f0f0; font-weight: bold; }
        .log-entry { padding: 8px; margin: 5px 0; background: white; border-left: 3px solid #ddd; font-size: 12px; font-family: monospace; }
        .log-error { border-left-color: #dc3545; background: #fff5f5; }
        .log-success { border-left-color: #28a745; background: #f0fff4; }
        button { background: #0066cc; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer; font-size: 14px; }
        button:hover { background: #0052a3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📱 SMS Payment Notification Diagnostics</h1>

        <!-- Configuration Status -->
        <h2>Configuration Status</h2>
        <div class="section">
            <div class="config-item">
                <strong>SMS Provider:</strong> <span class="value"><?php echo Config::SMS_PROVIDER; ?></span>
            </div>

            <?php if (Config::SMS_PROVIDER === 'africastalking'): ?>
                <div class="config-item">
                    <strong>Username:</strong> <span class="value"><?php echo Config::AFRICASTALKING_USERNAME; ?></span>
                    <span class="status <?php echo Config::AFRICASTALKING_USERNAME ? 'ok' : 'error'; ?>">
                        <?php echo Config::AFRICASTALKING_USERNAME ? '✓ Set' : '✗ Missing'; ?>
                    </span>
                </div>
                <div class="config-item">
                    <strong>API Key:</strong> <span class="value"><?php echo substr(Config::AFRICASTALKING_API_KEY, 0, 10) . '...' . substr(Config::AFRICASTALKING_API_KEY, -10); ?></span>
                    <span class="status <?php echo Config::AFRICASTALKING_API_KEY ? 'ok' : 'error'; ?>">
                        <?php echo Config::AFRICASTALKING_API_KEY ? '✓ Set' : '✗ Missing'; ?>
                    </span>
                </div>
                <div class="config-item">
                    <strong>From ID:</strong> <span class="value"><?php echo Config::AFRICASTALKING_FROM ?: '(default)'; ?></span>
                </div>

            <?php elseif (Config::SMS_PROVIDER === 'twilio'): ?>
                <div class="config-item">
                    <strong>Account SID:</strong> <span class="value"><?php echo substr(Config::TWILIO_SID, 0, 10) . '...'; ?></span>
                    <span class="status <?php echo Config::TWILIO_SID ? 'ok' : 'error'; ?>">
                        <?php echo Config::TWILIO_SID ? '✓ Set' : '✗ Missing'; ?>
                    </span>
                </div>
                <div class="config-item">
                    <strong>From Number:</strong> <span class="value"><?php echo Config::TWILIO_FROM_NUMBER; ?></span>
                    <span class="status <?php echo Config::TWILIO_FROM_NUMBER ? 'ok' : 'error'; ?>">
                        <?php echo Config::TWILIO_FROM_NUMBER ? '✓ Set' : '✗ Missing'; ?>
                    </span>
                </div>

            <?php elseif (Config::SMS_PROVIDER === 'rwanda_gateway'): ?>
                <div class="config-item">
                    <strong>API URL:</strong> <span class="value"><?php echo Config::RWANDA_SMS_API_URL ?: '(not configured)'; ?></span>
                    <span class="status <?php echo Config::RWANDA_SMS_API_URL ? 'ok' : 'error'; ?>">
                        <?php echo Config::RWANDA_SMS_API_URL ? '✓ Set' : '✗ Missing'; ?>
                    </span>
                </div>
                <div class="config-item">
                    <strong>API Key:</strong> <span class="value"><?php echo Config::RWANDA_SMS_API_KEY ? '***' : '(not configured)'; ?></span>
                    <span class="status <?php echo Config::RWANDA_SMS_API_KEY ? 'ok' : 'error'; ?>">
                        <?php echo Config::RWANDA_SMS_API_KEY ? '✓ Set' : '✗ Missing'; ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Payment SMS Activity -->
        <h2>Recent Payment SMS Activity</h2>
        <div class="section">
            <?php
            try {
                // Get recent notifications related to payments
                $db = new \App\Core\Database();
                $pdo = $db->getConnection();
                
                $stmt = $pdo->prepare("
                    SELECT n.* FROM notifications n
                    WHERE n.channel = 'sms' 
                    ORDER BY n.created_at DESC 
                    LIMIT 10
                ");
                $stmt->execute();
                $notifications = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                
                if ($notifications):
                    echo '<table>';
                    echo '<tr><th>Time</th><th>Recipient</th><th>Status</th><th>Provider Response</th></tr>';
                    foreach ($notifications as $notif):
                        $statusClass = $notif['status'] === 'sent' ? 'status ok' : 'status error';
                        $logClass = $notif['status'] === 'sent' ? 'log-success' : 'log-error';
                        echo '<tr>';
                        echo '<td>' . date('M d H:i:s', strtotime($notif['created_at'])) . '</td>';
                        echo '<td><code>' . htmlspecialchars($notif['recipient']) . '</code></td>';
                        echo '<td><span class="' . $statusClass . '">' . strtoupper($notif['status']) . '</span></td>';
                        echo '<td><div class="log-entry ' . $logClass . '">' . htmlspecialchars(substr($notif['provider_response'], 0, 100)) . '...</div></td>';
                        echo '</tr>';
                    endforeach;
                    echo '</table>';
                else:
                    echo '<p><em>No SMS notifications found in database yet.</em></p>';
                endif;
            } catch (\Exception $e) {
                echo '<p class="status error">Error fetching notifications: ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
            ?>
        </div>

        <!-- Error Log Summary -->
        <h2>Error Log Summary</h2>
        <div class="section">
            <?php
            $errorLog = __DIR__ . '/logs/sms_twilio_error.log';
            if (file_exists($errorLog)):
                $lines = file($errorLog);
                $recentErrors = array_slice($lines, -5);
                echo '<strong>Last 5 errors:</strong>';
                foreach ($recentErrors as $line):
                    $line = trim($line);
                    if (!empty($line)):
                        echo '<div class="log-entry log-error">' . htmlspecialchars($line) . '</div>';
                    endif;
                endforeach;
            else:
                echo '<p><em>No error log found</em></p>';
            endif;
            ?>
        </div>

        <!-- Recommendations -->
        <h2>Recommendations</h2>
        <div class="section">
            <?php
            $issues = [];
            
            if (Config::SMS_PROVIDER === 'africastalking'):
                if (empty(Config::AFRICASTALKING_API_KEY)):
                    $issues[] = '❌ Africa\'s Talking API Key is not configured';
                endif;
            elseif (Config::SMS_PROVIDER === 'twilio'):
                if (empty(Config::TWILIO_SID) || empty(Config::TWILIO_AUTH_TOKEN)):
                    $issues[] = '❌ Twilio credentials are not configured';
                endif;
                if (empty(Config::TWILIO_FROM_NUMBER)):
                    $issues[] = '❌ Twilio FROM number is not configured';
                endif;
            elseif (Config::SMS_PROVIDER === 'rwanda_gateway'):
                if (empty(Config::RWANDA_SMS_API_URL)):
                    $issues[] = '❌ Rwanda SMS Gateway URL is not configured';
                endif;
            endif;
            
            if (empty($issues)):
                echo '<p><span class="status ok">✓ Configuration looks good</span></p>';
                echo '<p>Next steps:</p>';
                echo '<ol>';
                echo '<li>Create a test payment</li>';
                echo '<li>Check the notifications table for sent SMS</li>';
                echo '<li>Review SMS logs if there are issues</li>';
                echo '</ol>';
            else:
                echo '<p><span class="status error">Issues detected:</span></p>';
                echo '<ul>';
                foreach ($issues as $issue):
                    echo '<li>' . htmlspecialchars($issue) . '</li>';
                endforeach;
                echo '</ul>';
                echo '<p><strong>Action required:</strong> Update your SMS provider credentials in <code>src/config.php</code></p>';
            endif;
            ?>
        </div>

        <!-- Quick Action -->
        <h2>Quick Test</h2>
        <div class="section">
            <p>To verify SMS sending works, follow these steps:</p>
            <ol>
                <li>Go to <strong>Payments → Create Payment</strong></li>
                <li>Select a voucher and enter a customer phone number</li>
                <li>Submit the payment form</li>
                <li>Check the <strong>notifications</strong> table or this page for SMS status</li>
            </ol>
            <form method="POST" action="">
                <button type="submit" name="action" value="refresh">🔄 Refresh Diagnostics</button>
            </form>
        </div>

        <hr style="margin-top: 30px; border: none; border-top: 1px solid #ddd;">
        <p style="color: #666; font-size: 12px;">
            Generated: <?php echo date('Y-m-d H:i:s'); ?> | 
            Environment: <?php echo getenv('APP_ENV') ?: 'production'; ?>
        </p>
    </div>
</body>
</html>

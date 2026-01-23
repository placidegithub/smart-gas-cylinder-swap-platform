<?php
/**
 * Check Notification Status for Recent Vouchers
 * This shows what notifications were attempted and their status
 */

require_once __DIR__ . '/src/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Notification Status Check</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1200px; margin: 50px auto; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .success { color: green; font-weight: bold; }
        .failed { color: red; font-weight: bold; }
        .pending { color: orange; font-weight: bold; }
        .no-email { color: #999; font-style: italic; }
        h1 { color: #333; }
        .section { margin: 30px 0; }
    </style>
</head>
<body>
    <h1>📊 Notification Status Report</h1>
    
    <?php
    // Get recent vouchers
    echo '<div class="section">';
    echo '<h2>Recent Vouchers (Last 10)</h2>';
    $stmt = $pdo->query('
        SELECT sv.id, sv.status, sv.created_at, sv.redeemed_at,
               u.full_name, u.phone, u.email,
               c.name as company_name
        FROM swap_vouchers sv
        LEFT JOIN users u ON sv.user_id = u.id
        LEFT JOIN companies c ON sv.company_id = c.id
        ORDER BY sv.created_at DESC
        LIMIT 10
    ');
    $vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($vouchers)) {
        echo '<p>No vouchers found.</p>';
    } else {
        echo '<table>';
        echo '<tr><th>Voucher ID</th><th>Status</th><th>Customer</th><th>Phone</th><th>Email</th><th>Created</th><th>Redeemed</th></tr>';
        foreach ($vouchers as $v) {
            $shortId = substr($v['id'], 0, 8);
            $phone = $v['phone'] ?: '<span class="no-email">NO PHONE</span>';
            $email = $v['email'] ?: '<span class="no-email">NO EMAIL</span>';
            $redeemed = $v['redeemed_at'] ? date('Y-m-d H:i:s', strtotime($v['redeemed_at'])) : '-';
            echo "<tr>";
            echo "<td><code>{$shortId}</code></td>";
            echo "<td><strong>{$v['status']}</strong></td>";
            echo "<td>" . htmlspecialchars($v['full_name'] ?: 'N/A') . "</td>";
            echo "<td>{$phone}</td>";
            echo "<td>{$email}</td>";
            echo "<td>" . date('Y-m-d H:i:s', strtotime($v['created_at'])) . "</td>";
            echo "<td>{$redeemed}</td>";
            echo "</tr>";
        }
        echo '</table>';
    }
    echo '</div>';
    
    // Get notifications for redeemed vouchers
    echo '<div class="section">';
    echo '<h2>Redemption Notifications (Last 20)</h2>';
    $stmt = $pdo->query('
        SELECT n.*, sv.id as voucher_id, u.phone, u.email
        FROM notifications n
        LEFT JOIN swap_vouchers sv ON n.swap_voucher_id = sv.id
        LEFT JOIN users u ON n.user_id = u.id
        WHERE sv.redeemed_at IS NOT NULL
        ORDER BY n.created_at DESC
        LIMIT 20
    ');
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($notifications)) {
        echo '<p style="color: orange;"><strong>⚠️ No redemption notifications found in database!</strong></p>';
        echo '<p>This means notifications are NOT being attempted when vouchers are redeemed.</p>';
    } else {
        echo '<table>';
        echo '<tr><th>Voucher ID</th><th>Channel</th><th>Recipient</th><th>Status</th><th>Sent At</th><th>Error</th></tr>';
        foreach ($notifications as $n) {
            $shortId = substr($n['voucher_id'], 0, 8) ?: 'N/A';
            $statusClass = '';
            if ($n['status'] === 'sent' || $n['status'] === 'delivered') {
                $statusClass = 'success';
            } elseif ($n['status'] === 'failed') {
                $statusClass = 'failed';
            } elseif ($n['status'] === 'pending') {
                $statusClass = 'pending';
            }
            $sentAt = $n['sent_at'] ? date('Y-m-d H:i:s', strtotime($n['sent_at'])) : '-';
            $error = substr($n['provider_response'] ?? '', 0, 100);
            
            echo "<tr>";
            echo "<td><code>{$shortId}</code></td>";
            echo "<td><strong>" . strtoupper($n['channel']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($n['recipient']) . "</td>";
            echo "<td class='{$statusClass}'><strong>{$n['status']}</strong></td>";
            echo "<td>{$sentAt}</td>";
            echo "<td><small>" . htmlspecialchars($error) . "</small></td>";
            echo "</tr>";
        }
        echo '</table>';
    }
    echo '</div>';
    
    // Check for vouchers without notifications
    echo '<div class="section">';
    echo '<h2>Redeemed Vouchers Without Notifications</h2>';
    $stmt = $pdo->query('
        SELECT sv.id, sv.redeemed_at, u.phone, u.email, u.full_name
        FROM swap_vouchers sv
        LEFT JOIN users u ON sv.user_id = u.id
        LEFT JOIN notifications n ON n.swap_voucher_id = sv.id AND n.created_at > sv.redeemed_at
        WHERE sv.status = "used"
          AND sv.redeemed_at IS NOT NULL
          AND n.id IS NULL
        ORDER BY sv.redeemed_at DESC
        LIMIT 10
    ');
    $missing = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($missing)) {
        echo '<p class="success">✅ All redeemed vouchers have notification attempts recorded.</p>';
    } else {
        echo '<p class="failed">❌ Found ' . count($missing) . ' redeemed vouchers without notification attempts!</p>';
        echo '<table>';
        echo '<tr><th>Voucher ID</th><th>Redeemed At</th><th>Customer</th><th>Phone</th><th>Email</th></tr>';
        foreach ($missing as $v) {
            $shortId = substr($v['id'], 0, 8);
            $phone = $v['phone'] ?: '<span class="no-email">NO PHONE</span>';
            $email = $v['email'] ?: '<span class="no-email">NO EMAIL</span>';
            echo "<tr>";
            echo "<td><code>{$shortId}</code></td>";
            echo "<td>" . date('Y-m-d H:i:s', strtotime($v['redeemed_at'])) . "</td>";
            echo "<td>" . htmlspecialchars($v['full_name'] ?: 'N/A') . "</td>";
            echo "<td>{$phone}</td>";
            echo "<td>{$email}</td>";
            echo "</tr>";
        }
        echo '</table>';
        echo '<p><strong>Issue:</strong> These vouchers were redeemed but no notifications were attempted. Check the code that handles redemption notifications.</p>';
    }
    echo '</div>';
    ?>
    
    <hr>
    <p><a href="index.php">← Back to Application</a> | <a href="check_notifications.php">Check Configuration</a></p>
</body>
</html>


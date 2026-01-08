<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Notification
{
    /**
     * Store notification record in database for evidence/proof
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        
        $stmt = $pdo->prepare('
            INSERT INTO notifications (
                user_id, swap_voucher_id, channel, recipient, subject, 
                message, qr_code_url, status, provider_response, sent_at
            ) VALUES (
                :user_id, :swap_voucher_id, :channel, :recipient, :subject,
                :message, :qr_code_url, :status, :provider_response, :sent_at
            )
        ');
        
        $stmt->execute([
            'user_id' => $data['user_id'],
            'swap_voucher_id' => $data['swap_voucher_id'] ?? null,
            'channel' => $data['channel'],
            'recipient' => $data['recipient'],
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'qr_code_url' => $data['qr_code_url'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'provider_response' => $data['provider_response'] ?? null,
            'sent_at' => $data['sent_at'] ?? null,
        ]);
        
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update notification status
     */
    public static function updateStatus(int $notificationId, string $status, ?string $providerResponse = null): bool
    {
        $pdo = Database::connection();
        
        $stmt = $pdo->prepare('
            UPDATE notifications 
            SET status = :status, 
                provider_response = :provider_response,
                sent_at = CASE WHEN :status = "sent" AND sent_at IS NULL THEN NOW() ELSE sent_at END
            WHERE id = :id
        ');
        
        return $stmt->execute([
            'id' => $notificationId,
            'status' => $status,
            'provider_response' => $providerResponse,
        ]);
    }

    /**
     * Get notifications for a voucher
     */
    public static function findByVoucher(string $voucherId): array
    {
        $pdo = Database::connection();
        
        $stmt = $pdo->prepare('
            SELECT * FROM notifications 
            WHERE swap_voucher_id = :voucher_id 
            ORDER BY created_at DESC
        ');
        
        $stmt->execute(['voucher_id' => $voucherId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get notifications for a user
     */
    public static function findByUser(int $userId, int $limit = 50): array
    {
        $pdo = Database::connection();
        
        $stmt = $pdo->prepare('
            SELECT * FROM notifications 
            WHERE user_id = :user_id 
            ORDER BY created_at DESC 
            LIMIT :limit
        ');
        
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Find notification by Twilio MessageSid (stored in provider_response)
     */
    public static function findByTwilioSid(string $messageSid): ?array
    {
        $pdo = Database::connection();
        
        $stmt = $pdo->prepare('
            SELECT * FROM notifications 
            WHERE channel = "sms" 
            AND provider_response LIKE :pattern
            ORDER BY created_at DESC 
            LIMIT 1
        ');
        
        $stmt->execute(['pattern' => '%' . $messageSid . '%']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ?: null;
    }

    /**
     * Update notification delivery status from webhook
     */
    public static function updateDeliveryStatus(int $notificationId, string $status, ?string $errorCode = null, ?string $errorMessage = null): bool
    {
        $pdo = Database::connection();
        
        // Map Twilio status to our status
        $statusMap = [
            'queued' => 'pending',
            'sending' => 'pending',
            'sent' => 'sent',
            'delivered' => 'delivered',
            'undelivered' => 'failed',
            'failed' => 'failed',
        ];
        
        $mappedStatus = $statusMap[$status] ?? $status;
        
        $providerResponse = sprintf(
            'Status: %s%s%s',
            $status,
            $errorCode ? ', Error Code: ' . $errorCode : '',
            $errorMessage ? ', Error: ' . $errorMessage : ''
        );
        
        $stmt = $pdo->prepare('
            UPDATE notifications 
            SET status = :status, 
                provider_response = CONCAT(COALESCE(provider_response, ""), " | ", :provider_response),
                sent_at = CASE WHEN :status IN ("sent", "delivered") AND sent_at IS NULL THEN NOW() ELSE sent_at END
            WHERE id = :id
        ');
        
        return $stmt->execute([
            'id' => $notificationId,
            'status' => $mappedStatus,
            'provider_response' => $providerResponse,
        ]);
    }
}


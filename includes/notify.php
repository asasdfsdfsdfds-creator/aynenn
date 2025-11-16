<?php
// includes/notify.php — basit bildirim yardımcıları
// Kullanım: notify_user($to_user_id, 'like_new', 'confession', $confession_id, 'Gönderine beğeni geldi', $actor_user_id);

if (!function_exists('notify_user')) {
    function notify_user(int $to_user_id, string $type, string $ref_type, int $ref_id, string $message, ?int $actor_user_id = null): bool {
        global $pdo;
        try {
            if ($to_user_id <= 0) return false;
            if ($actor_user_id && $to_user_id === $actor_user_id) return false; // kendine bildirim gönderme

            $stmt = $pdo->prepare("INSERT INTO notifications
                (to_user_id, type, ref_type, ref_id, actor_user_id, message, is_read, created_at)
                VALUES (:to_uid, :type, :rt, :rid, :actor, :msg, 0, NOW())
                ON DUPLICATE KEY UPDATE created_at = VALUES(created_at), is_read = 0, message = VALUES(message)");
            return $stmt->execute([
                ':to_uid' => $to_user_id,
                ':type'   => $type,
                ':rt'     => $ref_type,
                ':rid'    => $ref_id,
                ':actor'  => $actor_user_id,
                ':msg'    => $message
            ]);
        } catch (Throwable $e) {
            error_log('notify_user error: ' . $e->getMessage());
            return false;
        }
    }
}

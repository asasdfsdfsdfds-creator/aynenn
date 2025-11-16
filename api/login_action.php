<?php
// api/login_action.php — Kullanıcı giriş API'si (JSON).
header('Content-Type: application/json');
require_once '../includes/db.php'; // $pdo

if (session_status() === PHP_SESSION_NONE) { session_start(); }

function get_client_ip() {
    $keys = ['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_CLIENT_IP','REMOTE_ADDR'];
    foreach ($keys as $k) { if (!empty($_SERVER[$k])) { $ip = trim(explode(',', $_SERVER[$k])[0]); return $ip; } }
    return null;
}

try {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($username === '' || $password === '') {
        echo json_encode(['success'=>false, 'message'=>'Kullanıcı adı ve şifre gerekli.']); exit;
    }

    // Kullanıcıyı çek
    $st = $pdo->prepare("SELECT id, username, password, role, is_banned, ban_until, ban_reason, remember_token, token_expiry FROM users WHERE username = ? LIMIT 1");
    $st->execute([$username]);
    $user = $st->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // Ban kontrolleri — önce süreli banı kontrol et (daha açıklayıcı mesaj)
        $now = new DateTime('now');
        $until = !empty($user['ban_until']) ? new DateTime($user['ban_until']) : null;

        if ($until && $until > $now) {
            $when = $until->format('Y-m-d H:i');
            $reason = !empty($user['ban_reason']) ? (' Sebep: '.$user['ban_reason']) : '';
            echo json_encode(['success'=>false, 'message'=>"Hesabınız $when tarihine kadar engellenmiştir.$reason"]); exit;
        }
        if ((int)$user['is_banned'] === 1) {
            $reason = !empty($user['ban_reason']) ? (' Sebep: '.$user['ban_reason']) : '';
            echo json_encode(['success'=>false, 'message'=>"Hesabınız engellenmiş durumda.$reason"]); exit;
        }

        // Oturum
        $_SESSION['user_id'] = (int)$user['id'];

        // Remember me
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expiry = (new DateTime('now'))->modify('+30 days')->format('Y-m-d H:i:s');
            $upd = $pdo->prepare("UPDATE users SET remember_token = ?, token_expiry = ? WHERE id = ?");
            $upd->execute([$token, $expiry, (int)$user['id']]);
            $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
            setcookie('remember_me', $user['id'] . ':' . $token, [
                'expires'  => time() + 60*60*24*30,
                'path'     => '/',
                'secure'   => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        // IP güncelle
        $ip = get_client_ip();
        if ($ip) {
            $pdo->prepare("UPDATE users SET last_ip = ? WHERE id = ?")->execute([$ip, (int)$user['id']]);
        }

        echo json_encode(['success'=>true]); exit;
    } else {
        echo json_encode(['success'=>false, 'message'=>'Kullanıcı adı veya şifre hatalı.']); exit;
    }
} catch (Throwable $e) {
    // error_log('login_action error: ' . $e->getMessage());
    echo json_encode(['success'=>false, 'message'=>'Sunucu hatası. Lütfen tekrar deneyin.']); exit;
}

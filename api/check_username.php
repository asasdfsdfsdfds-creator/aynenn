<?php
// api/check_username.php - Bir rumuzun 'users' tablosunda mevcut olup olmadığını kontrol eder.

header('Content-Type: application/json');

require_once '../includes/db.php';

$response = ['available' => false, 'message' => 'Geçersiz istek.'];

if (isset($_GET['rumuz'])) {
    $username = trim($_GET['rumuz']);

    if (empty($username)) {
        $response['message'] = 'Rumuz boş olamaz.';
        echo json_encode($response);
        exit;
    }
    
    // "Anonim" rumuzu özel bir durum, kimse tarafından alınamaz.
    if (strtolower($username) === 'anonim') {
        $response = ['available' => false, 'message' => '"Anonim" rumuzu kullanılamaz.'];
        echo json_encode($response);
        exit;
    }

    try {
        // Rumuzun 'users' tablosunda olup olmadığını kontrol et.
        $stmt = $pdo->prepare("SELECT 1 FROM users WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);

        if ($stmt->fetchColumn()) {
            $response = ['available' => false, 'message' => 'Bu rumuz daha önce alınmış.'];
        } else {
            $response = ['available' => true];
        }
    } catch (PDOException $e) {
        $response['message'] = 'Veritabanı hatası.';
    }
}

echo json_encode($response);
?>


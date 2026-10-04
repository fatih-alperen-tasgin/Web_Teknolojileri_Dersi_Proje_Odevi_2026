<?php
// Oturumu sunucu tarafinda tamamen sonlandirir.
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['basarili' => false, 'hata' => 'Yalnizca POST istegi kabul edilir.']);
    exit;
}

// Baska bir sitenin kullaniciyi habersizce cikis yaptirmasini engellemek icin token kontrolu yapilir.
$gelenToken = (string)($_POST['csrf_token'] ?? '');
if ($gelenToken === '' || !hash_equals($_SESSION['csrf_token'], $gelenToken)) {
    http_response_code(403);
    echo json_encode(['basarili' => false, 'hata' => 'Gecersiz token.']);
    exit;
}

// Oturum verisi, cerezi ve sunucudaki kaydi birlikte silinir; yalnizca birini silmek yetmez.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $p['path'],
        'domain' => $p['domain'],
        'secure' => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?? 'Strict',
    ]);
}
session_destroy();

echo json_encode(['basarili' => true]);

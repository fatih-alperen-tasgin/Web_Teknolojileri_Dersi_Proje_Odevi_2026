<?php
// Navbar'in giris durumunu sunucudaki oturumdan ogrenmesi icin kullanilir.
// Tarayici tarafindaki localStorage degistirilebilir; tek guvenilir kaynak PHP oturumudur.
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$girisYapti = !empty($_SESSION['isLoggedIn']) && $_SESSION['isLoggedIn'] === true;

echo json_encode([
    'girisYapti' => $girisYapti,
    'kullanici' => $girisYapti ? (string)($_SESSION['userDisplay'] ?? '') : '',
    // Cikis istegi CSRF korumali oldugu icin token yalnizca giris yapmis kullaniciya verilir.
    // Ayni kaynak politikasi geregi baska siteler bu yaniti okuyamaz.
    'csrfToken' => $girisYapti ? $_SESSION['csrf_token'] : '',
]);

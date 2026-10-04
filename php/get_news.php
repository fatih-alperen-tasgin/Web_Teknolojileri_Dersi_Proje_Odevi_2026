<?php
// php/get_news.php
require_once 'config.php'; // veya config.php

// 1. API bilgilerini ve sorgu parametrelerini tanımla
// Anahtar depoya girmemesi icin ayri ve .gitignore'daki secrets.php dosyasindan okunur.
$gizliDosya = __DIR__ . '/secrets.php';
$gizliAyarlar = is_file($gizliDosya) ? require $gizliDosya : [];
$apiKey = trim((string)($gizliAyarlar['newsdata_api_key'] ?? ''));

if ($apiKey === '') {
	error_log('get_news.php: secrets.php bulunamadi veya API anahtari bos.');
	header('Content-Type: application/json');
	http_response_code(500);
	echo json_encode(['results' => [], 'error' => 'Sunucu yapilandirma hatasi']);
	exit;
}
$query = "galatasaray";
$language = "tr";

$apiUrl = "https://newsdata.io/api/1/news?apikey=" . $apiKey . "&language=" . $language . "&q=" . urlencode($query);

// 2. cURL ile API'ye istek yap
$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
	CURLOPT_RETURNTRANSFER => true,
	CURLOPT_FOLLOWLOCATION => true,
	CURLOPT_TIMEOUT => 8,
	CURLOPT_FAILONERROR => false, // HTTP hatalari asagida elle ele alinir
	// Sertifika dogrulamasi hicbir durumda kapatilmaz; kapatmak araya girme (MITM) saldirisina acik kapi birakir.
	CURLOPT_SSL_VERIFYPEER => true,
	CURLOPT_SSL_VERIFYHOST => 2,
	// Yonlendirmelerde yalnizca HTTPS'e izin verilir; anahtar sifresiz baglantiya sizmaz.
	CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
	CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);

curl_close($ch);

header('Content-Type: application/json');
if ($response === false || $httpCode >= 400) {
	// Ayrinti yalnizca sunucu gunlugune yazilir; kullaniciya ic hata bilgisi verilmez.
	error_log("get_news.php: Haber servisi hatasi. HTTP $httpCode, cURL: $curlErr");
	http_response_code(502);
	echo json_encode(['results' => [], 'error' => 'Haber servisine ulasilamadi']);
	exit;
}

// 3. Yanıtı olduğu gibi döndür (API zaten JSON dönüyor)
echo $response;
?>
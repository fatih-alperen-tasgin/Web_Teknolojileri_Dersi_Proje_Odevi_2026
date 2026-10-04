<?php
require_once 'config.php';

// Alan sinirlari. iletisim.php'deki maxlength degerleriyle ayni tutulmalidir.
const AD_MAKS = 100;
const EMAIL_MAKS = 254;
const KONU_MAKS = 150;
const MESAJ_MAKS = 2000;
const IZINLI_CINSIYETLER = ['Erkek', 'Kadın'];

// Gelen degeri metne cevirip bosluklarini temizler; dizi gibi beklenmeyen tipler bos kabul edilir.
function metinAl(string $alan): string
{
    $deger = $_POST[$alan] ?? '';
    return is_string($deger) ? trim($deger) : '';
}

// Turkce karakterler birden fazla bayt tuttugu icin uzunluk karakter bazinda olculur.
function uzunluk(string $metin): int
{
    return function_exists('mb_strlen') ? mb_strlen($metin, 'UTF-8') : strlen($metin);
}

function guvenliYaz(string $metin): string
{
    return htmlspecialchars($metin, ENT_QUOTES, 'UTF-8');
}

// Formun POST ile gönderildiğinden emin olalım
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. CSRF Token Doğrulaması
    if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Güvenlik Hatası: Geçersiz Token!");
    }

    // 2. Ham veriyi al. Kacis (escape) islemi dogrulamadan sonra, yalnizca ekrana yazarken yapilir;
    // aksi halde "&amp;" gibi donusumler uzunluk ve e-posta kontrolunu bozar.
    $ad = metinAl('ad');
    $email = metinAl('email');
    $konu = metinAl('konu');
    $mesaj = metinAl('mesaj');
    $cinsiyet = metinAl('cinsiyet');
    $onayVerildi = isset($_POST['onay']);

    // 3. Sunucu tarafi dogrulama. Tarayici kontrolleri atlatilabildigi icin asil kontrol burada yapilir.
    $hatalar = [];

    if ($ad === '') {
        $hatalar[] = 'Ad soyad boş bırakılamaz.';
    } elseif (uzunluk($ad) > AD_MAKS) {
        $hatalar[] = 'Ad soyad en fazla ' . AD_MAKS . ' karakter olabilir.';
    }

    if ($email === '') {
        $hatalar[] = 'E-posta boş bırakılamaz.';
    } elseif (uzunluk($email) > EMAIL_MAKS || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $hatalar[] = 'Geçerli bir e-posta adresi giriniz.';
    }

    if ($konu === '') {
        $hatalar[] = 'Konu boş bırakılamaz.';
    } elseif (uzunluk($konu) > KONU_MAKS) {
        $hatalar[] = 'Konu en fazla ' . KONU_MAKS . ' karakter olabilir.';
    }

    if ($mesaj === '') {
        $hatalar[] = 'Mesaj boş bırakılamaz.';
    } elseif (uzunluk($mesaj) > MESAJ_MAKS) {
        $hatalar[] = 'Mesaj en fazla ' . MESAJ_MAKS . ' karakter olabilir.';
    }

    // Yalnizca formdaki seceneklere izin verilir; disaridan gonderilen baska degerler reddedilir.
    if (!in_array($cinsiyet, IZINLI_CINSIYETLER, true)) {
        $hatalar[] = 'Lütfen geçerli bir cinsiyet seçiniz.';
    }

    if (!$onayVerildi) {
        $hatalar[] = 'Verilerinizin işlenmesi için onay vermelisiniz.';
    }

    if (!empty($hatalar)) {
        http_response_code(422);
    }
    $onay = $onayVerildi ? 'Kabul Edildi' : 'Kabul Edilmedi';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>FatEnTa | Gönderilen Bilgiler</title>
    <link href="../css/style.css" rel="stylesheet"/>
    <link href="../lib/css/bootstrap.min.css" rel="stylesheet" />
    <link href="../lib/css/all.min.css" rel="stylesheet" />
</head>
<body class="text-white">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-secondary">
  <div class="container">
    <a class="navbar-brand" href="../index.html"><i class="fa-solid fa-house"></i></a>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="../index.html">Hakkında</a></li>
        <li class="nav-item"><a class="nav-link" href="../cv.html">CV</a></li>
        <li class="nav-item"><a class="nav-link" href="../sehir.html">Şehrim</a></li>
        <li class="nav-item"><a class="nav-link active" href="../iletisim.php">İletişim</a></li>
        <li class="nav-item"><a class="nav-link" href="../takimimiz.html">Takımımız</a></li>
        <li class="nav-item"><a class="nav-link" href="../ilgi.html">İlgi Alanım</a></li>
      </ul>
      <div class="ms-auto">
        <a href="../login.php" class="btn btn-outline-warning ms-3"><i class="fa fa-sign-in-alt"></i> Giriş Yap</a>
      </div>
    </div>
  </div>
</nav>

<div class="container my-5">
    <h1 class="text-center mb-5 mt-4">Form Gönderim Sonucu</h1>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if (!empty($hatalar)): ?>
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-danger text-white fw-bold py-3">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> Form Gönderilemedi
                </div>
                <ul class="list-group list-group-flush text-dark">
                    <?php foreach ($hatalar as $hata): ?>
                    <li class="list-group-item p-3"><?php echo guvenliYaz($hata); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php else: ?>
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-warning text-dark fw-bold py-3">
                    <i class="fa-solid fa-server me-2"></i> Sunucu Tarafı İşlemleri (PHP)
                </div>
                <ul class="list-group list-group-flush text-dark">
                    <li class="list-group-item p-3"><strong>Ad Soyad:</strong> <?php echo guvenliYaz($ad); ?></li>
                    <li class="list-group-item p-3"><strong>E-posta:</strong> <?php echo guvenliYaz($email); ?></li>
                    <li class="list-group-item p-3"><strong>Cinsiyet:</strong> <?php echo guvenliYaz($cinsiyet); ?></li>
                    <li class="list-group-item p-3"><strong>Konu:</strong> <?php echo guvenliYaz($konu); ?></li>
                    <li class="list-group-item p-3"><strong>Bilgilendirme Onayı:</strong> <?php echo guvenliYaz($onay); ?></li>
                    <li class="list-group-item p-3">
                        <strong>Mesaj:</strong><br>
                        <p class="mt-2 text-muted"><?php echo nl2br(guvenliYaz($mesaj)); ?></p>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
            <div class="text-center mt-5">
                <a href="../iletisim.php" class="btn btn-outline-light px-5 py-2 rounded-pill">Geri Dön</a>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-white text-center py-3 mt-auto fixed-bottom border-top border-secondary">
    <small>&copy; 2026 Fatih Alperen TAŞĞIN. Tüm hakları saklıdır.</small>
</footer>

<script src="../lib/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
} else {
    header("Location: ../iletisim.php");
    exit();
}
?>

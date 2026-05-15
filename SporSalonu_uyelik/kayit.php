<?php
/**
 * kayit.php — Yeni Üye Kayıt İşlemi (CREATE) + Ders Kaydı + Kontenjan Kontrolü
 * -------------------------------------------------------------------------------
 * index.html ve login.html'deki "Kulübe Katıl" modal formu bu dosyaya POST gönderir.
 *
 * İşlem adımları:
 *  1. Form verilerini doğrula (sanitize)
 *  2. E-posta tekrarını kontrol et
 *  3. Transaction içinde Uyeler + Odemeler tablolarına kaydet
 *  4. Seçilen dersin kontenjanını kontrol et
 *  5. Kontenjan varsa DersKayit tablosuna ekle → basarili.html
 *  6. Kontenjan doluysa → kontenjan_dolu.html
 */

session_start();
require_once 'config.php';  // $pdo nesnesini dahil et

// ── Yalnızca POST isteklerini kabul et ─────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html');
    exit;
}

// ── Gelen verileri temizle (XSS koruması) ──────────────
$adSoyad    = trim(htmlspecialchars($_POST['ad_soyad']   ?? '', ENT_QUOTES));
$eposta     = trim(filter_var($_POST['eposta'] ?? '', FILTER_SANITIZE_EMAIL));
$adres      = trim(htmlspecialchars($_POST['adres'] ?? '', ENT_QUOTES));
$paket      = trim($_POST['paket'] ?? '');
$sifre      = $_POST['sifre'] ?? '';
$dersID     = intval($_POST['ders_id'] ?? 0);
$egitmenID  = intval($_POST['egitmen'] ?? 0);

// ── Paket ID eşlemesi (üyelik tipi adı → ID) ───────────
$paketMap = [
    'standart' => ['id' => 1, 'ucret' => 950.00],
    'gold'     => ['id' => 2, 'ucret' => 1500.00],
    'vip'      => ['id' => 3, 'ucret' => 2500.00],
];

// ── Temel doğrulama ────────────────────────────────────
$hatalar = [];

if (empty($adSoyad)) {
    $hatalar[] = 'Ad Soyad alanı boş bırakılamaz.';
}
if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
    $hatalar[] = 'Geçerli bir e-posta adresi giriniz.';
}
if (empty($adres)) {
    $hatalar[] = 'Adres alanı boş bırakılamaz.';
}
if (strlen($sifre) < 6) {
    $hatalar[] = 'Şifre en az 6 karakter olmalıdır.';
}
if (!array_key_exists($paket, $paketMap)) {
    $hatalar[] = 'Geçerli bir paket seçiniz.';
}
if ($dersID <= 0) {
    $hatalar[] = 'Lütfen bir ders seçiniz.';
}
if ($egitmenID <= 0) {
    $hatalar[] = 'Lütfen bir eğitmen seçiniz.';
}

if (!empty($hatalar)) {
    $_SESSION['hatalar'] = $hatalar;
    header('Location: ../login.html?action=register&error=1');
    exit;
}

// ── Ad / Soyad ayırma ──────────────────────────────────
$parcalar = explode(' ', $adSoyad, 2);
$ad       = $parcalar[0];
$soyad    = $parcalar[1] ?? '';

// ── E-posta benzersizliği kontrolü ─────────────────────
$stmt = $pdo->prepare("SELECT COUNT(*) FROM Uyeler WHERE Eposta = :eposta");
$stmt->execute([':eposta' => $eposta]);
if ($stmt->fetchColumn() > 0) {
    $_SESSION['hatalar'] = ['Bu e-posta adresi zaten kayıtlı.'];
    header('Location: ../login.html?action=register&error=duplicate');
    exit;
}

// ── Kontenjan ön kontrolü (kayıt öncesi) ────────────────
$kontenjanStmt = $pdo->prepare("
    SELECT 
        d.Kapasite,
        ISNULL((SELECT COUNT(*) FROM DersKayit dk WHERE dk.DersID = d.DersID), 0) AS MevcutKayit
    FROM Dersler d 
    WHERE d.DersID = :dersID
");
$kontenjanStmt->execute([':dersID' => $dersID]);
$kontenjanRow = $kontenjanStmt->fetch();

if (!$kontenjanRow) {
    $_SESSION['hatalar'] = ['Seçtiğiniz ders bulunamadı.'];
    header('Location: ../login.html?action=register&error=1');
    exit;
}

if ($kontenjanRow['MevcutKayit'] >= $kontenjanRow['Kapasite']) {
    // Kontenjan dolu — özel hata sayfasına yönlendir
    header('Location: ../kontenjan_dolu.html');
    exit;
}

// ── Yeni üyelik numarası üret ───────────────────────────
$stmt      = $pdo->query("SELECT MAX(UyeID) AS maxID FROM Uyeler");
$row       = $stmt->fetch();
$yeniID    = ($row['maxID'] ?? 0) + 1;
$uyelikNo  = '#' . str_pad($yeniID + 10000, 5, '0', STR_PAD_LEFT);

// ── Transaction: Üye + Ödeme + Ders Kaydı aynı anda ────
try {
    $pdo->beginTransaction();

    // 1) Uyeler tablosuna kayıt
    $sql = "INSERT INTO Uyeler
                (UyeID, Ad, Soyad, Eposta, Adres, KayitTarihi, Durum, UyelikTipID, UyelikNo, SifreHash)
            VALUES
                (:uyeID, :ad, :soyad, :eposta, :adres, CAST(GETDATE() AS DATE), 'Aktif', :tipID, :uyelikNo, :sifreHash)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':uyeID'    => $yeniID,
        ':ad'       => $ad,
        ':soyad'    => $soyad,
        ':eposta'   => $eposta,
        ':adres'    => $adres,
        ':tipID'    => $paketMap[$paket]['id'],
        ':uyelikNo' => $uyelikNo,
        ':sifreHash'=> password_hash($sifre, PASSWORD_DEFAULT),
    ]);

    // 2) Odemeler tablosuna ilk ödeme kaydı
    $odemeSQL = "INSERT INTO Odemeler
                    (OdemeID, Tutar, OdemeTarihi, OdemeYontemi, UyeID)
                 VALUES
                    (:odemeID, :tutar, CAST(GETDATE() AS DATE), 'Online', :uyeID)";

    $stmtOdeme = $pdo->query("SELECT MAX(OdemeID) AS maxOdemeID FROM Odemeler");
    $rowOdeme  = $stmtOdeme->fetch();
    $yeniOdemeID = ($rowOdeme['maxOdemeID'] ?? 0) + 1;

    $odemeStmt = $pdo->prepare($odemeSQL);
    $odemeStmt->execute([
        ':odemeID' => $yeniOdemeID,
        ':tutar'   => $paketMap[$paket]['ucret'],
        ':uyeID'   => $yeniID,
    ]);

    // 3) DersKayit tablosuna ders kaydı (kontenjan kontrollü)
    // Tekrar kontenjan kontrolü yap (race condition önleme)
    $kontenjanStmt2 = $pdo->prepare("
        SELECT 
            d.Kapasite,
            ISNULL((SELECT COUNT(*) FROM DersKayit dk WHERE dk.DersID = d.DersID), 0) AS MevcutKayit
        FROM Dersler d 
        WHERE d.DersID = :dersID
    ");
    $kontenjanStmt2->execute([':dersID' => $dersID]);
    $kontenjanRow2 = $kontenjanStmt2->fetch();

    if ($kontenjanRow2['MevcutKayit'] >= $kontenjanRow2['Kapasite']) {
        // Transaction içinde kontenjan doldu — rollback yap
        $pdo->rollBack();
        header('Location: ../kontenjan_dolu.html');
        exit;
    }

    // Ders kaydı ID üret
    $stmtDersKayit = $pdo->query("SELECT MAX(KayitID) AS maxKayitID FROM DersKayit");
    $rowDersKayit  = $stmtDersKayit->fetch();
    $yeniDersKayitID = ($rowDersKayit['maxKayitID'] ?? 0) + 1;

    $dersKayitSQL = "INSERT INTO DersKayit (KayitID, KayitTarihi, UyeID, DersID)
                     VALUES (:kayitID, CAST(GETDATE() AS DATE), :uyeID, :dersID)";
    
    $dersKayitStmt = $pdo->prepare($dersKayitSQL);
    $dersKayitStmt->execute([
        ':kayitID' => $yeniDersKayitID,
        ':uyeID'   => $yeniID,
        ':dersID'  => $dersID,
    ]);

    $pdo->commit();  // Üye + Ödeme + Ders Kaydı başarılıysa onayla

    // Başarı bilgisini session'a al, yönlendir
    $_SESSION['basari'] = [
        'ad'       => $ad,
        'uyelikNo' => $uyelikNo,
        'paket'    => strtoupper($paket),
    ];
    header('Location: ../basarili.html');
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();  // Hata olursa tüm işlemleri geri al
    error_log("Kayıt hatası: " . $e->getMessage());
    $_SESSION['hatalar'] = ['Kayıt sırasında bir hata oluştu. Lütfen tekrar deneyin.'];
    header('Location: ../login.html?action=register&error=db');
    exit;
}
?>

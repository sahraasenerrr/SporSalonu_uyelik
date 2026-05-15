<?php
/**
 * giris.php — Kullanıcı / Eğitmen Giriş İşlemi (READ)
 * -----------------------------------------------------
 * login.html'deki "Üye Girişi" ve "Eğitmen Girişi"
 * formları bu dosyaya POST isteği gönderir.
 *
 * Güvenlik:
 *  - Şifreler veritabanında bcrypt ile hash'li saklanır
 *  - password_verify() ile doğrulama yapılır
 *  - Session ile oturum yönetimi sağlanır
 */

session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.html');
    exit;
}

// ── Gelen veriyi al ────────────────────────────────────
$girisTipi = $_POST['giris_tipi'] ?? 'uye';    // 'uye' veya 'admin'
$kullanici = trim($_POST['kullanici'] ?? '');   // E-posta veya üyelik no
$sifre     = $_POST['sifre'] ?? '';

// ── Boşluk kontrolü ────────────────────────────────────
if (empty($kullanici) || empty($sifre)) {
    $_SESSION['giris_hata'] = 'Kullanıcı adı ve şifre boş olamaz.';
    header('Location: ../login.html?hata=bos');
    exit;
}

// ════════════════════════════════════════════════════════
// SEÇENEK A: ÜYE GİRİŞİ
// ════════════════════════════════════════════════════════
if ($girisTipi === 'uye') {

    // Eposta VEYA üyelik numarasıyla ara
    $sql = "SELECT TOP 1 u.UyeID, u.Ad, u.Soyad, u.Eposta, u.UyelikNo,
                   u.SifreHash, u.Durum,
                   ut.TipAdi AS Paket, ut.Sure_Ay,
                   u.KayitTarihi
            FROM   Uyeler u
            JOIN   UyelikTipleri ut ON u.UyelikTipID = ut.UyelikTipID
            WHERE  u.Eposta = :kullanici OR u.UyelikNo = :kullanici2";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':kullanici'  => $kullanici,
        ':kullanici2' => $kullanici,
    ]);
    $uye = $stmt->fetch();

    // Kullanıcı bulunamadı veya şifre yanlış
    if (!$uye || !password_verify($sifre, $uye['SifreHash'])) {
        $_SESSION['giris_hata'] = 'E-posta/üyelik no veya şifre hatalı.';
        header('Location: ../hatali_giris.html');
        exit;
    }

    // Pasif üye kontrolü
    if ($uye['Durum'] !== 'Aktif') {
        $_SESSION['giris_hata'] = 'Üyeliğiniz aktif değil. Lütfen resepsiyonla iletişime geçin.';
        header('Location: ../login.html?hata=pasif');
        exit;
    }

    // ── Session'a kullanıcı bilgilerini yaz ────────────
    $_SESSION['uye'] = [
        'id'         => $uye['UyeID'],
        'ad'         => $uye['Ad'],
        'soyad'      => $uye['Soyad'],
        'eposta'     => $uye['Eposta'],
        'uyelikNo'   => $uye['UyelikNo'],
        'paket'      => $uye['Paket'],
        'kayitTarih' => $uye['KayitTarihi'],
    ];

    // Giriş tarihini güncelle (isteğe bağlı log)
    // $pdo->prepare("UPDATE Uyeler SET SonGiris=NOW() WHERE UyeID=?")->execute([$uye['UyeID']]);

    header('Location: uye_paneli.php');
    exit;
}

// ════════════════════════════════════════════════════════
// SEÇENEK B: ADMİN / EĞİTMEN GİRİŞİ
// ════════════════════════════════════════════════════════
if ($girisTipi === 'admin') {

    $sql = "SELECT TOP 1 AdminID, KullaniciAdi, SifreHash
            FROM   AdminKullanicilari
            WHERE  KullaniciAdi = :kullanici";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':kullanici' => $kullanici]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($sifre, $admin['SifreHash'])) {
        $_SESSION['giris_hata'] = 'Yönetici adı veya şifre hatalı.';
        header('Location: ../hatali_giris.html');
        exit;
    }

    // Giriş tarihini güncelle
    $pdo->prepare("UPDATE AdminKullanicilari SET GirisTarihi = GETDATE() WHERE AdminID = ?")
        ->execute([$admin['AdminID']]);

    $_SESSION['admin'] = [
        'id'           => $admin['AdminID'],
        'kullaniciAdi' => $admin['KullaniciAdi'],
    ];

    header('Location: ../admin.php');
    exit;
}

// Bilinmeyen giris tipi
header('Location: ../login.html');
exit;
?>

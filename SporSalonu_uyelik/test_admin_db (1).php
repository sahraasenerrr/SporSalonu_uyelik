<?php
require_once 'C:\xampp2\htdocs\nisa\php\config.php';
try {
    $sql = "SELECT TOP 1 AdminID, KullaniciAdi, SifreHash FROM AdminKullanicilari WHERE KullaniciAdi = 'admin'";
    $stmt = $pdo->query($sql);
    $admin = $stmt->fetch();
    if ($admin) {
        echo "Kullanıcı bulundu: " . $admin['KullaniciAdi'] . "\n";
        if (password_verify('password', $admin['SifreHash'])) {
            echo "Şifre doğru.\n";
        } else {
            echo "Şifre YANLIŞ!\n";
            echo "Beklenen hash: " . $admin['SifreHash'] . "\n";
        }
    } else {
        echo "AdminKullanicilari tablosunda 'admin' bulunamadı!\n";
    }
} catch (Exception $e) {
    echo "Hata: " . $e->getMessage();
}
?>

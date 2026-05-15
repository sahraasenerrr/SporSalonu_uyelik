<?php
/**
 * ders_kayit_sil.php — Dersten Kayıt Silme İşlemi (DELETE)
 * -------------------------------------------------------------------------------
 * Üye panelinden gelen ders kaydı silme isteğini işler.
 */

session_start();
require_once 'config.php';

// Oturum kontrolü
if (!isset($_SESSION['uye'])) {
    header('Location: ../login.html');
    exit;
}

if (isset($_GET['id'])) {
    $kayitID = intval($_GET['id']);
    $uyeID = $_SESSION['uye']['id'];

    try {
        // Güvenlik: Sadece giriş yapan üyenin kendi kaydını silebilmesi için UyeID kontrolü ekliyoruz.
        $stmt = $pdo->prepare("DELETE FROM DersKayit WHERE KayitID = :kayitID AND UyeID = :uyeID");
        $stmt->execute([':kayitID' => $kayitID, ':uyeID' => $uyeID]);
        
        // Başarılı olursa üye paneline yönlendir
        header('Location: uye_paneli.php?durum=silindi');
        exit;
    } catch (PDOException $e) {
        error_log("Ders kaydı silme hatası: " . $e->getMessage());
        header('Location: uye_paneli.php?durum=hata');
        exit;
    }
} else {
    header('Location: uye_paneli.php');
    exit;
}
?>

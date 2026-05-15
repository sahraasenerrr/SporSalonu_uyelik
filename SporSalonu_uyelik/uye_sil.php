<?php
/**
 * uye_sil.php — Üyeyi Pasifleştirme / Silme (DELETE)
 * Üyeyi fiziksel silmez; UyelikYedek'e alıp Durum='Pasif' yapar.
 * URL: uye_sil.php?id=5
 */

session_start();
require_once 'config.php';

$uyeID = (int)($_GET['id'] ?? 0);

if ($uyeID <= 0) {
    header('Location: ../admin.php?mesaj=gecersiz_id');
    exit;
}

// Üyenin var olup olmadığını kontrol et
$kontrol = $pdo->prepare("SELECT UyeID, Durum FROM Uyeler WHERE UyeID = :id");
$kontrol->execute([':id' => $uyeID]);
$uye = $kontrol->fetch();

if (!$uye) {
    header('Location: ../admin.php?mesaj=bulunamadi');
    exit;
}

if ($uye['Durum'] === 'Pasif') {
    header('Location: ../admin.php?mesaj=zaten_pasif');
    exit;
}

// Transaction: Yedekle + Pasifleştir
try {
    $pdo->beginTransaction();

    // 1) UyelikYedek tablosuna kopyala
    $pdo->prepare(
        "INSERT INTO UyelikYedek (UyeID, Ad, Soyad, Eposta, UyelikNo, SilinmeTarihi)
         SELECT UyeID, Ad, Soyad, Eposta, UyelikNo, GETDATE() FROM Uyeler WHERE UyeID = :id"
    )->execute([':id' => $uyeID]);

    // 2) Üyeyi pasifleştir (soft delete)
    $pdo->prepare("UPDATE Uyeler SET Durum = 'Pasif' WHERE UyeID = :id")
        ->execute([':id' => $uyeID]);

    $pdo->commit();
    header('Location: ../admin.php?mesaj=silindi&id=' . $uyeID);

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Silme hatası (UyeID: $uyeID): " . $e->getMessage());
    header('Location: ../admin.php?mesaj=hata');
}
exit;
?>

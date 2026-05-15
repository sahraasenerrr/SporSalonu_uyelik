<?php
/**
 * ders_kayit_ekle.php — Üye Panelinden Mevcut Üyeye Yeni Ders Ekleme
 */
session_start();
require_once 'config.php';

// Oturum kontrolü
if (!isset($_SESSION['uye'])) {
    header('Location: ../login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: uye_paneli.php');
    exit;
}

$uyeID = $_SESSION['uye']['id'];
$dersID = intval($_POST['ders_id'] ?? 0);

if ($dersID <= 0) {
    header('Location: uye_paneli.php?durum=hata&mesaj=Gecersiz_Ders');
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Üyenin bu derse zaten kayıtlı olup olmadığını kontrol et
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM DersKayit WHERE UyeID = :uyeID AND DersID = :dersID");
    $checkStmt->execute([':uyeID' => $uyeID, ':dersID' => $dersID]);
    if ($checkStmt->fetchColumn() > 0) {
        $pdo->rollBack();
        header('Location: uye_paneli.php?durum=hata&mesaj=Zaten_Kayitli');
        exit;
    }

    // 2. Kontenjan kontrolü
    $kontenjanStmt = $pdo->prepare("
        SELECT 
            d.Kapasite,
            ISNULL((SELECT COUNT(*) FROM DersKayit dk WHERE dk.DersID = d.DersID), 0) AS MevcutKayit
        FROM Dersler d 
        WHERE d.DersID = :dersID
    ");
    $kontenjanStmt->execute([':dersID' => $dersID]);
    $kontenjanRow = $kontenjanStmt->fetch();

    if (!$kontenjanRow || $kontenjanRow['MevcutKayit'] >= $kontenjanRow['Kapasite']) {
        $pdo->rollBack();
        header('Location: uye_paneli.php?durum=hata&mesaj=Kontenjan_Dolu');
        exit;
    }

    // 3. Ders kaydı ekle
    $stmtDersKayit = $pdo->query("SELECT MAX(KayitID) AS maxKayitID FROM DersKayit");
    $rowDersKayit  = $stmtDersKayit->fetch();
    $yeniDersKayitID = ($rowDersKayit['maxKayitID'] ?? 0) + 1;

    $dersKayitSQL = "INSERT INTO DersKayit (KayitID, KayitTarihi, UyeID, DersID)
                     VALUES (:kayitID, CAST(GETDATE() AS DATE), :uyeID, :dersID)";
    $dersKayitStmt = $pdo->prepare($dersKayitSQL);
    $dersKayitStmt->execute([
        ':kayitID' => $yeniDersKayitID,
        ':uyeID'   => $uyeID,
        ':dersID'  => $dersID,
    ]);

    $pdo->commit();
    header('Location: uye_paneli.php?durum=eklendi');
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Ders ekleme hatası: " . $e->getMessage());
    header('Location: uye_paneli.php?durum=hata&mesaj=Sistem_Hatasi');
    exit;
}
?>

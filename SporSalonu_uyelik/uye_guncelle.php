<?php
/**
 * uye_guncelle.php — Üye Bilgilerini Güncelleme (UPDATE)
 * -------------------------------------------------------
 * admin.php'deki "Düzenle" bağlantısından gelir.
 * ?id=X GET parametresiyle üyeyi yükler,
 * form gönderilince POST ile günceller.
 */

session_start();
require_once 'config.php';

// ── Admin kontrolü ─────────────────────────────────────
// if (!isset($_SESSION['admin'])) { header('Location: ../login.html'); exit; }

$uyeID = (int)($_GET['id'] ?? $_POST['uye_id'] ?? 0);

if ($uyeID <= 0) {
    header('Location: uyeler_listele.php');
    exit;
}

$mesaj = '';

// ════════════════════════════════════════════════════════
// POST: Formu işle → güncelle
// ════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad      = trim(htmlspecialchars($_POST['ad']    ?? ''));
    $soyad   = trim(htmlspecialchars($_POST['soyad'] ?? ''));
    $eposta  = trim(filter_var($_POST['eposta'] ?? '', FILTER_SANITIZE_EMAIL));
    $adres   = trim(htmlspecialchars($_POST['adres'] ?? ''));
    $durum   = $_POST['durum']       ?? 'Aktif';
    $tipID   = (int)($_POST['tipID'] ?? 1);

    // Doğrulama
    if (empty($ad) || empty($soyad) || !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        $mesaj = '<p style="color:#ff4444;">Lütfen tüm alanları doğru doldurun.</p>';
    } else {
        try {
            $sql = "UPDATE Uyeler
                    SET    Ad          = :ad,
                           Soyad       = :soyad,
                           Eposta      = :eposta,
                           Adres       = :adres,
                           Durum       = :durum,
                           UyelikTipID = :tipID
                    WHERE  UyeID       = :uyeID";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':ad'     => $ad,
                ':soyad'  => $soyad,
                ':eposta' => $eposta,
                ':adres'  => $adres,
                ':durum'  => $durum,
                ':tipID'  => $tipID,
                ':uyeID'  => $uyeID,
            ]);

            $mesaj = '<p style="color:var(--neon);">✓ Üye bilgileri başarıyla güncellendi.</p>';
        } catch (PDOException $e) {
            error_log("Güncelleme hatası: " . $e->getMessage());
            $mesaj = '<p style="color:#ff4444;">Güncelleme sırasında bir hata oluştu.</p>';
        }
    }
}

// ════════════════════════════════════════════════════════
// GET: Mevcut üye bilgilerini çek
// ════════════════════════════════════════════════════════
$stmt = $pdo->prepare("SELECT * FROM Uyeler WHERE UyeID = :id");
$stmt->execute([':id' => $uyeID]);
$uye  = $stmt->fetch();

if (!$uye) {
    echo "Üye bulunamadı.";
    exit;
}

// Üyelik tiplerini listele (select için)
$tipler = $pdo->query("SELECT UyelikTipID, TipAdi FROM UyelikTipleri ORDER BY UyelikTipID")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Üye Düzenle | NMS CLUB</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .form-wrapper { max-width:600px; margin:140px auto; background:#111;
                        padding:40px; border:1px solid var(--neon); }
        .form-group    { margin-bottom:20px; }
        .form-group label { display:block; font-size:11px; color:#666;
                            text-transform:uppercase; font-weight:bold; margin-bottom:8px; }
        .form-group input,
        .form-group select { width:100%; background:#050505; border:1px solid #333;
                             color:#fff; padding:12px; outline:none; box-sizing:border-box; }
        .form-group input:focus,
        .form-group select:focus { border-color:var(--neon); }
        .btn-row { display:flex; gap:15px; margin-top:25px; }
    </style>
</head>
<body>
<nav>
    <div class="logo">NMS <span>YÖNETİM</span></div>
    <div class="nav-links"><a href="uyeler_listele.php">← GERİ DÖN</a></div>
</nav>

<div class="form-wrapper">
    <h2 style="font-family:'Archivo Black';margin-bottom:25px;">
        ÜYE <span>DÜZENLE</span> — #<?= htmlspecialchars($uye['UyelikNo']) ?>
    </h2>

    <?= $mesaj ?>

    <form method="POST">
        <input type="hidden" name="uye_id" value="<?= $uyeID ?>">

        <div class="form-group">
            <label>Ad</label>
            <input type="text" name="ad" value="<?= htmlspecialchars($uye['Ad']) ?>" required>
        </div>
        <div class="form-group">
            <label>Soyad</label>
            <input type="text" name="soyad" value="<?= htmlspecialchars($uye['Soyad']) ?>" required>
        </div>
        <div class="form-group">
            <label>E-posta</label>
            <input type="email" name="eposta" value="<?= htmlspecialchars($uye['Eposta']) ?>" required>
        </div>
        <div class="form-group">
            <label>Adres</label>
            <input type="text" name="adres" value="<?= htmlspecialchars($uye['Adres'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Üyelik Paketi</label>
            <select name="tipID">
                <?php foreach ($tipler as $tip): ?>
                <option value="<?= $tip['UyelikTipID'] ?>"
                    <?= $uye['UyelikTipID'] == $tip['UyelikTipID'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tip['TipAdi']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Durum</label>
            <select name="durum">
                <option value="Aktif" <?= $uye['Durum'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="Pasif" <?= $uye['Durum'] === 'Pasif' ? 'selected' : '' ?>>Pasif</option>
            </select>
        </div>

        <div class="btn-row">
            <button type="submit" class="cta-main" style="padding:12px 25px;box-shadow:none;">KAYDET</button>
            <a href="uyeler_listele.php" class="cta-main"
               style="padding:12px 25px;box-shadow:none;text-decoration:none;background:transparent;border:1px solid #fff;">
               İPTAL
            </a>
        </div>
    </form>
</div>
</body>
</html>

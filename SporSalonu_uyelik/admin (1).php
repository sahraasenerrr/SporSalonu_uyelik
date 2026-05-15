<?php
/**
 * admin.php — Dinamik Admin Paneli
 * admin.html'in PHP + DB entegreli versiyonu
 */
session_start();
require_once 'php/config.php';

// Mesaj göster
$mesaj = '';
$mesajTuru = '';
if (isset($_GET['mesaj'])) {
    $mesajlar = [
        'silindi'      => ['✓ Üye başarıyla pasifleştirildi.', 'neon'],
        'hata'         => ['✗ Bir hata oluştu.', 'red'],
        'zaten_pasif'  => ['Bu üye zaten pasif durumda.', 'red'],
    ];
    if (isset($mesajlar[$_GET['mesaj']])) {
        [$mesaj, $mesajTuru] = $mesajlar[$_GET['mesaj']];
    }
}

// Üyeleri çek
$uyeler = $pdo->query("
    SELECT u.UyeID, u.Ad, u.Soyad, u.Eposta, u.UyelikNo, u.Durum, u.KayitTarihi,
           ut.TipAdi AS Paket
    FROM   Uyeler u
    JOIN   UyelikTipleri ut ON u.UyelikTipID = ut.UyelikTipID
    ORDER  BY u.KayitTarihi DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim Paneli | NMS CLUB</title>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-container { padding:120px 8%; }
        .member-table { width:100%; border-collapse:collapse; background:#111; margin-top:30px; }
        .member-table th, .member-table td { padding:15px; text-align:left; border-bottom:1px solid #222; }
        .member-table th { color:var(--neon); font-family:'Archivo Black'; }
        .delete-btn { color:#ff4444; cursor:pointer; font-weight:bold; background:none; border:1px solid #ff4444; padding:5px 10px; transition:0.3s; text-decoration:none; font-size:12px; }
        .delete-btn:hover { background:#ff4444; color:white; }
        .edit-btn { color:var(--neon); border:1px solid var(--neon); padding:5px 10px; text-decoration:none; font-size:12px; margin-right:5px; }
        .add-member-bar { background:#111; padding:20px; border:1px solid var(--neon); display:flex; gap:15px; margin-bottom:30px; flex-wrap:wrap; }
        .add-member-bar input, .add-member-bar select { background:#000; border:1px solid #333; color:white; padding:10px; flex:1; min-width:150px; outline:none; }
        .add-member-bar input:focus, .add-member-bar select:focus { border-color:var(--neon); }
        .alert { padding:12px 20px; margin-bottom:20px; font-weight:bold; font-size:13px; }
        .badge-aktif { background:var(--neon); color:#000; padding:3px 10px; font-size:11px; font-weight:bold; }
        .badge-pasif { background:#ff4444; color:#fff; padding:3px 10px; font-size:11px; font-weight:bold; }
    </style>
</head>
<body>
<nav>
    <div class="logo">NMS <span>YÖNETİM</span></div>
    <div class="nav-links"><a href="php/cikis.php">ÇIKIŞ YAP</a></div>
</nav>

<div class="admin-container">
    <h2 style="font-family:'Archivo Black';margin-bottom:30px;">ÜYE <span>YÖNETİMİ</span></h2>

    <?php if ($mesaj): ?>
    <div class="alert" style="color:var(--<?= $mesajTuru === 'neon' ? 'neon' : '#ff4444' ?>);border:1px solid currentColor;">
        <?= $mesaj ?>
    </div>
    <?php endif; ?>

    <!-- Yeni Üye Ekleme Formu (PHP'ye bağlı) -->
    <form class="add-member-bar" action="php/kayit.php" method="POST">
        <input type="text"  name="ad_soyad" placeholder="Ad Soyad" required>
        <input type="email" name="eposta"   placeholder="E-posta"   required>
        <select name="paket" required>
            <option value="standart">Standart</option>
            <option value="gold">Gold</option>
            <option value="vip">VIP</option>
        </select>
        <button type="submit" class="cta-main" style="padding:10px 20px;box-shadow:none;">YENİ ÜYE EKLE</button>
    </form>

    <p style="color:#555;font-size:13px;">Toplam: <strong style="color:#fff"><?= count($uyeler) ?></strong> üye</p>

    <table class="member-table">
        <thead>
            <tr>
                <th>AD SOYAD</th><th>E-POSTA</th><th>ÜYELİK NO</th>
                <th>PAKET</th><th>DURUM</th><th>KAYIT TARİHİ</th><th>İŞLEMLER</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($uyeler as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['Ad'] . ' ' . $u['Soyad']) ?></td>
                <td><?= htmlspecialchars($u['Eposta']) ?></td>
                <td><?= htmlspecialchars($u['UyelikNo']) ?></td>
                <td><?= htmlspecialchars($u['Paket']) ?></td>
                <td><span class="badge-<?= strtolower($u['Durum']) ?>"><?= $u['Durum'] ?></span></td>
                <td><?= $u['KayitTarihi'] ?></td>
                <td>
                    <a href="php/uye_guncelle.php?id=<?= $u['UyeID'] ?>" class="edit-btn">DÜZENLE</a>
                    <?php if ($u['Durum'] === 'Aktif'): ?>
                    <a href="php/uye_sil.php?id=<?= $u['UyeID'] ?>"
                       onclick="return confirm('Bu üyeyi silmek istediğinize emin misiniz?')"
                       class="delete-btn">SİSTEMDEN SİL</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>

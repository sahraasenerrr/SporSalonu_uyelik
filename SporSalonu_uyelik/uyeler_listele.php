<?php
/**
 * uyeler_listele.php — Tüm Üyeleri Listeleme (READ)
 * --------------------------------------------------
 * admin.html/admin.php sayfasının üye tablosunu
 * doldurmak için kullanılır.
 * AJAX ile çağrılabilir (JSON döner) veya
 * doğrudan PHP sayfası olarak kullanılabilir.
 *
 * GET parametreleri:
 *   ?format=json   → JSON yanıtı döner (AJAX için)
 *   ?durum=Aktif   → Yalnızca aktif üyeler
 *   ?ara=metin     → Ad/soyad/e-posta araması
 */

session_start();
require_once 'config.php';

// ── Yalnızca admin erişimi ─────────────────────────────
// (Gerçek projede bu kontrol zorunludur)
// if (!isset($_SESSION['admin'])) { header('Location: ../login.html'); exit; }

// ── Filtre parametrelerini al ──────────────────────────
$durum  = $_GET['durum'] ?? null;   // 'Aktif' | 'Pasif' | null
$araTxt = $_GET['ara']   ?? null;   // Serbest metin araması
$format = $_GET['format'] ?? 'php'; // 'json' veya 'php'

// ── Dinamik WHERE koşulu oluştur ───────────────────────
$kosullar = [];
$params   = [];

if ($durum) {
    $kosullar[] = "u.Durum = :durum";
    $params[':durum'] = $durum;
}

if ($araTxt) {
    $kosullar[] = "(u.Ad LIKE :ara OR u.Soyad LIKE :ara2 OR u.Eposta LIKE :ara3 OR u.UyelikNo LIKE :ara4)";
    $like = '%' . $araTxt . '%';
    $params[':ara']  = $like;
    $params[':ara2'] = $like;
    $params[':ara3'] = $like;
    $params[':ara4'] = $like;
}

$where = !empty($kosullar) ? 'WHERE ' . implode(' AND ', $kosullar) : '';

// ── Ana sorgu: Üye + Paket bilgisi birleştir ───────────
$sql = "SELECT
            u.UyeID,
            u.Ad,
            u.Soyad,
            u.Eposta,
            u.UyelikNo,
            u.Durum,
            u.KayitTarihi,
            ut.TipAdi     AS Paket,
            ut.Ucret      AS PaketUcreti,
            -- Ödeme toplamı (alt sorgu)
            (SELECT COALESCE(SUM(o.Tutar), 0)
             FROM   Odemeler o
             WHERE  o.UyeID = u.UyeID)  AS ToplamOdeme
        FROM   Uyeler u
        JOIN   UyelikTipleri ut ON u.UyelikTipID = ut.UyelikTipID
        $where
        ORDER  BY u.KayitTarihi DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$uyeler = $stmt->fetchAll();

// ── JSON yanıtı (AJAX çağrısı için) ───────────────────
if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'toplam'  => count($uyeler),
        'data'    => $uyeler,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Üye Listesi | NMS CLUB</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-container { padding: 120px 8%; }
        .member-table { width:100%; border-collapse:collapse; background:#111; margin-top:30px; }
        .member-table th, .member-table td { padding:15px; text-align:left; border-bottom:1px solid #222; }
        .member-table th { color:var(--neon); font-family:'Archivo Black'; }
        .badge-aktif  { background:var(--neon); color:#000; padding:3px 10px; font-size:11px; font-weight:bold; }
        .badge-pasif  { background:#ff4444;     color:#fff; padding:3px 10px; font-size:11px; font-weight:bold; }
        .filter-bar   { display:flex; gap:15px; margin-bottom:20px; }
        .filter-bar input, .filter-bar select {
            background:#111; border:1px solid #333; color:#fff; padding:10px; outline:none;
        }
        .filter-bar input:focus, .filter-bar select:focus { border-color:var(--neon); }
    </style>
</head>
<body>
<nav>
    <div class="logo">NMS <span>YÖNETİM</span></div>
    <div class="nav-links"><a href="../index.html">ÇIKIŞ YAP</a></div>
</nav>

<div class="admin-container">
    <h2 style="font-family:'Archivo Black';margin-bottom:30px;">ÜYE <span>YÖNETİMİ</span></h2>

    <!-- Filtre Alanı -->
    <form class="filter-bar" method="GET">
        <input type="text"  name="ara"   placeholder="Ad, e-posta veya no ile ara…" value="<?= htmlspecialchars($araTxt ?? '') ?>">
        <select name="durum">
            <option value="">Tüm Üyeler</option>
            <option value="Aktif" <?= $durum === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Pasif" <?= $durum === 'Pasif' ? 'selected' : '' ?>>Pasif</option>
        </select>
        <button type="submit" class="cta-main" style="padding:10px 20px;box-shadow:none;">FİLTRELE</button>
        <a href="uyeler_listele.php" class="cta-main" style="padding:10px 20px;box-shadow:none;text-decoration:none;">SIFIRLA</a>
    </form>

    <p style="color:#555;font-size:13px;">Toplam: <strong style="color:#fff"><?= count($uyeler) ?></strong> üye</p>

    <table class="member-table">
        <thead>
            <tr>
                <th>ID</th><th>AD SOYAD</th><th>E-POSTA</th>
                <th>ÜYELİK NO</th><th>PAKET</th><th>DURUM</th>
                <th>KAYIT TARİHİ</th><th>TOPLAM ÖDEME</th><th>İŞLEMLER</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($uyeler as $u): ?>
            <tr>
                <td><?= $u['UyeID'] ?></td>
                <td><?= htmlspecialchars($u['Ad'] . ' ' . $u['Soyad']) ?></td>
                <td><?= htmlspecialchars($u['Eposta']) ?></td>
                <td><?= htmlspecialchars($u['UyelikNo']) ?></td>
                <td><?= htmlspecialchars($u['Paket']) ?></td>
                <td><span class="badge-<?= strtolower($u['Durum']) ?>"><?= $u['Durum'] ?></span></td>
                <td><?= $u['KayitTarihi'] ?></td>
                <td><?= number_format($u['ToplamOdeme'], 2, ',', '.') ?> ₺</td>
                <td>
                    <a href="uye_guncelle.php?id=<?= $u['UyeID'] ?>"
                       style="color:var(--neon);margin-right:10px;">DÜZENLE</a>
                    <a href="uye_sil.php?id=<?= $u['UyeID'] ?>"
                       onclick="return confirm('Bu üyeyi silmek (pasifleştirmek) istediğinize emin misiniz?')"
                       style="color:#ff4444;">SİL</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>

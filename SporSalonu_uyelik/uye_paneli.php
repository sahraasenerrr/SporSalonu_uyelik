<?php
/**
 * uye_paneli.php — Üye Paneli (READ - Dinamik)
 * Giriş yapan üyenin bilgilerini DB'den çekip gösterir.
 */
session_start();
require_once 'config.php';

// Oturum kontrolü
if (!isset($_SESSION['uye'])) {
    header('Location: ../login.html');
    exit;
}

$uyeID = $_SESSION['uye']['id'];

// vw_UyelikDurum view'ından üye bilgilerini çek
$stmt = $pdo->prepare("
    SELECT vd.*, 
           (SELECT COUNT(*) FROM DersKayit dk WHERE dk.UyeID = :id) AS KayitliDers,
           (SELECT COALESCE(SUM(o.Tutar),0) FROM Odemeler o WHERE o.UyeID = :id2) AS ToplamOdeme
    FROM   vw_UyelikDurum vd
    WHERE  vd.UyeID = :id3
");
$stmt->execute([':id' => $uyeID, ':id2' => $uyeID, ':id3' => $uyeID]);
$uye = $stmt->fetch();

if (!$uye) {
    session_destroy();
    header('Location: ../login.html');
    exit;
}

// Dersleri Çek
$stmtLessons = $pdo->prepare("
    SELECT dk.KayitID, d.DersAdi, d.Gun, 
           CONVERT(VARCHAR(5), d.BaslangicSaati, 108) + ' - ' + CONVERT(VARCHAR(5), d.BitisSaati, 108) AS Saat,
           e.Ad + ' ' + e.Soyad AS EgitmenAdi
    FROM DersKayit dk
    JOIN Dersler d ON dk.DersID = d.DersID
    JOIN Egitmenler e ON d.EgitmenID = e.EgitmenID
    WHERE dk.UyeID = :uyeID
");
$stmtLessons->execute([':uyeID' => $uyeID]);
$lessons = $stmtLessons->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Üye Paneli | NMS CLUB</title>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .panel-wrapper { padding:120px 8%; max-width:1200px; margin:0 auto; }
        .dashboard-grid { display:grid; grid-template-columns:1fr 1.5fr; gap:40px; align-items:start; }
        .profile-card { background:#111; padding:40px; border:1px solid var(--neon); box-shadow:15px 15px 0 var(--neon); }
        .info-card    { background:#111; padding:45px; border:1px solid #333; }
        .user-header h2 { font-family:'Archivo Black'; font-size:32px; text-transform:uppercase; line-height:1; }
        .user-header span { color:var(--neon); }
        .membership-id { color:#555; font-size:12px; font-weight:bold; margin-top:10px; display:block; }
        .stats-container { display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-top:30px; }
        .stat-item { background:#080808; padding:20px; border-left:4px solid var(--neon); }
        .stat-item label { font-size:10px; color:#666; text-transform:uppercase; font-weight:bold; }
        .stat-item div { font-family:'Archivo Black'; font-size:20px; margin-top:5px; }
        .info-card h3 { font-family:'Archivo Black'; font-size:24px; margin-bottom:30px; border-bottom:1px solid #222; padding-bottom:15px; }
        .detail-row { display:flex; justify-content:space-between; margin-bottom:20px; font-size:14px; border-bottom:1px solid #1a1a1a; padding-bottom:10px; }
        .detail-row span:first-child { color:#666; font-weight:bold; text-transform:uppercase; font-size:11px; }
        .detail-row span:last-child { color:white; font-weight:bold; }
        .status-badge { background:var(--neon); color:black; padding:4px 10px; font-size:10px; font-weight:bold; }
    </style>
</head>
<body>
<nav class="panel-nav">
    <div class="logo">NMS <span>ÜYE</span></div>
    <div class="nav-links">
        <a href="cikis.php" style="color:#ff4444;font-weight:bold;">GÜVENLİ ÇIKIŞ</a>
    </div>
</nav>

<div class="panel-wrapper">
    <?php if (isset($_GET['durum']) && $_GET['durum'] === 'silindi'): ?>
        <div style="background: rgba(204, 255, 0, 0.1); border: 1px solid var(--neon); color: var(--neon); padding: 15px; margin-bottom: 20px; font-size: 13px; font-weight: bold; text-align: center;">
            Ders kaydınız başarıyla silindi. Kontenjan güncellendi.
        </div>
    <?php elseif (isset($_GET['durum']) && $_GET['durum'] === 'hata'): ?>
        <div style="background: rgba(255, 68, 68, 0.1); border: 1px solid #ff4444; color: #ff4444; padding: 15px; margin-bottom: 20px; font-size: 13px; font-weight: bold; text-align: center;">
            <?php 
                if($_GET['mesaj'] == 'Zaten_Kayitli') echo 'Bu derse zaten kayıtlısınız!';
                elseif($_GET['mesaj'] == 'Kontenjan_Dolu') echo 'Maalesef bu dersin kontenjanı dolu.';
                else echo 'Bir hata oluştu.';
            ?>
        </div>
    <?php elseif (isset($_GET['durum']) && $_GET['durum'] === 'eklendi'): ?>
        <div style="background: rgba(204, 255, 0, 0.1); border: 1px solid var(--neon); color: var(--neon); padding: 15px; margin-bottom: 20px; font-size: 13px; font-weight: bold; text-align: center;">
            Yeni ders başarıyla eklendi!
        </div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <!-- Sol: Profil -->
        <div class="profile-card">
            <div class="user-header">
                <h2><?= htmlspecialchars($uye['Ad']) ?> <span><?= htmlspecialchars($uye['Soyad']) ?></span></h2>
                <span class="membership-id">ÜYELİK NO: <?= htmlspecialchars($uye['UyelikNo']) ?></span>
            </div>
            <div class="stats-container">
                <div class="stat-item">
                    <label>Kayıtlı Ders</label>
                    <div><?= $uye['KayitliDers'] ?></div>
                </div>
                <div class="stat-item">
                    <label>Toplam Ödeme</label>
                    <div><?= number_format($uye['ToplamOdeme'], 0, ',', '.') ?> ₺</div>
                </div>
            </div>
        </div>

        <!-- Sağ: Üyelik Bilgileri -->
        <div class="info-card">
            <h3>ÜYELİK DURUMU</h3>
            <div class="detail-row">
                <span>Mevcut Paket</span>
                <span style="color:var(--neon)"><?= htmlspecialchars(strtoupper($uye['MevcutPaket'])) ?></span>
            </div>
            <div class="detail-row">
                <span>Üyelik Durumu</span>
                <span class="status-badge"><?= htmlspecialchars(strtoupper($uye['UyelikDurumu'])) ?></span>
            </div>
            <div class="detail-row">
                <span>Kayıt Tarihi</span>
                <span><?= date('d.m.Y', strtotime($uye['KayitTarihi'])) ?></span>
            </div>
            <div class="detail-row">
                <span>Kalan Süre</span>
                <span style="font-family:'Archivo Black';font-size:18px;">
                    <?= max(0, (int)$uye['KalanGun']) ?> GÜN
                </span>
            </div>
        </div>
    </div>

    <!-- Alt: Kayıtlı Dersler -->
    <div class="info-card" style="margin-top: 40px;">
        <h3>KAYITLI DERSLERİM</h3>
        <?php if (empty($lessons)): ?>
            <p style="color: #666;">Henüz bir derse kayıtlı değilsiniz.</p>
        <?php else: ?>
            <div style="display: grid; gap: 15px;">
                <?php foreach ($lessons as $ders): ?>
                    <div style="background: #080808; padding: 20px; border: 1px solid #222; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-family: 'Archivo Black'; font-size: 16px; color: var(--neon);"><?= htmlspecialchars($ders['DersAdi']) ?></div>
                            <div style="font-size: 12px; color: #aaa; margin-top: 5px;">
                                <?= htmlspecialchars($ders['Gun']) ?> | <?= htmlspecialchars($ders['Saat']) ?>
                            </div>
                            <div style="font-size: 11px; color: #666; margin-top: 2px;">
                                Eğitmen: <?= htmlspecialchars($ders['EgitmenAdi']) ?>
                            </div>
                        </div>
                        <a href="ders_kayit_sil.php?id=<?= $ders['KayitID'] ?>" 
                           onclick="return confirm('Bu ders kaydını silmek istediğinize emin misiniz?')"
                           style="background: #ff4444; color: white; border: none; padding: 10px 15px; font-size: 11px; font-weight: bold; text-decoration: none; cursor: pointer;">
                           KAYDI SİL
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Yeni Ders Ekle -->
    <div class="info-card" style="margin-top: 40px; border-color: var(--neon);">
        <h3 style="color: var(--neon);">YENİ DERS EKLE</h3>
        <p style="color: #bbb; font-size: 14px; margin-bottom: 20px;">Üyeliğinize ek olarak yeni derslere kayıt olabilirsiniz.</p>
        
        <form action="ders_kayit_ekle.php" method="POST" id="yeniDersForm">
            <!-- EĞİTMEN SEÇİMİ -->
            <div style="color: var(--neon); font-family: 'Archivo Black'; font-size: 11px; letter-spacing: 2px; text-align: left; margin: 15px 0 5px; padding-top: 12px;">1. EĞİTMEN SEÇİN</div>
            <select name="egitmen" id="egitmenSelectPanel" required style="padding: 15px; background: #1a1a1a; border: 1px solid #333; color: white; outline: none; width: 100%; cursor: pointer;">
                <option value="" disabled selected>Eğitmen Yükleniyor...</option>
            </select>

            <!-- EĞİTMEN BİLGİSİ -->
            <div id="egitmenBilgiPanel" style="display: none; background: rgba(204,255,0,0.03); border: 1px solid #222; padding: 10px 15px; text-align: left; margin-top: 10px;">
                <div id="egitmenUzmanlikPanel" style="color: var(--neon); font-size: 11px; font-weight: 900; letter-spacing: 1px;"></div>
                <div id="egitmenSubePanel" style="color: #555; font-size: 11px; margin-top: 3px;"></div>
            </div>

            <!-- DERS SEÇİMİ -->
            <div style="color: var(--neon); font-family: 'Archivo Black'; font-size: 11px; letter-spacing: 2px; text-align: left; margin: 15px 0 5px; padding-top: 12px;">2. DERS SEÇİN</div>
            <div id="dersListesiPanel" style="display: flex; flex-direction: column; gap: 8px; max-height: 250px; overflow-y: auto;">
                <div style="color: #555; font-size: 12px; text-align: center; padding: 20px 0;">Önce bir eğitmen seçiniz</div>
            </div>
            <input type="hidden" name="ders_id" id="dersIdInputPanel" required>

            <button type="submit" style="background: var(--neon); color: black; border: none; padding: 15px; font-family: 'Archivo Black'; font-size: 16px; width: 100%; margin-top: 20px; cursor: pointer;">SEÇİLİ DERSE KAYIT OL</button>
        </form>
    </div>
</div>

<style>
    .ders-radio-card-pnl {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 15px; background: #0a0a0a;
        border: 1px solid #222; cursor: pointer; transition: all 0.3s;
    }
    .ders-radio-card-pnl:hover { border-color: #444; background: #111; }
    .ders-radio-card-pnl.selected { border-color: var(--neon); background: rgba(204,255,0,0.03); }
    .ders-radio-card-pnl.dolu { opacity: 0.4; cursor: not-allowed; border-color: #ff4444; }
    .ders-radio-card-pnl input[type="radio"] { display: none; }
    .radio-dot-pnl { width: 16px; height: 16px; border: 2px solid #444; border-radius: 50%; flex-shrink: 0; position: relative; transition: 0.3s; }
    .ders-radio-card-pnl.selected .radio-dot-pnl { border-color: var(--neon); }
    .ders-radio-card-pnl.selected .radio-dot-pnl::after { content: ''; width: 8px; height: 8px; background: var(--neon); border-radius: 50%; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); }
    .kontenjan-badge-pnl { font-size: 10px; font-weight: 900; padding: 4px 10px; letter-spacing: 0.5px; flex-shrink: 0; }
    .kontenjan-badge-pnl.var { color: var(--neon); border: 1px solid var(--neon); }
    .kontenjan-badge-pnl.dolu { color: #ff4444; border: 1px solid #ff4444; }
</style>

<script>
    let egitmenDataPanel = [];

    document.addEventListener('DOMContentLoaded', function() {
        // Eğitmenleri yükle
        fetch('egitmen_ders_listele.php')
            .then(res => res.json())
            .then(data => {
                const select = document.getElementById('egitmenSelectPanel');
                if (data.success) {
                    egitmenDataPanel = data.egitmenler;
                    select.innerHTML = '<option value="" disabled selected>Eğitmen Seçiniz</option>';
                    data.egitmenler.forEach(e => {
                        const opt = document.createElement('option');
                        opt.value = e.EgitmenID;
                        opt.textContent = e.EgitmenAdi + ' — ' + e.UzmanlikAlani + ' (' + e.SubeAdi + ')';
                        select.appendChild(opt);
                    });
                }
            })
            .catch(err => {
                document.getElementById('egitmenSelectPanel').innerHTML = '<option value="" disabled selected>Eğitmen yüklenemedi</option>';
            });
    });

    // Eğitmen seçildiğinde
    document.getElementById('egitmenSelectPanel').addEventListener('change', function() {
        const egitmenID = parseInt(this.value);
        const egitmen = egitmenDataPanel.find(e => e.EgitmenID === egitmenID);
        const container = document.getElementById('dersListesiPanel');
        const bilgiDiv = document.getElementById('egitmenBilgiPanel');

        if (egitmen) {
            document.getElementById('egitmenUzmanlikPanel').textContent = '🏋️ ' + egitmen.UzmanlikAlani;
            document.getElementById('egitmenSubePanel').textContent = '📍 ' + egitmen.SubeAdi + ' Şubesi';
            bilgiDiv.style.display = 'block';
        }

        document.getElementById('dersIdInputPanel').value = '';

        if (!egitmen || !egitmen.Dersler || egitmen.Dersler.length === 0) {
            container.innerHTML = '<div style="color:#555;font-size:12px;text-align:center;padding:20px 0;">Bu eğitmen için ders bulunamadı</div>';
            return;
        }

        container.innerHTML = '';
        egitmen.Dersler.forEach(ders => {
            const isDolu = ders.KalanKontenjan <= 0;
            const card = document.createElement('label');
            card.className = 'ders-radio-card-pnl' + (isDolu ? ' dolu' : '');
            card.innerHTML = `
                <input type="radio" name="ders_secim_pnl" value="${ders.DersID}" ${isDolu ? 'disabled' : ''}>
                <div class="radio-dot-pnl"></div>
                <div style="flex:1;text-align:left;">
                    <div style="color:white;font-weight:bold;font-size:13px;margin-bottom:3px;">${ders.DersAdi}</div>
                    <div style="color:#666;font-size:11px;">${ders.Gun} • ${ders.Saat}</div>
                </div>
                <span class="kontenjan-badge-pnl ${isDolu ? 'dolu' : 'var'}">
                    ${isDolu ? 'DOLU' : ders.KalanKontenjan + ' YER'}
                </span>
            `;
            if (!isDolu) {
                card.addEventListener('click', function() {
                    container.querySelectorAll('.ders-radio-card-pnl').forEach(c => c.classList.remove('selected'));
                    card.classList.add('selected');
                    card.querySelector('input').checked = true;
                    document.getElementById('dersIdInputPanel').value = ders.DersID;
                });
            }
            container.appendChild(card);
        });
    });

    document.getElementById('yeniDersForm').addEventListener('submit', function(e) {
        if (!document.getElementById('dersIdInputPanel').value) {
            e.preventDefault();
            alert('Lütfen kayıt olmak için bir ders seçiniz!');
        }
    });
</script>
</body>
</html>

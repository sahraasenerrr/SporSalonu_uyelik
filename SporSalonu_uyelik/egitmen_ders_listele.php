<?php
/**
 * egitmen_ders_listele.php — Eğitmen ve Ders Listesi API
 * -------------------------------------------------------
 * Kayıt formundaki AJAX isteğine JSON yanıt döner.
 * Eğitmen seçildiğinde o eğitmenin dersleri + kontenjan bilgisi listelenir.
 */

header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

try {
    // Tüm eğitmenleri ve derslerini getir
    $sql = "SELECT 
                e.EgitmenID,
                e.Ad + ' ' + e.Soyad AS EgitmenAdi,
                e.UzmanlikAlani,
                s.SubeAdi,
                d.DersID,
                d.DersAdi,
                d.Gun,
                CONVERT(VARCHAR(5), d.BaslangicSaati, 108) + ' - ' + CONVERT(VARCHAR(5), d.BitisSaati, 108) AS Saat,
                d.Kapasite,
                d.Kapasite - ISNULL((SELECT COUNT(*) FROM DersKayit dk WHERE dk.DersID = d.DersID), 0) AS KalanKontenjan
            FROM Egitmenler e
            JOIN Dersler d ON e.EgitmenID = d.EgitmenID
            JOIN Subeler s ON e.SubeID    = s.SubeID
            ORDER BY e.EgitmenID, d.Gun";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();

    // Eğitmenleri grupla
    $egitmenler = [];
    foreach ($rows as $row) {
        $egitmenID = $row['EgitmenID'];
        
        if (!isset($egitmenler[$egitmenID])) {
            $egitmenler[$egitmenID] = [
                'EgitmenID'      => (int)$egitmenID,
                'EgitmenAdi'     => $row['EgitmenAdi'],
                'UzmanlikAlani'  => $row['UzmanlikAlani'],
                'SubeAdi'        => $row['SubeAdi'],
                'Dersler'        => []
            ];
        }

        $egitmenler[$egitmenID]['Dersler'][] = [
            'DersID'         => (int)$row['DersID'],
            'DersAdi'        => $row['DersAdi'],
            'Gun'            => $row['Gun'],
            'Saat'           => $row['Saat'],
            'Kapasite'       => (int)$row['Kapasite'],
            'KalanKontenjan' => (int)$row['KalanKontenjan']
        ];
    }

    echo json_encode([
        'success'    => true,
        'egitmenler' => array_values($egitmenler)
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Veri alınırken hata oluştu: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>

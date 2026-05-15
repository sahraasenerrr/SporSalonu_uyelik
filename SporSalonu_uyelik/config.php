<?php
/**
 * config.php — NMS CLUB MS SQL Server Bağlantı Yapılandırması
 */

// ── Bağlantı Sabitleri ──────────────────────────────────
define('DB_HOST',    '.\SQLEXPRESS');   // MS SQL Sunucu Adı
define('DB_NAME',    'nmsclub');        // Oluşturduğumuz veritabanı adı
define('DB_USER',    '');               // Windows Auth kullandığımız için boş
define('DB_PASS',    '');               // Windows Auth kullandığımız için boş

// ── PDO MS SQL Server Bağlantısı ────────────────────────
// "TrustServerCertificate=1" yerel sunucularda sertifika hatasını önler
// Windows Authentication için "TrustServerCertificate=1" yeterlidir veya 
// ODBC Driver bağlantısı için standart format kullanılır.
$dsn = "sqlsrv:Server=" . DB_HOST . ";Database=" . DB_NAME . ";TrustServerCertificate=1";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Hataları exception olarak fırlat
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Sonuçları ilişkisel dizi olarak al
];

try {
    // Windows Auth ile bağlanmak için kullanıcı adı ve şifre boş bırakılır
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("MS SQL Server bağlantı hatası: " . $e->getMessage());
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Sunucu hatası: MS SQL Server veritabanına bağlanılamadı. Hata: ' . $e->getMessage()
    ]));
}
?>

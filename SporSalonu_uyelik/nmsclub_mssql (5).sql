-- VERİTABANINI OLUŞTUR VE KULLAN
IF NOT EXISTS (SELECT name FROM master.sys.databases WHERE name = N'nmsclub')
BEGIN
    CREATE DATABASE nmsclub;
END
GO

USE nmsclub;
GO

-- 1. TABLO OLUŞTURMA
-- Şubeler
CREATE TABLE Subeler (
    SubeID   INT PRIMARY KEY,
    SubeAdi  NVARCHAR(100) NOT NULL,
    SubeTipi NVARCHAR(50),
    Adres    NVARCHAR(255)
);
GO

-- Üyelik Tipleri
CREATE TABLE UyelikTipleri(
    UyelikTipID INT PRIMARY KEY,
    TipAdi      NVARCHAR(50)    NOT NULL,
    Ucret       DECIMAL(10,2)   NOT NULL,
    Sure_Ay     INT             NOT NULL
);
GO

-- Eğitmenler
CREATE TABLE Egitmenler (
    EgitmenID      INT PRIMARY KEY,
    Ad             NVARCHAR(50)  NOT NULL,
    Soyad          NVARCHAR(50)  NOT NULL,
    UzmanlikAlani  NVARCHAR(100),
    MaasiBilgisi   DECIMAL(10,2),
    Eposta         NVARCHAR(100),
    SubeID         INT REFERENCES Subeler(SubeID)
);
GO

-- Üyeler
CREATE TABLE Uyeler (
    UyeID        INT PRIMARY KEY,
    Ad           NVARCHAR(50)  NOT NULL,
    Soyad        NVARCHAR(50)  NOT NULL,
    Eposta       NVARCHAR(100),
    Adres        NVARCHAR(255),
    KayitTarihi  DATE          NOT NULL DEFAULT GETDATE(),
    Durum        NVARCHAR(20)  DEFAULT 'Aktif',
    UyelikTipID  INT REFERENCES UyelikTipleri(UyelikTipID), 
    UyelikNo     NVARCHAR(10)  UNIQUE,
    SifreHash    NVARCHAR(255) -- Web sitesinden giriş için gerekli
);
GO

-- Ödemeler
CREATE TABLE Odemeler (
    OdemeID       INT           NOT NULL PRIMARY KEY,
    Tutar         DECIMAL(10,2) NOT NULL,
    OdemeTarihi   DATE          NOT NULL DEFAULT GETDATE(),
    OdemeYontemi  NVARCHAR(50),        
    UyeID         INT REFERENCES Uyeler(UyeID)
);
GO

-- Dersler 
CREATE TABLE Dersler (
    DersID         INT          NOT NULL PRIMARY KEY,
    DersAdi        NVARCHAR(100) NOT NULL,
    SalonNo        NVARCHAR(10),
    BaslangicSaati TIME         NOT NULL,
    BitisSaati     TIME,
    Gun            NVARCHAR(20) NOT NULL,
    Kapasite       INT          NOT NULL,
    EgitmenID      INT REFERENCES Egitmenler(EgitmenID),
    SubeID         INT REFERENCES Subeler(SubeID)
);
GO

-- Ders Kayıtları
CREATE TABLE DersKayit (
    KayitID     INT  NOT NULL PRIMARY KEY,
    KayitTarihi DATE NOT NULL DEFAULT GETDATE(),
    UyeID       INT REFERENCES Uyeler(UyeID),
    DersID      INT REFERENCES Dersler(DersID)
);
GO

-- Antrenman Programları
CREATE TABLE AntrenmanProgrami (
    ProgramID        INT IDENTITY(1,1) PRIMARY KEY,
    ProgramDetaylari NVARCHAR(MAX),
    BaslangicTarihi  DATE NOT NULL DEFAULT GETDATE(),
    Sure_Hafta       INT  NOT NULL,
    UyeID            INT  NOT NULL REFERENCES Uyeler(UyeID),
    EgitmenID        INT  NOT NULL REFERENCES Egitmenler(EgitmenID)
);
GO

-- Üye Durum Değişiklik Logu
CREATE TABLE UyeDurumLog (
    LogID        INT IDENTITY PRIMARY KEY,
    UyeID        INT,
    EskiDurum    NVARCHAR(20),
    YeniDurum    NVARCHAR(20),
    DegisimTarihi DATETIME DEFAULT GETDATE()
);
GO

-- Silinmiş Üyeler Yedeği
CREATE TABLE UyelikYedek (
    UyeID         INT,
    Ad            NVARCHAR(50),
    Soyad         NVARCHAR(50),
    Eposta        NVARCHAR(100),
    UyelikNo      NVARCHAR(10),
    SilinmeTarihi DATETIME
);
GO

-- Admin Kullanıcıları 
CREATE TABLE AdminKullanicilari (
    AdminID    INT IDENTITY PRIMARY KEY,
    KullaniciAdi NVARCHAR(50) NOT NULL UNIQUE,
    SifreHash  NVARCHAR(255) NOT NULL,
    GirisTarihi DATETIME
);
GO

-- 2. VERİ EKLEME (INSERT)

-- 2. ADIM: ŞUBELER
INSERT INTO Subeler VALUES (1, 'Başakşehir', 'Merkez',           'Başakşehir, İstanbul');
INSERT INTO Subeler VALUES (2, 'Bağcılar',   'NMS Express',      'Bağcılar, İstanbul');
INSERT INTO Subeler VALUES (3, 'Kadıköy',    'Premium Lounge',   'Kadıköy, İstanbul');
INSERT INTO Subeler VALUES (4, 'Ümraniye',   'Performance Lab',  'Ümraniye, İstanbul');
GO

-- 3. ADIM: ÜYELİK TİPLERİ
INSERT INTO UyelikTipleri VALUES (1, 'Standart', 950.00,  1);
INSERT INTO UyelikTipleri VALUES (2, 'Gold',     1500.00, 1);
INSERT INTO UyelikTipleri VALUES (3, 'VIP',      2500.00, 1);
GO

-- 4. ADIM: EĞİTMENLER 
INSERT INTO Egitmenler (EgitmenID, Ad, Soyad, UzmanlikAlani, MaasiBilgisi, Eposta, SubeID) VALUES 
(1, 'Can',   'Yılmaz', 'Bodybuilding', 25000.00, 'can@nmsclub.com',   1),
(2, 'Elif',  'Kaya',   'Pilates',      24000.00, 'elif@nmsclub.com',  1),
(3, 'Mert',  'Demir',  'CrossFit',     22000.00, 'mert@nmsclub.com',  2),
(4, 'Sena',  'Ay',     'Yoga',         20000.00, 'sena@nmsclub.com',  2),
(5, 'Deniz', 'Yücel',  'Boxing',       23000.00, 'deniz.y@nmsclub.com',3),
(6, 'Arda',  'Kurt',   'Athletic',     21000.00, 'arda@nmsclub.com',  3),
(7, 'Melis', 'Tan',    'Zumba',        19000.00, 'melis@nmsclub.com', 4),
(8, 'Kerem', 'Işık',   'Mobility',     18000.00, 'kerem@nmsclub.com', 4),
(9, 'Cem',   'Bulut',  'Kickboxing',   24000.00, 'cem@nmsclub.com',   1),
(10,'Gizem', 'Yıldız', 'Spinning',     21000.00, 'gizem@nmsclub.com', 3);
GO

-- 5. ADIM: ÜYELER (Web sitesi giriş şifreleri "123456" olarak eklendi)
INSERT INTO Uyeler (UyeID, Ad, Soyad, Eposta, Adres, KayitTarihi, Durum, UyelikTipID, UyelikNo, SifreHash)
VALUES (1, 'Sahra', 'Aydın', 'sahra@email.com', 'Başakşehir', '2026-01-01', 'Aktif', 3, '#10001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO Uyeler (UyeID, Ad, Soyad, Eposta, Adres, KayitTarihi, Durum, UyelikTipID, UyelikNo, SifreHash)
VALUES (2, 'Ali', 'Yılmaz', 'ali@email.com', 'Bağcılar', '2026-01-15', 'Aktif', 1, '#10002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
GO

-- 6. ADIM: ÖDEMELER VE DERSLER
INSERT INTO Odemeler (OdemeID, Tutar, OdemeTarihi, UyeID) VALUES 
(1, 2500.00, '2026-01-01', 1),
(2, 950.00,  '2026-01-15', 2);

-- ── TÜM EĞİTMENLER İÇİN DERSLER ──────────────────────────
-- Can Yılmaz (EgitmenID=1, SubeID=1 - Başakşehir) - Bodybuilding
INSERT INTO Dersler VALUES (1,  'Hypertrophy Focus',    'A1', '08:00', '10:00', 'Pazartesi',  20, 1, 1);
INSERT INTO Dersler VALUES (2,  'Strength Building',    'A1', '08:00', '10:00', 'Sali',       20, 1, 1);
INSERT INTO Dersler VALUES (3,  'Powerlifting Basics',  'A1', '17:00', '18:30', 'Carsamba',   15, 1, 1);
INSERT INTO Dersler VALUES (4,  'Upper Body Blast',     'A1', '17:00', '18:30', 'Persembe',   15, 1, 1);
INSERT INTO Dersler VALUES (5,  'Full Body Recovery',   'A1', '09:00', '11:00', 'Cuma',       20, 1, 1);

-- Elif Kaya (EgitmenID=2, SubeID=1 - Başakşehir) - Pilates
INSERT INTO Dersler VALUES (6,  'Core Stability',       'B1', '10:00', '11:30', 'Pazartesi',  12, 2, 1);
INSERT INTO Dersler VALUES (7,  'Reformer Foundation',  'B1', '09:00', '10:30', 'Sali',       10, 2, 1);
INSERT INTO Dersler VALUES (8,  'Spine Health',         'B1', '10:00', '11:30', 'Carsamba',   12, 2, 1);
INSERT INTO Dersler VALUES (9,  'Advanced Reformer',    'B1', '19:00', '20:30', 'Persembe',   10, 2, 1);
INSERT INTO Dersler VALUES (10, 'Flexibility Flow',     'B1', '09:00', '10:30', 'Cuma',       15, 2, 1);

-- Mert Demir (EgitmenID=3, SubeID=2 - Bağcılar) - CrossFit
INSERT INTO Dersler VALUES (11, 'WOD - Level 1',           'A2', '18:00', '19:30', 'Pazartesi', 20, 3, 2);
INSERT INTO Dersler VALUES (12, 'Strength & Conditioning', 'A2', '18:00', '19:30', 'Sali',      20, 3, 2);
INSERT INTO Dersler VALUES (13, 'Morning Burn',            'A2', '08:00', '09:30', 'Carsamba',  18, 3, 2);
INSERT INTO Dersler VALUES (14, 'Gymnastics Skills',       'A2', '18:00', '19:30', 'Persembe',  15, 3, 2);
INSERT INTO Dersler VALUES (15, 'Endurance Pro',           'A2', '19:00', '20:30', 'Cuma',      20, 3, 2);

-- Sena Ay (EgitmenID=4, SubeID=2 - Bağcılar) - Yoga
INSERT INTO Dersler VALUES (16, 'Sunrise Flow',   'B2', '07:30', '08:45', 'Pazartesi', 15, 4, 2);
INSERT INTO Dersler VALUES (17, 'Ashtanga Intro',  'B2', '07:30', '08:45', 'Sali',     15, 4, 2);
INSERT INTO Dersler VALUES (18, 'Evening Zen',     'B2', '19:00', '20:15', 'Persembe', 12, 4, 2);
INSERT INTO Dersler VALUES (19, 'Vinyasa Burn',    'B2', '07:30', '08:45', 'Cuma',     15, 4, 2);
INSERT INTO Dersler VALUES (20, 'Deep Stretch',    'B2', '10:00', '11:30', 'Cumartesi',18, 4, 2);

-- Deniz Yücel (EgitmenID=5, SubeID=3 - Kadıköy) - Boxing
INSERT INTO Dersler VALUES (21, 'Heavy Bag Work',    'C1', '19:30', '21:00', 'Pazartesi', 16, 5, 3);
INSERT INTO Dersler VALUES (22, 'Footwork Drills',   'C1', '19:30', '21:00', 'Sali',     16, 5, 3);
INSERT INTO Dersler VALUES (23, 'Boxing Basics',     'C1', '19:30', '21:00', 'Carsamba', 20, 5, 3);
INSERT INTO Dersler VALUES (24, 'Counter Punching',  'C1', '19:30', '21:00', 'Persembe', 14, 5, 3);
INSERT INTO Dersler VALUES (25, 'Sparring Class',    'C1', '14:00', '15:30', 'Cumartesi',10, 5, 3);

-- Arda Kurt (EgitmenID=6, SubeID=3 - Kadıköy) - Athletic
INSERT INTO Dersler VALUES (26, 'Agility & Speed',      'C2', '10:00', '11:30', 'Pazartesi', 18, 6, 3);
INSERT INTO Dersler VALUES (27, 'Vertical Jump',         'C2', '10:00', '11:30', 'Sali',     18, 6, 3);
INSERT INTO Dersler VALUES (28, 'Functional Strength',   'C2', '18:00', '19:30', 'Carsamba', 20, 6, 3);
INSERT INTO Dersler VALUES (29, 'Explosive Power',       'C2', '18:00', '19:30', 'Persembe', 15, 6, 3);
INSERT INTO Dersler VALUES (30, 'Plyometrics',           'C2', '10:00', '11:30', 'Cuma',     18, 6, 3);

-- Melis Tan (EgitmenID=7, SubeID=4 - Ümraniye) - Zumba
INSERT INTO Dersler VALUES (31, 'Cardio Dance',   'D1', '18:30', '19:30', 'Pazartesi', 25, 7, 4);
INSERT INTO Dersler VALUES (32, 'Zumba Party',    'D1', '18:30', '19:30', 'Sali',      25, 7, 4);
INSERT INTO Dersler VALUES (33, 'Morning Groove', 'D1', '09:00', '10:00', 'Carsamba',  20, 7, 4);
INSERT INTO Dersler VALUES (34, 'Hip Hop Fit',    'D1', '18:30', '19:30', 'Persembe',  25, 7, 4);
INSERT INTO Dersler VALUES (35, 'Latin Mix',      'D1', '19:00', '20:00', 'Cuma',      25, 7, 4);

-- Kerem Işık (EgitmenID=8, SubeID=4 - Ümraniye) - Mobility
INSERT INTO Dersler VALUES (36, 'Dynamic Stretch',   'D2', '09:00', '10:00', 'Pazartesi', 15, 8, 4);
INSERT INTO Dersler VALUES (37, 'Hip & Spine Flow',  'D2', '19:00', '20:00', 'Sali',     15, 8, 4);
INSERT INTO Dersler VALUES (38, 'Active Recovery',   'D2', '09:00', '10:00', 'Carsamba', 12, 8, 4);
INSERT INTO Dersler VALUES (39, 'Joint Flow',        'D2', '09:00', '10:00', 'Persembe', 12, 8, 4);
INSERT INTO Dersler VALUES (40, 'Total Recovery',    'D2', '11:00', '12:30', 'Pazar',    18, 8, 4);

-- Cem Bulut (EgitmenID=9, SubeID=1 - Başakşehir) - Kickboxing
INSERT INTO Dersler VALUES (41, 'Kickboxing Intro',  'E1', '19:00', '20:30', 'Pazartesi', 15, 9, 1);
INSERT INTO Dersler VALUES (42, 'Advanced Sparring', 'E1', '19:00', '20:30', 'Sali',      10, 9, 1);
INSERT INTO Dersler VALUES (43, 'Heavy Bag Focus',   'E1', '10:00', '11:30', 'Carsamba',  15, 9, 1);
INSERT INTO Dersler VALUES (44, 'Cardio Kickboxing', 'E1', '19:00', '20:30', 'Persembe',  20, 9, 1);
INSERT INTO Dersler VALUES (45, 'Fight Prep',        'E1', '12:00', '13:30', 'Cumartesi', 12, 9, 1);

-- Gizem Yıldız (EgitmenID=10, SubeID=3 - Kadıköy) - Spinning
INSERT INTO Dersler VALUES (46, 'Morning Ride',      'E2', '07:00', '08:00', 'Pazartesi', 20, 10, 3);
INSERT INTO Dersler VALUES (47, 'Endurance Ride',    'E2', '07:00', '08:00', 'Sali',      20, 10, 3);
INSERT INTO Dersler VALUES (48, 'High Intensity',    'E2', '18:00', '19:00', 'Carsamba',  20, 10, 3);
INSERT INTO Dersler VALUES (49, 'Mountain Climb',    'E2', '18:00', '19:00', 'Persembe',  20, 10, 3);
INSERT INTO Dersler VALUES (50, 'Weekend Burn',      'E2', '11:00', '12:00', 'Pazar',     20, 10, 3);

INSERT INTO DersKayit (KayitID, KayitTarihi, UyeID, DersID) VALUES 
(1, '2026-01-05', 1, 1),
(2, '2026-01-15', 2, 11);
GO

-- Admin şifresi (admin123) eklendi
INSERT INTO AdminKullanicilari (KullaniciAdi, SifreHash)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
GO

-- 3. GÜNCELLEMELER (UPDATE)
UPDATE Dersler SET Kapasite = 25 WHERE DersAdi = 'Hypertrophy Focus'; 
GO

-- 4. SİLME (DELETE)
DELETE FROM DersKayit WHERE UyeID IN (SELECT UyeID FROM Uyeler WHERE Durum = 'Pasif'); 
GO

-- 5. SORGULAR (SELECT)
-- (SSMS üzerinden manuel olarak da çalıştırılabilirler)

-- 6. VIEW'LAR
GO
CREATE OR ALTER VIEW vw_AktifUyeler AS
SELECT u.UyeID, u.Ad, u.Soyad, u.UyelikNo,
       ut.TipAdi AS Paket, u.Eposta, u.Durum
FROM Uyeler u
JOIN UyelikTipleri ut ON u.UyelikTipID = ut.UyelikTipID
WHERE u.Durum = 'Aktif';
GO

CREATE OR ALTER VIEW vw_EgitmenDersler AS
SELECT e.Ad + ' ' + e.Soyad AS Egitmen,
       e.UzmanlikAlani,
       s.SubeAdi,
       d.Gun, d.BaslangicSaati, d.BitisSaati, d.DersAdi, d.Kapasite,
       d.DersID,
       e.EgitmenID
FROM Egitmenler e
JOIN Dersler d    ON e.EgitmenID = d.EgitmenID
JOIN Subeler s    ON e.SubeID    = s.SubeID;
GO

-- Ders Kontenjan Durumunu Gösteren View
CREATE OR ALTER VIEW vw_DersKontenjan AS
SELECT 
    d.DersID,
    d.DersAdi,
    d.Kapasite,
    e.Ad + ' ' + e.Soyad AS Egitmen,
    e.EgitmenID,
    e.UzmanlikAlani,
    s.SubeAdi,
    d.Gun,
    CONVERT(VARCHAR(5), d.BaslangicSaati, 108) + ' - ' + CONVERT(VARCHAR(5), d.BitisSaati, 108) AS Saat,
    ISNULL(kayitSayisi.Sayi, 0) AS MevcutKayit,
    d.Kapasite - ISNULL(kayitSayisi.Sayi, 0) AS KalanKontenjan
FROM Dersler d
JOIN Egitmenler e ON d.EgitmenID = e.EgitmenID
JOIN Subeler s    ON d.SubeID    = s.SubeID
LEFT JOIN (
    SELECT DersID, COUNT(*) AS Sayi
    FROM DersKayit
    GROUP BY DersID
) kayitSayisi ON d.DersID = kayitSayisi.DersID;
GO

CREATE OR ALTER VIEW vw_UyelikDurum AS
SELECT u.UyeID, u.Ad, u.Soyad, u.UyelikNo,
       ut.TipAdi  AS MevcutPaket,
       u.Durum    AS UyelikDurumu,
       u.KayitTarihi,
       DATEDIFF(DAY, GETDATE(),
           DATEADD(MONTH, ut.Sure_Ay * 12, u.KayitTarihi)) AS KalanGun
FROM Uyeler u
JOIN UyelikTipleri ut ON u.UyelikTipID = ut.UyelikTipID;
GO

-- 7. STORED PROCEDURE'LAR
GO
CREATE OR ALTER PROCEDURE spUyeEkle
    @UyeID      INT,
    @Ad         NVARCHAR(50),
    @Soyad      NVARCHAR(50),
    @Eposta     NVARCHAR(100),
    @Adres      NVARCHAR(255),
    @TipID      INT,
    @UyelikNo   NVARCHAR(10)
AS
BEGIN
    INSERT INTO Uyeler (UyeID, Ad, Soyad, Eposta, Adres, KayitTarihi, Durum, UyelikTipID, UyelikNo, SifreHash)
    VALUES (@UyeID, @Ad, @Soyad, @Eposta, @Adres, GETDATE(), 'Aktif', @TipID, @UyelikNo, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
END;
GO

CREATE OR ALTER PROCEDURE spUyeSil
    @UyeID INT
AS
BEGIN
    INSERT INTO UyelikYedek (UyeID, Ad, Soyad, Eposta, UyelikNo, SilinmeTarihi)
    SELECT UyeID, Ad, Soyad, Eposta, UyelikNo, GETDATE()
    FROM Uyeler WHERE UyeID = @UyeID;

    UPDATE Uyeler SET Durum = 'Pasif' WHERE UyeID = @UyeID;
END;
GO

-- ── KONTENJAN KONTROLLÜ DERS KAYIT PROCEDURE ──────────────
-- Üye kayıt sırasında ders+eğitmen seçimi yapıldığında kontenjanı kontrol eder
-- Eğer yer varsa kaydı oluşturur, yoksa hata döner
CREATE OR ALTER PROCEDURE spDersKayitKontenjanKontrol
    @UyeID   INT,
    @DersID  INT,
    @Sonuc   INT OUTPUT        -- 0 = başarılı, 1 = kontenjan dolu, 2 = zaten kayıtlı
AS
BEGIN
    SET NOCOUNT ON;

    -- Üye bu derse zaten kayıtlı mı?
    IF EXISTS (SELECT 1 FROM DersKayit WHERE UyeID = @UyeID AND DersID = @DersID)
    BEGIN
        SET @Sonuc = 2;
        RETURN;
    END

    -- Kontenjan kontrolü
    DECLARE @Kapasite INT, @MevcutKayit INT;

    SELECT @Kapasite = Kapasite FROM Dersler WHERE DersID = @DersID;

    SELECT @MevcutKayit = COUNT(*) FROM DersKayit WHERE DersID = @DersID;

    IF @MevcutKayit >= @Kapasite
    BEGIN
        SET @Sonuc = 1;  -- Kontenjan dolu
        RETURN;
    END

    -- Yeni kayıt ID üret
    DECLARE @YeniKayitID INT;
    SELECT @YeniKayitID = ISNULL(MAX(KayitID), 0) + 1 FROM DersKayit;

    -- Kaydı oluştur
    INSERT INTO DersKayit (KayitID, KayitTarihi, UyeID, DersID)
    VALUES (@YeniKayitID, CAST(GETDATE() AS DATE), @UyeID, @DersID);

    SET @Sonuc = 0;  -- Başarılı
END;
GO

-- Eğitmenleri ve derslerini listeleyen procedure (AJAX için)
CREATE OR ALTER PROCEDURE spEgitmenDersListele
AS
BEGIN
    SET NOCOUNT ON;
    SELECT 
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
    ORDER BY e.EgitmenID, d.Gun;
END;
GO

-- 8. TRIGGER'LAR
GO
CREATE OR ALTER TRIGGER trgUyeDurumDegisimi
ON Uyeler
AFTER UPDATE
AS
BEGIN
    IF UPDATE(Durum)
    BEGIN
        INSERT INTO UyeDurumLog (UyeID, EskiDurum, YeniDurum)
        SELECT i.UyeID, d.Durum, i.Durum
        FROM inserted i
        JOIN deleted d ON i.UyeID = d.UyeID
        WHERE i.Durum <> d.Durum;
    END
END;
GO

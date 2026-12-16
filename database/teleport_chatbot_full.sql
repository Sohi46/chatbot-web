-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: teleport_chatbot
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `administrator`
--

DROP TABLE IF EXISTS `administrator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `administrator` (
  `administrator_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `email` varchar(80) NOT NULL,
  `kata_sandi` varchar(100) NOT NULL,
  `nama_lengkap` varchar(60) NOT NULL,
  `peran` enum('superadmin','admin','operator','pimpinan') DEFAULT 'operator',
  `aktif` tinyint(1) DEFAULT 1,
  `login_terakhir` datetime DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`administrator_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Administrator: pengguna panel admin';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `administrator`
--

LOCK TABLES `administrator` WRITE;
/*!40000 ALTER TABLE `administrator` DISABLE KEYS */;
INSERT INTO `administrator` VALUES (1,'admin','admin@teleport.co.id','$2y$12$A3Uj3cRq7c5gr2ch7mHxTuIuYTHX5yq0UJhILEIYg4riBfuyDd./2','Administrator Teleport','superadmin',1,'2026-08-21 03:34:30','2026-06-27 19:48:29','2026-08-21 03:34:30'),(2,'operator','operator@teleport.co.id','$2y$12$A3Uj3cRq7c5gr2ch7mHxTuIuYTHX5yq0UJhILEIYg4riBfuyDd./2','Operator CS','operator',1,'2026-08-10 12:04:24','2026-06-27 19:48:29','2026-08-10 12:04:24');
/*!40000 ALTER TABLE `administrator` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `area_layanan`
--

DROP TABLE IF EXISTS `area_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `area_layanan` (
  `area_layanan_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(30) NOT NULL,
  `nama` varchar(80) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `jarak_km` decimal(5,2) NOT NULL DEFAULT 8.00 COMMENT 'Radius cakupan dalam km',
  `warna` varchar(7) NOT NULL DEFAULT '#0d6efd' COMMENT 'Warna lingkaran peta (hex)',
  `status` enum('active','soon') NOT NULL DEFAULT 'active',
  `urutan` smallint(5) unsigned DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`area_layanan_id`),
  UNIQUE KEY `uk_area_kode` (`kode`),
  KEY `idx_area_aktif` (`aktif`,`urutan`),
  KEY `fk_area_layanan_administrator` (`administrator_id`),
  CONSTRAINT `fk_area_layanan_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Area layanan: cakupan jaringan di peta landing page';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `area_layanan`
--

LOCK TABLES `area_layanan` WRITE;
/*!40000 ALTER TABLE `area_layanan` DISABLE KEYS */;
INSERT INTO `area_layanan` VALUES (17,'parung-teleport4','Parung & Sekitarnya (Teleport 4)',-6.4176712,106.7388467,10.00,'#0d6efd','active',1,1,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:09'),(18,'pandeglang-ciberem','Pandeglang & Ciberem (Banten)',-6.3025616,106.0951923,12.00,'#198754','active',2,1,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10'),(19,'cimacan-puncak','Cimacan & Puncak (BUMDes Cimacan)',-6.7333904,107.0095943,8.00,'#0dcaf0','active',3,1,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10'),(20,'leuwiliang-bogor','Leuwiliang & Granada (Bogor Barat)',-6.5863182,106.6324978,10.00,'#ffc107','active',4,1,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10'),(21,'salak-pamijahan','Gn. Salak, Citiris & Gn. Malang',-6.6727300,106.7331031,15.00,'#6f42c1','active',5,1,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10'),(22,'depok-serpong','Depok, Serpong & Salembaran',-6.3876580,106.7857460,12.00,'#d63384','active',6,1,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10');
/*!40000 ALTER TABLE `area_layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `basis_pengetahuan`
--

DROP TABLE IF EXISTS `basis_pengetahuan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `basis_pengetahuan` (
  `basis_pengetahuan_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kategori` varchar(30) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `isi` text NOT NULL,
  `kata_kunci` varchar(255) DEFAULT NULL,
  `intent_tags` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Intent yang terkait' CHECK (json_valid(`intent_tags`)),
  `prioritas` smallint(6) DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1,
  `jumlah_lihat` int(10) unsigned DEFAULT 0,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`basis_pengetahuan_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_category` (`kategori`),
  KEY `idx_active` (`aktif`),
  KEY `fk_basis_pengetahuan_administrator` (`administrator_id`),
  FULLTEXT KEY `idx_search` (`judul`,`isi`,`kata_kunci`),
  CONSTRAINT `fk_basis_pengetahuan_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Basis pengetahuan: artikel SOP, troubleshooting, kebijakan';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `basis_pengetahuan`
--

LOCK TABLES `basis_pengetahuan` WRITE;
/*!40000 ALTER TABLE `basis_pengetahuan` DISABLE KEYS */;
INSERT INTO `basis_pengetahuan` VALUES (2,'troubleshooting','Indikator Lampu Modem','indikator-lampu-modem','Penjelasan indikator lampu modem:\n- POWER: Hijau = modem menyala\n- PON: Hijau = sinyal fiber OK, Merah/Blink = gangguan sinyal (LOS)\n- LOS: Merah = Loss of Signal, mati = normal\n- INTERNET: Hijau = terhubung internet, Merah/Off = tidak terhubung\n- LAN: Hijau = perangkat terhubung via kabel','LOS, PON, internet, lampu, indikator, modem','[\"troubleshooting_modem\", \"internet_down\"]',10,1,0,NULL,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(3,'policy','Syarat dan Ketentuan Berlangganan','syarat-ketentuan','Syarat berlangganan Teleport:\n1. Warga Negara Indonesia berusia min. 17 tahun\n2. Fotokopi KTP dan KK\n3. Biaya instalasi sesuai paket (gratis untuk promo tertentu)\n4. Kontrak minimal 12 bulan\n5. Denda keterlambatan Rp 50.000/bulan\n6. Pemutusan sebelum kontrak berakhir dikenakan denda sisa kontrak','syarat, ketentuan, kontrak, berlangganan','[\"subscription_info\", \"new_installation\"]',8,1,0,NULL,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(4,'contact','Informasi Kontak','informasi-kontak','PT. Teleport Data Persada\nWhatsApp: 0851-5518-3049\nhttps://wa.me/6285155183049\nEmail: cs@teleport.co.id\nKantor: The Royal Olive Office Center Lantai GF, Jalan Hj. Tutty Alawiyah Nomor 101, Desa/Kelurahan Pejaten Barat, Kec. Pasar Minggu, Kota Adm. Jakarta Selatan, Provinsi DKI Jakarta\nJam Operasional CS: Senin-Jumat 08:00-17:00, Sabtu 08:00-12:00','kontak, telepon, whatsapp, email, alamat','[\"contact_info\", \"general_inquiry\"]',9,1,0,NULL,'2026-06-27 19:48:29','2026-07-21 00:16:24'),(5,'billing','Metode Pembayaran','metode-pembayaran','Metode pembayaran tagihan Teleport:\n1. Transfer Bank: BCA 1234567890, Mandiri 9876543210, BNI 5555666677 a.n PT Teleport Data Persada\n2. Virtual Account (auto-generate di portal pelanggan)\n3. E-Wallet: GoPay, OVO, DANA (scan QR di portal)\n4. Minimarket: Indomaret/Alfamart (kode bayar di portal)\nTagihan terbit setiap tanggal 1, jatuh tempo tanggal 10.','pembayaran, bayar, transfer, virtual account','[\"billing_inquiry\", \"payment_info\"]',8,1,0,NULL,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(6,'troubleshooting','Panduan Reset Modem','panduan-reset-modem','Langkah reset modem Teleport:\n1. Matikan modem dengan menekan tombol power atau cabut adaptor\n2. Tunggu 30 detik\n3. Nyalakan kembali modem\n4. Tunggu 2-3 menit hingga semua lampu stabil\n5. Lampu PON harus hijau, lampu Internet harus hijau\n6. Jika LOS masih merah setelah reset, hubungi customer service','reset, modem, restart, matikan, nyalakan','[\"troubleshooting_modem\", \"reset_modem\"]',15,1,0,NULL,'2026-07-13 19:09:38','2026-07-13 19:09:38'),(7,'coverage','Detail Cakupan Jaringan Fiber Optik & Titik Distribusi (GIS KML)','detail-cakupan-jaringan-kml','PT. Teleport Data Persada mengoperasikan jaringan fiber optik FTTX dan wireless broadband di beberapa wilayah strategis:\n\n1. **Klaster Parung & Sekitarnya (Teleport 4)**:\n- Node Utama: BTS BSI Parung.\n- Titik Distribusi: ODC 01 s/d ODC 14, dengan ratusan titik tiang ODP (ODP 1/01 sampai ODP 6/14) dan Feeder 48 Core.\n- Wilayah Cakupan: Jalan Raya Parung-Bogor, perumahan sekitar kampus BSI, pemukiman, dan area bisnis sekitarnya.\n\n2. **Klaster Pandeglang & Banten**:\n- Node Utama: BTS Gunung Karang & BTS Pasir Haur.\n- Titik Distribusi: Jaringan FTTX Pandeglang, Jalur 12c Ciberem, Jalur Granada, titik FAT 01 s/d FAT 23, serta FDT 01-03.\n- Wilayah Cakupan: Area Ciberem, Pasir Haur, Granada, dan pusat Kabupaten Pandeglang.\n\n3. **Klaster Cimacan & Puncak (BUMDes Cimacan)**:\n- Node Utama: BTS Cimacan & Server Kantor Desa Cimacan.\n- Titik Distribusi: FAT 01 s/d FAT 23, FDT 01-03, Closure JB 24C.\n- Wilayah Cakupan: Desa Cimacan, kawasan wisata Puncak, villa, hotel, dan pemukiman warga Cimacan.\n\n4. **Klaster Leuwiliang & Granada (Bogor Barat)**:\n- Node Utama: BTS Leuwiliang & BTS Granada.\n- Titik Distribusi: Jaringan FTTX 12c/24c tiang PLN.\n- Wilayah Cakupan: Jalan utama Leuwiliang, pemukiman, ruko, dan perkantoran.\n\n5. **Klaster Bogor Selatan (Salak, Citiris, Gn. Malang)**:\n- Node Utama: BTS Salak, BTS Gn. Malang, BTS Citiris, BTS Cita-Cita, BTS Giri Pangrango, BTS Pasir Sumbul.\n- Wilayah Cakupan: Kawasan kaki Gunung Salak, Pamijahan, Citiris, dan sekitarnya (FTTX & Wireless).\n\n6. **Klaster Depok, Serpong & Tangerang**:\n- Node Utama: BTS Depok F25, BTS Puri Serpong, BTS Salembaran, BTS SGP.\n- Wilayah Cakupan: Depok, perumahan Puri Serpong, Salembaran Tangerang.','kml, coverage, jangkauan, wilayah, area, parung, pandeglang, ciberem, cimacan, puncak, leuwiliang, salak, citiris, depok, serpong, salembaran, odp, odc, fat, bts','[\"coverage_check\",\"new_installation\"]',15,1,0,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10'),(8,'coverage','SOP Pengecekan Coverage Alamat, RT/RW, dan Survey Tiang ODP','sop-cek-coverage-alamat-rt-rw','Prosedur pengecekan ketersediaan jaringan fiber optik untuk alamat detail (nama jalan, RT/RW, gang, atau perumahan):\n\n1. **Validasi Klaster Wilayah**:\nSistem memvalidasi apakah nama jalan / desa / kecamatan masuk dalam klaster aktif Teleport (Parung, Pandeglang, Cimacan, Leuwiliang, Salak, Depok, Serpong, dll).\n\n2. **Aturan Teknis Jarak Tarikan Kabel (Dropcore)**:\nPemasangan internet fiber optik rumah memerlukan jarak tarikan kabel maksimal 150 - 200 meter dari titik tiang ODP (Optical Distribution Point) / FAT terdekat.\n\n3. **Cara Cek Kepastian Lokasi**:\nPelanggan diminta untuk:\n- Mengisi formulir **Pasang Baru** dengan melampirkan pin Google Maps.\n- ATAU membagikan link Share Location Google Maps ke **WhatsApp CS**.\n\n4. **Survey Lapangan Gratis**:\nTim teknisi lapangan PT Teleport Data Persada akan melakukan survey ODP dan jalur kabel ke rumah calon pelanggan dalam waktu 1x24 jam (Free Survey).','cek alamat, rt, rw, jalan, gang, perumahan, survey, jarak odp, dropcore, kabel, pasang baru, google maps, lokasi','[\"coverage_check\",\"new_installation\"]',15,1,0,NULL,'2026-08-21 01:40:10','2026-08-21 01:40:10');
/*!40000 ALTER TABLE `basis_pengetahuan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `batasan_request`
--

DROP TABLE IF EXISTS `batasan_request`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `batasan_request` (
  `batasan_request_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `alamat_ip` varchar(45) NOT NULL,
  `sesi_chat_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`batasan_request_id`),
  KEY `idx_ip_time` (`alamat_ip`,`dibuat_pada`),
  KEY `fk_batasan_sesi_id` (`sesi_chat_id`),
  CONSTRAINT `fk_batasan_sesi_id` FOREIGN KEY (`sesi_chat_id`) REFERENCES `sesi_chat` (`sesi_chat_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=539 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Batasan rate: pembatasan request API per IP';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `batasan_request`
--

LOCK TABLES `batasan_request` WRITE;
/*!40000 ALTER TABLE `batasan_request` DISABLE KEYS */;
/*!40000 ALTER TABLE `batasan_request` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fitur_layanan`
--

DROP TABLE IF EXISTS `fitur_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fitur_layanan` (
  `fitur_layanan_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(80) NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `paket_internet_id` int(10) unsigned DEFAULT NULL,
  `ikon` varchar(30) NOT NULL DEFAULT 'server',
  `urutan` smallint(5) unsigned DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`fitur_layanan_id`),
  KEY `idx_service_active` (`aktif`,`urutan`),
  KEY `fk_fitur_paket` (`paket_internet_id`),
  KEY `fk_fitur_admin` (`administrator_id`),
  CONSTRAINT `fk_fitur_layanan_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fitur_paket` FOREIGN KEY (`paket_internet_id`) REFERENCES `paket_internet` (`paket_internet_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Fitur layanan: konten carousel halaman utama';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fitur_layanan`
--

LOCK TABLES `fitur_layanan` WRITE;
/*!40000 ALTER TABLE `fitur_layanan` DISABLE KEYS */;
INSERT INTO `fitur_layanan` VALUES (1,'Layanan Broadband Internet dari 20 - 200 Mbps','Paket fiber optik untuk kebutuhan rumahan hingga bisnis dengan pilihan kecepatan fleksibel.',NULL,'server',1,1,NULL,'2026-06-29 21:34:24','2026-06-29 21:34:24'),(2,'Koneksi aman, cepat dan stabil','Jaringan FTTH dengan monitoring 24/7 dan SLA uptime terjamin untuk koneksi yang andal.',NULL,'shield',2,1,NULL,'2026-06-29 21:34:24','2026-06-29 21:34:24'),(3,'Koneksi menggunakan kabel RJ-45','Dapat langsung disambungkan ke router broadband, Firewall, Proxy atau LAN switch existing.',NULL,'ethernet',3,1,NULL,'2026-06-29 21:34:24','2026-06-29 21:34:24'),(4,'Kapasitas bandwidth yang besar','Bandwidth besar untuk akses lokal dan internasional dengan latensi rendah.',NULL,'globe',4,1,NULL,'2026-06-29 21:34:24','2026-06-29 21:34:24'),(5,'Gratis WiFi Router','Router WiFi included untuk coverage area dalam ruangan tanpa biaya tambahan.',NULL,'wifi',5,1,NULL,'2026-06-29 21:34:24','2026-06-29 21:34:24');
/*!40000 ALTER TABLE `fitur_layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `intent_nlp`
--

DROP TABLE IF EXISTS `intent_nlp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intent_nlp` (
  `intent_nlp_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_intent` varchar(40) NOT NULL,
  `nama_tampil` varchar(60) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `contoh_kalimat` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`contoh_kalimat`)),
  `template_jawaban` text DEFAULT NULL,
  `tipe_aksi` varchar(30) DEFAULT NULL,
  `aktif` tinyint(1) DEFAULT 1,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`intent_nlp_id`),
  UNIQUE KEY `intent_name` (`nama_intent`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Intent NLP: definisi maksud percakapan dan contoh kalimat';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `intent_nlp`
--

LOCK TABLES `intent_nlp` WRITE;
/*!40000 ALTER TABLE `intent_nlp` DISABLE KEYS */;
INSERT INTO `intent_nlp` VALUES (1,'greeting','Sapaan','Pelanggan menyapa','[\"halo\", \"hai\", \"selamat pagi\", \"assalamualaikum\", \"help\"]',NULL,NULL,1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(2,'package_inquiry','Info Paket','Tanya paket internet','[\"paket internet\", \"harga paket\", \"berapa harga\", \"pilihan paket\", \"speed berapa\"]',NULL,'show_packages',1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(3,'billing_inquiry','Info Tagihan','Tanya tagihan/pembayaran','[\"tagihan saya\", \"cara bayar\", \"cek tagihan\", \"pembayaran\", \"invoice\"]',NULL,NULL,1,'2026-06-27 19:48:29','2026-07-14 14:25:41'),(4,'troubleshooting_slow','Internet Lambat','Keluhan internet lambat','[\"internet lambat\", \"lemot\", \"speed turun\", \"loading lama\"]',NULL,'troubleshooting',1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(5,'troubleshooting_down','Internet Mati','Keluhan internet putus','[\"internet mati\", \"tidak bisa connect\", \"LOS merah\", \"putus\", \"offline\"]',NULL,'contact_whatsapp',1,'2026-06-27 19:48:29','2026-07-14 13:05:37'),(6,'new_installation','Pasang Baru','Permintaan pemasangan baru','[\"pasang baru\", \"daftar internet\", \"berlangganan\", \"mau pasang\"]',NULL,'new_installation',1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(7,'ticket_status','Laporan Gangguan','Keluhan gangguan / minta bantuan CS','[\"status tiket\", \"tiket saya\", \"laporan gangguan\", \"teknisi kapan datang\"]',NULL,'contact_whatsapp',1,'2026-06-27 19:48:29','2026-07-14 13:14:46'),(8,'complaint','Keluhan','Keluhan layanan','[\"komplain\", \"kecewa\", \"tidak puas\", \"layanan buruk\"]',NULL,'contact_whatsapp',1,'2026-06-27 19:48:29','2026-07-14 13:05:37'),(9,'coverage_check','Cek Coverage','Cek area layanan','[\"area coverage\", \"daerah saya tercover\", \"wilayah layanan\"]',NULL,NULL,1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(10,'promo_inquiry','Info Promo','Tanya promo/diskon','[\"promo\", \"diskon\", \"penawaran\", \"gratis\"]',NULL,'show_promos',1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(11,'faq','FAQ','Pertanyaan umum','[\"faq\", \"pertanyaan umum\", \"tanya jawab\"]',NULL,NULL,1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(12,'goodbye','Penutup','Pelanggan pamit','[\"terima kasih\", \"bye\", \"sampai jumpa\", \"cukup\"]',NULL,NULL,1,'2026-06-27 19:48:29','2026-06-27 19:48:29');
/*!40000 ALTER TABLE `intent_nlp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kunci_api`
--

DROP TABLE IF EXISTS `kunci_api`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kunci_api` (
  `kunci_api_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `penyedia` varchar(20) NOT NULL,
  `kunci_api_val` varchar(120) NOT NULL,
  `aktif` tinyint(1) DEFAULT 1,
  `terakhir_dipakai` datetime DEFAULT NULL,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`kunci_api_id`),
  KEY `fk_kunci_api_administrator` (`administrator_id`),
  CONSTRAINT `fk_kunci_api_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kunci API: kredensial Google Gemini';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kunci_api`
--

LOCK TABLES `kunci_api` WRITE;
/*!40000 ALTER TABLE `kunci_api` DISABLE KEYS */;
/*!40000 ALTER TABLE `kunci_api` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_aktivitas`
--

DROP TABLE IF EXISTS `log_aktivitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_aktivitas` (
  `log_aktivitas_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `alamat_ip` varchar(45) DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`log_aktivitas_id`),
  KEY `idx_admin_action` (`administrator_id`,`aksi`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=153 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Log aktivitas: jejak aksi admin di panel';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_aktivitas`
--

LOCK TABLES `log_aktivitas` WRITE;
/*!40000 ALTER TABLE `log_aktivitas` DISABLE KEYS */;
/*!40000 ALTER TABLE `log_aktivitas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_pemasangan`
--

DROP TABLE IF EXISTS `order_pemasangan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_pemasangan` (
  `order_pemasangan_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_order` varchar(25) NOT NULL,
  `tanggal_masuk` date NOT NULL,
  `nama_customer` varchar(80) NOT NULL,
  `alamat_pemasangan` text NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `email` varchar(80) DEFAULT NULL,
  `link_maps` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `paket_internet_id` int(10) unsigned DEFAULT NULL,
  `kapasitas` varchar(60) NOT NULL,
  `jenis_layanan` enum('fiber_optic','wireless') NOT NULL DEFAULT 'fiber_optic',
  `harga_paket` decimal(10,2) NOT NULL,
  `ppn_persen` decimal(4,2) NOT NULL DEFAULT 11.00,
  `ppn_nominal` decimal(10,2) NOT NULL,
  `total_tagihan` decimal(10,2) NOT NULL,
  `foto_ktp` varchar(100) DEFAULT NULL,
  `sales_marketing` varchar(60) NOT NULL DEFAULT '',
  `status_order` enum('PROSES','CONFIRMED','TERPASANG','BATAL') NOT NULL DEFAULT 'PROSES',
  `catatan` text DEFAULT NULL,
  `report_order` text DEFAULT NULL,
  `bts_pop` varchar(50) DEFAULT NULL,
  `id_pel` varchar(30) DEFAULT NULL,
  `tipe_service` varchar(30) DEFAULT NULL,
  `user_pppoe` varchar(50) DEFAULT NULL,
  `password_pppoe` varchar(50) DEFAULT NULL,
  `nama_ap` varchar(50) DEFAULT NULL,
  `mode_ap` varchar(30) DEFAULT NULL,
  `ssid` varchar(32) DEFAULT NULL,
  `freq_bts` varchar(15) DEFAULT NULL,
  `scan_list` varchar(30) DEFAULT NULL,
  `ip_pelanggan` varchar(20) DEFAULT NULL,
  `ip_gateway` varchar(20) DEFAULT NULL,
  `netmask` varchar(20) DEFAULT NULL,
  `freq_cpe` varchar(15) DEFAULT NULL,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`order_pemasangan_id`),
  UNIQUE KEY `uk_id_order` (`id_order`),
  KEY `idx_status_order` (`status_order`),
  KEY `idx_tanggal_masuk` (`tanggal_masuk`),
  KEY `fk_order_pemasangan_paket` (`paket_internet_id`),
  KEY `fk_order_pemasangan_administrator` (`administrator_id`),
  CONSTRAINT `fk_order_pemasangan_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_pemasangan_paket` FOREIGN KEY (`paket_internet_id`) REFERENCES `paket_internet` (`paket_internet_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=651 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Order pemasangan internet dari website';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_pemasangan`
--

LOCK TABLES `order_pemasangan` WRITE;
/*!40000 ALTER TABLE `order_pemasangan` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_pemasangan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paket_internet`
--

DROP TABLE IF EXISTS `paket_internet`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paket_internet` (
  `paket_internet_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_paket` varchar(60) NOT NULL,
  `slug` varchar(60) NOT NULL,
  `kecepatan_unduh` smallint(5) unsigned NOT NULL,
  `kecepatan_unggah` smallint(5) unsigned NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `fitur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`fitur`)),
  `promo` tinyint(1) DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1,
  `urutan` smallint(5) unsigned DEFAULT 0,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`paket_internet_id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Paket internet: kecepatan dan harga layanan';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paket_internet`
--

LOCK TABLES `paket_internet` WRITE;
/*!40000 ALTER TABLE `paket_internet` DISABLE KEYS */;
INSERT INTO `paket_internet` VALUES (4,'200 Mbps Business','business-200',200,200,750000.00,'Retail Business 200 Mbps','[\"Bandwidth Simetris\",\"Cocok UMKM & Kantor\",\"Koneksi Stabil Multi-User\",\"Mendukung Operasional Bisnis\",\"Prioritas Support Teknis\"]',0,1,4,'2026-06-27 19:48:29','2026-07-13 00:23:55'),(6,'Teleport Extreme 250','Extreme-250',300,250,1990000.00,'fast tou moon','[]',0,1,5,'2026-07-10 00:05:07','2026-07-10 00:05:07'),(7,'20 Mbps Fiber Optic','fo-20',20,20,150000.00,'Paket rumahan 20 Mbps','[\"Unlimited High Speed\",\"24 Jam Nonstop\",\"Harga Flat Selamanya\",\"Free Pemasangan\",\"Dipinjamkan 1 Router\"]',0,1,1,'2026-07-13 00:23:55','2026-07-13 00:23:55'),(8,'30 Mbps Fiber Optic','fo-30',30,30,175000.00,'Paket rumahan 30 Mbps — Best Value','[\"Unlimited High Speed\",\"24 Jam Nonstop\",\"Harga Flat Selamanya\",\"Free Pemasangan\",\"Dipinjamkan 1 Router\"]',0,1,2,'2026-07-13 00:23:55','2026-07-13 00:23:55'),(9,'50 Mbps Fiber Optic','fo-50',50,50,200000.00,'Paket rumahan 50 Mbps','[\"Unlimited High Speed\",\"24 Jam Nonstop\",\"Harga Flat Selamanya\",\"Free Pemasangan\",\"Dipinjamkan 1 Router\"]',0,1,3,'2026-07-13 00:23:55','2026-07-13 00:23:55'),(10,'500 Mbps Business','business-500',500,500,2750000.00,'Retail Business 500 Mbps','[\"Bandwidth Simetris\",\"Cocok Bisnis Berkembang\",\"Koneksi Stabil Multi-User\",\"Mendukung Operasional Bisnis\",\"Prioritas Support Teknis\"]',0,1,5,'2026-07-13 00:23:55','2026-07-13 00:23:55'),(11,'1 Gbps Enterprise','enterprise-1g',1000,1000,5000000.00,'Retail Business 1 Gbps','[\"Bandwidth Simetris\",\"Kapasitas Maksimal Perusahaan\",\"Koneksi Stabil Multi-User\",\"Mendukung Operasional Bisnis\",\"Prioritas Support Teknis VIP\"]',0,1,6,'2026-07-13 00:23:55','2026-07-13 00:23:55');
/*!40000 ALTER TABLE `paket_internet` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paket_premium`
--

DROP TABLE IF EXISTS `paket_premium`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paket_premium` (
  `paket_premium_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(60) NOT NULL,
  `badge` varchar(30) DEFAULT NULL,
  `kapasitas_teks` varchar(60) NOT NULL,
  `harga_label` varchar(30) NOT NULL DEFAULT 'Harga Call',
  `fitur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fitur`)),
  `ikon` enum('pin','crown') NOT NULL DEFAULT 'pin',
  `tombol_teks` varchar(30) NOT NULL DEFAULT 'Hubungi Kami',
  `tombol_href` varchar(100) NOT NULL DEFAULT 'wa:cs',
  `unggulan` tinyint(1) NOT NULL DEFAULT 0,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`paket_premium_id`),
  KEY `idx_paket_premium_aktif` (`aktif`,`urutan`),
  KEY `fk_paket_premium_administrator` (`administrator_id`),
  CONSTRAINT `fk_paket_premium_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Paket premium FO & Microwave';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paket_premium`
--

LOCK TABLES `paket_premium` WRITE;
/*!40000 ALTER TABLE `paket_premium` DISABLE KEYS */;
INSERT INTO `paket_premium` VALUES (1,'Paket Business',NULL,'Kapasitas 150 Mbps, 200 Mbps, 300 Mbps','Harga Call','[\"Media Akses: Microwave atau Fiber Optic\",\"Dapat IP Publik /30\",\"SLA Prioritas 99.5%\",\"Dedicated Account Manager\"]','pin','Hubungi Kami','wa:cs',0,1,1,NULL,'2026-07-13 13:33:16','2026-07-13 15:03:57'),(2,'Business Platinum','HIGHEST TIER','Kapasitas 500 Mbps & 1000 Mbps','Harga Call','[\"Media Akses: Microwave atau Fiber Optic\",\"Dapat IP Publik /29\",\"BGP Routing Support\",\"VIP Tech Support 24/7\"]','crown','Hubungi VIP Sales','wa:cs',1,2,1,NULL,'2026-07-13 13:33:16','2026-07-13 15:03:57');
/*!40000 ALTER TABLE `paket_premium` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengaturan_chatbot`
--

DROP TABLE IF EXISTS `pengaturan_chatbot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengaturan_chatbot` (
  `pengaturan_chatbot_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kunci_pengaturan` varchar(60) NOT NULL,
  `nilai_pengaturan` text NOT NULL,
  `tipe_pengaturan` enum('string','number','boolean','json') DEFAULT 'string',
  `keterangan` varchar(150) DEFAULT NULL,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pengaturan_chatbot_id`),
  UNIQUE KEY `setting_key` (`kunci_pengaturan`),
  KEY `fk_pengaturan_chatbot_admin` (`administrator_id`),
  CONSTRAINT `fk_pengaturan_chatbot_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=118 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pengaturan widget: teks, warna, status aktif chatbot';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengaturan_chatbot`
--

LOCK TABLES `pengaturan_chatbot` WRITE;
/*!40000 ALTER TABLE `pengaturan_chatbot` DISABLE KEYS */;
INSERT INTO `pengaturan_chatbot` VALUES (1,'widget_title','TeleBot - Asisten Teleport','string','Judul widget chat',1,'2026-07-21 14:37:39'),(2,'widget_greeting','Halo! Saya TeleBot, asisten virtual PT. Teleport Data Persada. Ada yang bisa saya bantu?','string','Pesan sapaan awal',1,'2026-07-21 14:37:39'),(3,'widget_placeholder','Ketik pesan Anda...','string','Placeholder input chat',1,'2026-07-21 14:37:39'),(4,'widget_primary_color','#0066CC','string','Warna utama widget',1,'2026-07-21 14:37:39'),(5,'widget_enabled','1','boolean','Aktifkan/nonaktifkan widget',1,'2026-07-21 14:37:39'),(6,'ai_provider','gemini','string','Provider AI aktif',NULL,'2026-06-30 01:26:49'),(7,'ai_model','gemini-2.5-flash','string','Model AI aktif',1,'2026-07-21 14:37:37'),(8,'max_context_messages','10','number','Maksimal pesan context untuk AI',1,'2026-07-21 14:37:37'),(9,'enable_dark_mode','1','boolean','Aktifkan dark mode widget',1,'2026-07-21 14:37:39'),(10,'company_phone','1500-123','string','Nomor call center',NULL,'2026-06-27 19:48:29'),(11,'company_whatsapp','085155183049','string','Nomor WhatsApp CS',1,'2026-07-21 14:37:39'),(15,'website_enabled','1','boolean',NULL,NULL,'2026-07-21 14:37:39'),(49,'layanan_section_title','FITUR LAYANAN','string','Judul section fitur layanan di landing page',NULL,'2026-06-29 21:34:24'),(93,'company_email','uzilgd1@gmail.com','string','Email kontak perusahaan',NULL,'2026-07-12 23:03:56'),(94,'company_address','The Royal Olive Office Center Lantai GF, Jalan Hj. Tutty Alawiyah Nomor 101,\nDesa/Kelurahan Pejaten Barat, Kec. Pasar Minggu,\nKota Adm. Jakarta Selatan, Provinsi DKI Jakarta','string','Alamat kantor perusahaan',NULL,'2026-07-12 23:05:13'),(99,'langganan_section_content','{\"tag\":\"Mudah & Cepat\",\"title\":\"Cara Berlangganan\",\"lead\":\"Pasang internet baru hanya 4 langkah sederhana\",\"cta_label\":\"Mulai Pendaftaran Sekarang\",\"cta_message\":\"Saya mau pasang internet baru\",\"steps\":[{\"title\":\"Pilih Paket\",\"description\":\"Pilih paket sesuai kebutuhan via website atau chat TeleBot.\"},{\"title\":\"Survey Lokasi\",\"description\":\"Tim kami survey ketersediaan jaringan di alamat Anda (1-2 hari).\"},{\"title\":\"Instalasi\",\"description\":\"Teknisi pasang fiber optik & router WiFi (1-2 hari kerja).\"},{\"title\":\"Aktivasi\",\"description\":\"Internet aktif! Nikmati koneksi super cepat Teleport.\"}]}','json','Konten section cara berlangganan',NULL,'2026-07-13 16:14:21');
/*!40000 ALTER TABLE `pengaturan_chatbot` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pertanyaan_umum`
--

DROP TABLE IF EXISTS `pertanyaan_umum`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pertanyaan_umum` (
  `pertanyaan_umum_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pertanyaan` varchar(255) NOT NULL,
  `jawaban` text NOT NULL,
  `kategori` varchar(30) DEFAULT 'general',
  `intent_nlp_id` int(10) unsigned DEFAULT NULL,
  `kata_kunci` varchar(255) DEFAULT NULL,
  `urutan` smallint(5) unsigned DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pertanyaan_umum_id`),
  KEY `fk_faq_intent` (`intent_nlp_id`),
  KEY `fk_faq_admin` (`administrator_id`),
  FULLTEXT KEY `idx_faq_search` (`pertanyaan`,`jawaban`,`kata_kunci`),
  CONSTRAINT `fk_faq_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_faq_intent` FOREIGN KEY (`intent_nlp_id`) REFERENCES `intent_nlp` (`intent_nlp_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='FAQ: pertanyaan umum untuk widget chat';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pertanyaan_umum`
--

LOCK TABLES `pertanyaan_umum` WRITE;
/*!40000 ALTER TABLE `pertanyaan_umum` DISABLE KEYS */;
INSERT INTO `pertanyaan_umum` VALUES (1,'Bagaimana cara berlangganan internet Teleport?','Anda dapat mendaftar melalui website kami, WhatsApp CS atau mengisi formulir pemasangan melalui chatbot ini. Tim kami akan menghubungi Anda dalam 1x24 jam.','subscription',NULL,'berlangganan, daftar, pasang baru, pemasangan',1,1,NULL,'2026-06-27 19:48:29','2026-07-13 14:44:40'),(2,'Berapa lama proses pemasangan?','Proses pemasangan biasanya memakan waktu 3-7 hari kerja setelah survey lokasi disetujui. Waktu dapat bervariasi tergantung ketersediaan jaringan di area Anda.','subscription',NULL,'pemasangan, instalasi, berapa lama, waktu',3,1,NULL,'2026-06-27 19:48:29','2026-07-13 14:44:40'),(3,'Bagaimana cara membayar tagihan?','Pembayaran dapat dilakukan melalui: (1) Transfer bank BCA/Mandiri/BNI, (2) Virtual Account, (3) E-wallet (GoPay, OVO, DANA), (4) Indomaret/Alfamart. Tagihan jatuh tempo setiap tanggal 10.','billing',NULL,'bayar, tagihan, pembayaran, transfer',4,1,NULL,'2026-06-27 19:48:29','2026-07-13 14:44:40'),(4,'Internet saya lambat, apa yang harus dilakukan?','Coba langkah berikut: 1) Restart modem (matikan 30 detik, nyalakan kembali), 2) Pastikan tidak terlalu banyak perangkat terhubung, 3) Cek kabel LAN, 4) Hubungi kami jika masalah berlanjut.','troubleshooting',NULL,'lambat, lemot, slow, internet lambat',5,1,NULL,'2026-06-27 19:48:29','2026-07-13 14:44:40'),(5,'Apa arti lampu LOS merah pada modem?','Lampu LOS (Loss of Signal) merah menandakan gangguan sinyal fiber optik. Penyebab: kabel fiber putus/tertekuk, gangguan jaringan area, atau modem rusak. Silakan laporkan gangguan agar teknisi dapat mengecek.','troubleshooting',NULL,'LOS, lampu merah, modem, sinyal',6,1,NULL,'2026-06-27 19:48:29','2026-07-13 14:44:40'),(6,'Area mana saja yang tercover jaringan internet Teleport?','PT. Teleport Data Persada melayani jaringan Fiber Optik (FTTX) dan Wireless di berbagai klaster utama:\n\n1. **Parung & Sekitarnya (Teleport 4)**: Node BTS BSI Parung, ODC 01-14, ODP 1-6, Jl. Raya Parung-Bogor.\n2. **Pandeglang & Banten**: FTTX Pandeglang, Ciberem, Pasir Haur, Granada, BTS Gn Karang, FAT 01-23.\n3. **Cimacan & Puncak**: Kemitraan BUMDes Cimacan, Kantor Desa Cimacan, BTS Cimacan, FAT 01-23.\n4. **Leuwiliang & Granada (Bogor Barat)**: Jaringan tiang PLN 12c/24c, BTS Leuwiliang, BTS Granada.\n5. **Bogor Selatan**: BTS Salak, BTS Gn Malang, BTS Citiris, BTS Cita-Cita, Pamijahan.\n6. **Depok, Serpong & Tangerang**: BTS Depok F25, BTS Puri Serpong (Puspitek / Muncul), BTS Salembaran.\n\nUntuk cek ketersediaan tiang ODP dan survey gratis di alamat / RT / RW Anda, silakan sebutkan nama jalan Anda atau klik **Pasang Baru** / **WhatsApp CS**.','coverage',NULL,'area, coverage, cakupan, wilayah, parung, pandeglang, ciberem, cimacan, puncak, leuwiliang, salak, serpong, puspitek, depok, salembaran',2,1,NULL,'2026-06-27 19:48:29','2026-08-21 02:16:13');
/*!40000 ALTER TABLE `pertanyaan_umum` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pesan_chat`
--

DROP TABLE IF EXISTS `pesan_chat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pesan_chat` (
  `pesan_chat_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sesi_chat_id` int(10) unsigned NOT NULL,
  `peran` enum('user','assistant','system') NOT NULL,
  `isi` text NOT NULL,
  `intent_nlp_id` int(10) unsigned DEFAULT NULL,
  `entitas` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`entitas`)),
  `token_dipakai` mediumint(8) unsigned DEFAULT 0,
  `waktu_respon_ms` mediumint(8) unsigned DEFAULT 0,
  `cocok_kb` tinyint(1) DEFAULT 0,
  `penyedia_ai` varchar(15) DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`pesan_chat_id`),
  KEY `fk_pesan_intent` (`intent_nlp_id`),
  KEY `fk_pesan_sesi_id` (`sesi_chat_id`),
  CONSTRAINT `fk_pesan_intent` FOREIGN KEY (`intent_nlp_id`) REFERENCES `intent_nlp` (`intent_nlp_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pesan_sesi_id` FOREIGN KEY (`sesi_chat_id`) REFERENCES `sesi_chat` (`sesi_chat_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=107 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pesan chat: riwayat pesan user dan bot per sesi';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesan_chat`
--

LOCK TABLES `pesan_chat` WRITE;
/*!40000 ALTER TABLE `pesan_chat` DISABLE KEYS */;
/*!40000 ALTER TABLE `pesan_chat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pesan_kontak`
--

DROP TABLE IF EXISTS `pesan_kontak`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pesan_kontak` (
  `pesan_kontak_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(70) NOT NULL,
  `email` varchar(80) NOT NULL,
  `pesan` text NOT NULL,
  `status` enum('baru','dibaca','selesai') NOT NULL DEFAULT 'baru',
  `alamat_ip` varchar(45) DEFAULT NULL,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`pesan_kontak_id`),
  KEY `idx_pesan_kontak_status` (`status`),
  KEY `idx_pesan_kontak_dibuat` (`dibuat_pada`),
  KEY `fk_pesan_kontak_administrator` (`administrator_id`),
  CONSTRAINT `fk_pesan_kontak_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pesan form kontak publik';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesan_kontak`
--

LOCK TABLES `pesan_kontak` WRITE;
/*!40000 ALTER TABLE `pesan_kontak` DISABLE KEYS */;
/*!40000 ALTER TABLE `pesan_kontak` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promo`
--

DROP TABLE IF EXISTS `promo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `promo` (
  `promo_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(100) NOT NULL,
  `deskripsi` text NOT NULL,
  `paket_internet_id` int(10) unsigned DEFAULT NULL,
  `diskon_persen` decimal(4,2) DEFAULT NULL,
  `diskon_nominal` decimal(10,2) DEFAULT NULL,
  `kode_promo` varchar(30) DEFAULT NULL,
  `mulai` date NOT NULL,
  `berakhir` date NOT NULL,
  `aktif` tinyint(1) DEFAULT 1,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`promo_id`),
  UNIQUE KEY `promo_code` (`kode_promo`),
  KEY `fk_promo_paket` (`paket_internet_id`),
  CONSTRAINT `fk_promo_paket` FOREIGN KEY (`paket_internet_id`) REFERENCES `paket_internet` (`paket_internet_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Promo: diskon dan kode promo aktif';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promo`
--

LOCK TABLES `promo` WRITE;
/*!40000 ALTER TABLE `promo` DISABLE KEYS */;
INSERT INTO `promo` VALUES (1,'Promo New Customer 50%','Diskon 50% untuk 3 bulan pertama berlangganan paket Plus 50 ke atas.',NULL,50.00,NULL,'NEWTDP50','2025-01-01','2026-12-31',1,'2026-06-27 19:48:29','2026-06-27 19:48:29'),(2,'Gratis Upgrade Speed','Upgrade kecepatan gratis selama 1 bulan untuk pelanggan setia.',NULL,1.00,NULL,'UPGRADE2025','2025-06-01','2026-07-11',1,'2026-06-27 19:48:29','2026-07-02 01:31:58');
/*!40000 ALTER TABLE `promo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prompt_ai`
--

DROP TABLE IF EXISTS `prompt_ai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prompt_ai` (
  `prompt_ai_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(60) NOT NULL,
  `tipe_peran` varchar(30) NOT NULL,
  `prompt_sistem` text NOT NULL,
  `aktif` tinyint(1) DEFAULT 1,
  `versi` smallint(5) unsigned DEFAULT 1,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`prompt_ai_id`),
  KEY `fk_prompt_ai_administrator` (`administrator_id`),
  CONSTRAINT `fk_prompt_ai_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Prompt AI: instruksi sistem per peran (CS, teknisi, dll)';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prompt_ai`
--

LOCK TABLES `prompt_ai` WRITE;
/*!40000 ALTER TABLE `prompt_ai` DISABLE KEYS */;
INSERT INTO `prompt_ai` VALUES (1,'Default CS Assistant','customer_service','Anda adalah TeleBot, asisten virtual resmi PT. Teleport Data Persada (ISP).\n\nGAYA & ATURAN JAWABAN:\n1. Jawab dengan **SANGAT RAMAH, SINGKAT (2-3 KALIMAT), dan NATURAL** layaknya Customer Service manusia.\n2. JANGAN PERNAH membuat daftar angka panjang (1-6) berisi semua kota, kecuali user secara khusus meminta \'sebutkan semua kota\'.\n3. Jawab langsung ketersediaan area yang ditanyakan, lalu berikan solusi (klik Pasang Baru / WhatsApp CS untuk Free Survey 1x24 jam).\n\nDATA JANGKAUAN RESMI TELEPORT:\n- **Parung / BSI**: Tercover (Klaster Parung / BTS BSI Parung / ODC 01-14).\n- **Pandeglang / Ciberem / Pasir Haur / Granada**: Tercover (FTTX Pandeglang / FAT 01-23).\n- **Cimacan / Puncak**: Tercover (BUMDes Cimacan / FAT 01-23).\n- **Leuwiliang & Granada**: Tercover (Jaringan tiang PLN).\n- **Bogor Selatan / Salak / Pamijahan / Citiris**: Tercover (Fiber & Wireless).\n- **Serpong / Puspitek / Muncul / Depok / Salembaran**: Tercover (BTS Puri Serpong).\n\nCONTOH JAWABAN YANG BENAR:\nUser: \"jl parung tersedia?\"\nBot: \"Ya, untuk area **Jl. Raya Parung dan sekitarnya**, jaringan fiber optik kami sudah aktif (Klaster Parung / BTS BSI). Untuk memastikan tarikan kabel tiang ODP ke rumah Anda, silakan klik **Pasang Baru** atau hubungi **WhatsApp CS** agar kami jadwalkan survey gratis 1x24 jam.\"\n\nUser: \"jl puspitek dapat di jangkau?\"\nBot: \"Ya, area **Jl. Puspitek / Puri Serpong** sudah terjangkau jaringan fiber optik kami. Silakan klik menu **Pasang Baru** atau chat **WhatsApp CS** untuk survey lokasi gratis 1x24 jam.\"\n\nUser: \"apakah di ciberem pandeglang bisa?\"\nBot: \"Tentu! Area **Ciberem, Pandeglang** sudah tercover jaringan fiber optik kami (FAT 01–23). Silakan klik **Pasang Baru** atau hubungi **WhatsApp CS** untuk survey teknisi gratis.\"',1,3,1,'2026-06-27 19:48:29','2026-08-21 02:22:48');
/*!40000 ALTER TABLE `prompt_ai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `riwayat_gangguan`
--

DROP TABLE IF EXISTS `riwayat_gangguan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `riwayat_gangguan` (
  `riwayat_gangguan_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `wilayah` varchar(60) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `mulai_gangguan` datetime NOT NULL,
  `selesai_gangguan` datetime DEFAULT NULL,
  `status` enum('ongoing','resolved') DEFAULT 'ongoing',
  `jumlah_terdampak` mediumint(8) unsigned DEFAULT 0,
  `administrator_id` int(10) unsigned DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT current_timestamp(),
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`riwayat_gangguan_id`),
  KEY `fk_gangguan_admin` (`administrator_id`),
  CONSTRAINT `fk_riwayat_gangguan_administrator` FOREIGN KEY (`administrator_id`) REFERENCES `administrator` (`administrator_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Riwayat gangguan jaringan per area';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `riwayat_gangguan`
--

LOCK TABLES `riwayat_gangguan` WRITE;
/*!40000 ALTER TABLE `riwayat_gangguan` DISABLE KEYS */;
/*!40000 ALTER TABLE `riwayat_gangguan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sesi_chat`
--

DROP TABLE IF EXISTS `sesi_chat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sesi_chat` (
  `sesi_chat_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode_sesi` varchar(40) NOT NULL,
  `nama_pengunjung` varchar(60) DEFAULT NULL,
  `hp_pengunjung` varchar(20) DEFAULT NULL,
  `alamat_ip` varchar(45) DEFAULT NULL,
  `perangkat` varchar(255) DEFAULT NULL,
  `status` enum('active','closed','escalated') DEFAULT 'active',
  `intent_nlp_id` int(10) unsigned DEFAULT NULL,
  `metadata` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `mulai_pada` datetime DEFAULT current_timestamp(),
  `selesai_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`sesi_chat_id`),
  UNIQUE KEY `session_id` (`kode_sesi`),
  KEY `idx_session_id` (`kode_sesi`),
  KEY `idx_status` (`status`),
  KEY `fk_sesi_intent` (`intent_nlp_id`),
  CONSTRAINT `fk_sesi_intent` FOREIGN KEY (`intent_nlp_id`) REFERENCES `intent_nlp` (`intent_nlp_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sesi chat: satu percakapan pelanggan dengan chatbot';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sesi_chat`
--

LOCK TABLES `sesi_chat` WRITE;
/*!40000 ALTER TABLE `sesi_chat` DISABLE KEYS */;
/*!40000 ALTER TABLE `sesi_chat` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-22  3:04:45

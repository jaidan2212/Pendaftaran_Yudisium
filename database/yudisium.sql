-- Database Sistem Pendaftaran Yudisium FT UTM (MySQL/MariaDB). Impor lewat phpMyAdmin atau: mysql -u root < yudisium.sql
-- Berisi tabel dan akun contoh (kata sandi: yudisium123). Hapus akun contoh sebelum dipakai sungguhan.
CREATE DATABASE IF NOT EXISTS `yudisium` CHARACTER SET utf8mb4;
USE `yudisium`;
SET FOREIGN_KEY_CHECKS=0;
/*M!999999\- enable the sandbox mode */ 
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `at` datetime NOT NULL,
  `aktor` varchar(100) NOT NULL,
  `pesan` varchar(400) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `berkas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pendaftaran_id` int(11) NOT NULL,
  `jenis` varchar(20) NOT NULL,
  `file` varchar(80) NOT NULL,
  `asli` varchar(150) NOT NULL,
  `ukuran` int(11) NOT NULL,
  `status` enum('uploaded','ok','rejected') NOT NULL DEFAULT 'uploaded',
  `catatan` varchar(300) NOT NULL DEFAULT '',
  `at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pendaftaran_id` (`pendaftaran_id`,`jenis`),
  CONSTRAINT `berkas_ibfk_1` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `gagal_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ip` (`ip`,`at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `gelombang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(60) NOT NULL,
  `buka` date NOT NULL,
  `tutup` date NOT NULL,
  `jadwal` varchar(300) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `gelombang` (`id`,`nama`,`buka`,`tutup`,`jadwal`) VALUES (1,'Gelombang III',CURDATE()-INTERVAL 3 DAY,CURDATE()+INTERVAL 4 DAY,'');
INSERT INTO `gelombang` (`id`,`nama`,`buka`,`tutup`,`jadwal`) VALUES (2,'Gelombang IV',CURDATE()+INTERVAL 14 DAY,CURDATE()+INTERVAL 21 DAY,'');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `kewajiban` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mhs_id` int(11) NOT NULL,
  `unit` enum('pustaka','tgg') NOT NULL,
  `deskripsi` varchar(200) NOT NULL,
  `selesai` tinyint(1) NOT NULL DEFAULT 0,
  `at` datetime NOT NULL,
  `done_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mhs_id` (`mhs_id`),
  CONSTRAINT `kewajiban_ibfk_1` FOREIGN KEY (`mhs_id`) REFERENCES `mahasiswa` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mahasiswa` (
  `user_id` int(11) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `prodi` varchar(80) NOT NULL,
  `email` varchar(120) NOT NULL DEFAULT '',
  `hp` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `nim` (`nim`),
  CONSTRAINT `mahasiswa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `mahasiswa` VALUES (1,'240411100101','Teknik Informatika','','');
INSERT INTO `mahasiswa` VALUES (2,'240411100112','Teknik Informatika','','');
INSERT INTO `mahasiswa` VALUES (3,'240411100123','Sistem Informasi','','');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `pesan` varchar(400) NOT NULL,
  `at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `pendaftaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mhs_id` int(11) NOT NULL,
  `nama_beda` tinyint(1) NOT NULL DEFAULT 0,
  `submitted_at` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `gelombang_id` int(11) DEFAULT NULL,
  `reworks` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mhs_id` (`mhs_id`),
  KEY `gelombang_id` (`gelombang_id`),
  CONSTRAINT `pendaftaran_ibfk_1` FOREIGN KEY (`mhs_id`) REFERENCES `mahasiswa` (`user_id`),
  CONSTRAINT `pendaftaran_ibfk_2` FOREIGN KEY (`gelombang_id`) REFERENCES `gelombang` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `pengaturan` (
  `k` varchar(30) NOT NULL,
  `v` varchar(100) NOT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `pengaturan` VALUES ('toefl_min','450');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `persetujuan` (
  `pendaftaran_id` int(11) NOT NULL,
  `unit` enum('toefl','pustaka','tgg') NOT NULL,
  `status` enum('pending','ok','held') NOT NULL DEFAULT 'pending',
  `catatan` varchar(300) NOT NULL DEFAULT '',
  `oleh` int(11) DEFAULT NULL,
  `at` datetime DEFAULT NULL,
  PRIMARY KEY (`pendaftaran_id`,`unit`),
  CONSTRAINT `persetujuan_ibfk_1` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `skor_toefl` (
  `mhs_id` int(11) NOT NULL,
  `skor` int(11) NOT NULL,
  `tgl_tes` date NOT NULL,
  `no_sertifikat` varchar(50) NOT NULL DEFAULT '',
  `oleh` int(11) DEFAULT NULL,
  PRIMARY KEY (`mhs_id`),
  CONSTRAINT `skor_toefl_ibfk_1` FOREIGN KEY (`mhs_id`) REFERENCES `mahasiswa` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(40) NOT NULL,
  `pw` varchar(255) NOT NULL,
  `role` enum('mahasiswa','toefl','perpus','tanggungan','admin','wisuda','sistem') NOT NULL,
  `nama` varchar(100) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `must_change` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `users` VALUES (1,'240411100101','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','mahasiswa','Rina Wulandari',1,0);
INSERT INTO `users` VALUES (2,'240411100112','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','mahasiswa','Dimas Pratama',1,0);
INSERT INTO `users` VALUES (3,'240411100123','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','mahasiswa','Siti Aminah',1,0);
INSERT INTO `users` VALUES (4,'toefl','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','toefl','Petugas Unit TOEFL',1,0);
INSERT INTO `users` VALUES (5,'perpus','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','perpus','Petugas Perpustakaan',1,0);
INSERT INTO `users` VALUES (6,'tanggungan','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','tanggungan','Petugas Bebas Tanggungan',1,0);
INSERT INTO `users` VALUES (7,'admin','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','admin','Admin Akademik Fakultas',1,0);
INSERT INTO `users` VALUES (8,'wisuda','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','wisuda','Bagian Data Wisudawan',1,0);
INSERT INTO `users` VALUES (9,'sistem','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','sistem','Admin SISRI',1,0);

SET FOREIGN_KEY_CHECKS=1;

-- Data Dummy Lengkap Sistem Pendaftaran Yudisium FT UTM (SISRI)
-- Jumlah: 204 mahasiswa Teknik Informatika 2024 (seluruh data unik) + 50 mahasiswa prodi lain (10 per prodi).
-- Kata sandi semua akun mahasiswa dummy: yudisium123 (akun bawaan DB tetap aman / tidak ditimpa).

USE `yudisium`;
START TRANSACTION;
SET @pw = '$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW';

-- 1. Gelombang Yudisium
INSERT INTO `gelombang` (`nama`, `buka`, `tutup`, `jadwal`)
SELECT 'Gelombang II', CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 38 DAY, 'Sabtu, 24 Oktober 2026 pukul 08.00 WIB, Gedung Pertemuan UTM'
WHERE NOT EXISTS (SELECT 1 FROM `gelombang` WHERE `nama` = 'Gelombang II');
UPDATE `gelombang` SET `jadwal` = 'Sabtu, 19 Desember 2026 pukul 08.00 WIB, Auditorium Fakultas Teknik UTM' WHERE `nama` = 'Gelombang III' AND `jadwal` = '';
UPDATE `gelombang` SET `jadwal` = 'Sabtu, 9 Januari 2027 pukul 08.00 WIB, Auditorium Fakultas Teknik UTM' WHERE `nama` = 'Gelombang IV' AND `jadwal` = '';

-- 2. Tabel Sementara Sumber Data (254 mahasiswa, otomatis dihapus setelah selesai)
DROP TEMPORARY TABLE IF EXISTS `_src`;
CREATE TEMPORARY TABLE `_src` (`nim` VARCHAR(20) PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `prodi` VARCHAR(80) NOT NULL, `hp` VARCHAR(20) NOT NULL, `st` CHAR(2) NOT NULL) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `_src` (`nim`, `nama`, `prodi`, `hp`, `st`) VALUES
('240411100144','Zakaria Mujur Prasetyo','Teknik Informatika','0895419950900','TP'),
('240411100124','Elsa Maria Hutahean','Teknik Informatika','082163710307','G2'),
('240411100141','Fathul Aziz Saifuddin','Teknik Informatika','085731037913','G2'),
('240411100076','Ahmad Soleh Majid','Teknik Informatika','083123135137','G2'),
('240411100099','Dhafin Rizqika Akhmad','Teknik Informatika','088991092268','G2'),
('240411100070','Iman Wahyudy','Teknik Informatika','085645050937','G2'),
('240411100163','Ryan Hidayat','Teknik Informatika','085815231599','G2'),
('240411100046','Mohammad Al Farabi Sidqi','Teknik Informatika','0882010103257','G2'),
('240411100189','M. Rizky','Teknik Informatika','085736611707','G2'),
('240411100174','Denisa Triana Putri','Teknik Informatika','087863043712','G2'),
('240411100134','Salwa Sekar Gading','Teknik Informatika','082245612723','G2'),
('240411100030','Ryan Eka Maulana','Teknik Informatika','081336843545','G2'),
('240411100096','Hasbulloh Alif Salsabila','Teknik Informatika','085895888995','G2'),
('240411100035','Mohammad Dani Ferdiansyah','Teknik Informatika','081336959988','G2'),
('240411100006','Laila Maghfiroh','Teknik Informatika','081217226032','G2'),
('240411100009','Muhammad Ainul Fuady','Teknik Informatika','085808406486','G2'),
('240411100140','Badruz Zaman Ash Sholih','Teknik Informatika','081217227397','G2'),
('240411100117','Achmad Junaidi Syafaruddin','Teknik Informatika','082337236078','G2'),
('240411100044','Miftahul Arifin','Teknik Informatika','085231084986','G2'),
('240411100220','Syahrul Rahman Dana','Teknik Informatika','085707773795','G2'),
('240411100002','Harana Adiaya Prayojana','Teknik Informatika','081252703259','G2'),
('240411100105','A. Fikri Mutawakkil','Teknik Informatika','087863132745','G2'),
('240411100012','Achmad Saiful Fuadi','Teknik Informatika','085755654028','G2'),
('240411100120','Zainur Rozikin','Teknik Informatika','081564728048','G2'),
('240411100181','Rizki Pratama Sunarko','Teknik Informatika','085708350575','G2'),
('240411100008','Dini Restanti Artamulya','Teknik Informatika','0895376988400','G2'),
('240411100071','Rahardian Ananta','Teknik Informatika','085816176312','G3'),
('240411100041','Dewi Hajar Sintiasari','Teknik Informatika','082245299162','G3'),
('240411100003','Moh Rafie Nazar J','Teknik Informatika','085707095233','G3'),
('240411100020','Reno Syaelendra','Teknik Informatika','085156064912','G3'),
('240411100207','Kasyfu Rafi Susanto','Teknik Informatika','081232863468','G3'),
('240411100045','Muhammad Habib Muariffullah','Teknik Informatika','089530960282','G3'),
('240411100219','Aden Muliana Azis','Teknik Informatika','0895709450208','G3'),
('240411100150','Bunga Adenis Dea Fanny','Teknik Informatika','085854313081','G3'),
('240411100198','Dhiyaul Haq','Teknik Informatika','087881535870','G3'),
('240411100158','Abdullah Nurizqi A.M','Teknik Informatika','082331677949','G3'),
('240411100114','Muhammad Farrel Fastha','Teknik Informatika','085710885120','G3'),
('240411100201','Rifqi Fairurrafi','Teknik Informatika','082139360843','G3'),
('240411100081','Riska Nana Nuril Fadilah','Teknik Informatika','081224247092','G3'),
('240411100211','Kamaliyyatul Bararah','Teknik Informatika','087757441220','G3'),
('240411100175','Muhamad Jayro Fadil Mukolip','Teknik Informatika','081259061237','G3'),
('240411100031','Ahmad Syahrul Farihin','Teknik Informatika','088226180238','G3'),
('240411100032','Anindya Rizky Rahmayunita','Teknik Informatika','085648451040','G3'),
('240411100069','Ailsa Ratimaya Anindya','Teknik Informatika','085231080920','G3'),
('240411100010','Irwan Dwi Mukhlisin','Teknik Informatika','083834402914','G3'),
('240411100037','Yulia Oktafia Safitri','Teknik Informatika','085746710843','G3'),
('240411100075','Javier Saviola Asfarez Ananta','Teknik Informatika','085608397451','G3'),
('240411100026','Kurnia Maulinda Sari','Teknik Informatika','085648481839','G3'),
('240411100116','Karomatul Jamilia','Teknik Informatika','082335896193','G3'),
('240411100167','Yoga Andrian Febriyanto','Teknik Informatika','082334406740','G3'),
('240411100060','Hazby Jefry Aji','Teknik Informatika','085713206658','G3'),
('240411100042','Nabila Hanif Febriyanti','Teknik Informatika','085806708574','RF'),
('240411100115','Dedy Nurohim','Teknik Informatika','085730190883','RT'),
('240411100225','Moh Rizqon Akbar','Teknik Informatika','089509480513','AP'),
('240411100058','Sulhan Humaidi','Teknik Informatika','082335650234','PP'),
('240411100050','Moh. Yusuf Ardiansyah','Teknik Informatika','085934488575','GP'),
('240411100131','Mochammad Zaenal Abidin','Teknik Informatika','0895366922361','RA'),
('240411100088','Farhan Alfian Anshori','Teknik Informatika','082333322304','RA'),
('240411100155','Alfaita Lauva Cholida','Teknik Informatika','085731931933','TP'),
('240411100166','Aslih Maulana Syadat','Teknik Informatika','081226802213','TH'),
('240411100017','Mutiatulloh','Teknik Informatika','083132000354','PH'),
('240411100227','Mely Susantika Dewi','Teknik Informatika','081944995904','GH'),
('240411100087','Muhammad Izzul Millah Aqil','Teknik Informatika','083141342087','RF'),
('240411100007','Rachelia Andini Tendean','Teknik Informatika','081235819975','RT'),
('240411100223','Muhammad Sirul Amin','Teknik Informatika','087866988391','AP'),
('240411100100','Verdi Setyawan Ardiansyah Putra','Teknik Informatika','085290448066','PP'),
('240411100066','Agus Salim','Teknik Informatika','081333424990','GP'),
('240411100154','Ainur Suharyanto','Teknik Informatika','083852836457','RA'),
('240411100110','Ahmad Wildan Jaysyurrahman','Teknik Informatika','085236260335','RA'),
('240411100136','Riko Tampati','Teknik Informatika','082338985150','TP'),
('240411100022','Adibil Azwar','Teknik Informatika','085231206565','TH'),
('240411100098','A. Choiril Anwar El-Asfihani Risydan','Teknik Informatika','081999876696','PH'),
('240411100047','Uwes Alqorni','Teknik Informatika','082143123865','GH'),
('240411100128','Qomaruddin','Teknik Informatika','083852833055','RF'),
('240411100149','Rendi Yulistio Firmansyah','Teknik Informatika','08974879695','RT'),
('240411100049','Sucipto Budiono','Teknik Informatika','087724025788','AP'),
('240411100137','Deo Candra Saputra','Teknik Informatika','085745294134','DR'),
('240411100119','Muhammad Ali Murtadho','Teknik Informatika','082135359258','DR'),
('240411100199','Muhammad Afriza Rasya Habibi','Teknik Informatika','085974563781','DR'),
('24011100132','Angga Pratama','Teknik Informatika','081556450733','DR'),
('240411100159','Mutia Awalul Syifani','Teknik Informatika','083853531228','DR'),
('240411100192','Fitria Cahaya Kurnia','Teknik Informatika','085748772852','DR'),
('240411100169','Nurhabibatul Umah','Teknik Informatika','085847730295','DR'),
('240411100048','Moh. Fani Efendi','Teknik Informatika','082139396260','DR'),
('240411100091','Wildan Haydar Amru','Teknik Informatika','088217639998','DR'),
('240411100188','Ach Rayyan','Teknik Informatika','085931928431','DR'),
('240411100190','Fathan Ruhul Alam','Teknik Informatika','085798808596','DR'),
('240411100025','Aisya','Teknik Informatika','082398863818','DR'),
('240411100092','Moh Rafif Zaki','Teknik Informatika','082333579311','DR'),
('240411100018','Siti Nur Fadhilah','Teknik Informatika','085851914602','DR'),
('240411100178','Abyan Naufal Yunianto','Teknik Informatika','082330962510','DR'),
('240411100118','M Hendrik Purwanto','Teknik Informatika','083139682650','DR'),
('240411100001','Rafli Khiyanuran Bazhari','Teknik Informatika','081232377203','DR'),
('240411100079','Mohammad Aziz Huzaini','Teknik Informatika','081703084004','DR'),
('240411100200','Anas','Teknik Informatika','085704328618','DR'),
('240411100067','Zuhroh','Teknik Informatika','087723345690','DR'),
('240411100125','Triswanti Jannatul Ma''wa','Teknik Informatika','082140545290','DR'),
('240411100095','Yohanes Oktanio','Teknik Informatika','081977330481','DR'),
('240411100015','Muhammad Arfian Hidayatullah','Teknik Informatika','089687987389','DR'),
('240411100059','Putra Fajar Suhardi','Teknik Informatika','085707728128','DR'),
('240411100038','Dien Latif Asyari','Teknik Informatika','085334855293','DR'),
('240411100148','Wahyu Ari Ananda Fitrotul Huda','Teknik Informatika','081359529946','DR'),
('240411100023','Shofiatul Mahmudah','Teknik Informatika','081806704930','DR'),
('240411100183','Mohammad Jefri Yusuf','Teknik Informatika','085748882795','DR'),
('240411100126','Cucu Hasanatul Ahfa','Teknik Informatika','081331566538','DR'),
('240411100162','Yudhistira Anugrah','Teknik Informatika','082138403443','DR'),
('240411100036','Rakha Syuraih','Teknik Informatika','081333403939','DR'),
('240411100147','Intan Resti Haslindawati','Teknik Informatika','085854318263','DR'),
('240411100205','Amelia Fiqriyet','Teknik Informatika','087772014430','DR'),
('240411100082','Nabila Yusriana I''ffa Adam','Teknik Informatika','085932214007','DR'),
('240411100218','Nur Muhammad Sholeh','Teknik Informatika','083865805052','DR'),
('240411100056','Ravi Dian Fahrezi','Teknik Informatika','089517670340','DR'),
('240411100019','Rifda Nahariyah Ramadhani','Teknik Informatika','085730188023','DR'),
('240411100176','Nurul Hasanah','Teknik Informatika','085950071128','DR'),
('240411100230','Moh Nashrun Yasir','Teknik Informatika','089515474330','DR'),
('240411100145','Allifah Sayyidaturrhohma','Teknik Informatika','0895369920044','DR'),
('240411100187','Muhammad Ilham','Teknik Informatika','08812662039','DR'),
('240411100013','Brian Baharatisy Ismail','Teknik Informatika','085714185072','DR'),
('240411100157','Ahmad Maulana Ishaq','Teknik Informatika','087837380164','DR'),
('240411100064','Ani Nur Kumalasari','Teknik Informatika','087723784066','DR'),
('240411100061','Galih Nur Alif Tri Pamungkas','Teknik Informatika','082338482114','DR'),
('240411100028','Azka Syaikhu','Teknik Informatika','085232221026','DR'),
('240411100146','Pradityo Sasongko P','Teknik Informatika','085648396739','DR'),
('240411100186','Ariel Ibnu Firmansyah MS','Teknik Informatika','085856294992','DR'),
('240411100121','Alexius Bago','Teknik Informatika','082367157520','DR'),
('240411100139','Mohammad Andri Firmansyah','Teknik Informatika','085730693177','DR'),
('240411100039','Firda Nayla Zahwa','Teknik Informatika','083119563988','DR'),
('240411100074','Dewi Geizya','Teknik Informatika','085939450633','DR'),
('240411100152','Ahmad Labib Arifuddin','Teknik Informatika','0882009015387','DR'),
('240411100229','Muhammad Yusril Firmansyah','Teknik Informatika','085607183904','DR'),
('240411100005','Afni Dwi Santia Afandi','Teknik Informatika','081216675744','DR'),
('240411100179','Okan Syailendra Wahyudi','Teknik Informatika','089516201846','DR'),
('240411100213','Zulfikar Ramdan F','Teknik Informatika','081359136886','DR'),
('240411100072','Eka Safanoli Safitri','Teknik Informatika','085791540723','DR'),
('240411100222','Muhammat Akrom','Teknik Informatika','081559531836','DR'),
('240411100196','Lailatul Hasanah','Teknik Informatika','085791454084','DR'),
('240411100021','Matsna Rizal Mujtaba','Teknik Informatika','0882009195316','DR'),
('240411100210','Ahmad Syamsul Fuadi','Teknik Informatika','081553765749','DR'),
('240411100171','Ahmad Ubaidillah Mappattiro','Teknik Informatika','082139224845','DR'),
('240411100014','Irma Annisatul Jannah','Teknik Informatika','089524042891','DR'),
('240411100106','Saiful Rijal','Teknik Informatika','081911317205','DR'),
('240411100209','M. Fatihul Umam','Teknik Informatika','085645304501','DR'),
('240411100083','Muhammad Zidan Dhikrulloh Perdana','Teknik Informatika','085648860740','DR'),
('240411100170','Safri Iwanussuyuf','Teknik Informatika','085330403907','DR'),
('2440411100016','Achmad Zulkarnaen','Teknik Informatika','089615933353','DR'),
('240411100202','Marshella Aulia Putri','Teknik Informatika','085749090024','DR'),
('240411100111','Liwa Ul Hamdi','Teknik Informatika','082112840746','DR'),
('240411100127','Sariyanto','Teknik Informatika','082336138705','DR'),
('240411100168','Muhammad Isa','Teknik Informatika','082226482422','DR'),
('240411100027','Ahmad Dafi Zidni Alfarisi','Teknik Informatika','085704731040','DR'),
('240411100078','Magdalena Jovita Hatuopar','Teknik Informatika','081252825764','DR'),
('240411100204','Sabrina Nur Haliza','Teknik Informatika','085142514096','DR'),
('240411100206','Rosul Muhammad Dani','Teknik Informatika','085174133441','DR'),
('240411100122','Nur Fadilah','Teknik Informatika','081357060918','DR'),
('240411100180','Muhammad Fathul Iman Wahid','Teknik Informatika','081336842033','DR'),
('240411100094','Raihan Aryanova Narendra','Teknik Informatika','082139393909','DR'),
('240411100011','Rae Rangga Gazelle','Teknik Informatika','089510566424','DR'),
('240411100138','Nur Atiya Sukmawati','Teknik Informatika','0895359678500','DR'),
('240411100135','Ahmad Hadi Nuryani','Teknik Informatika','081259277769','DR'),
('240411100053','Rian Renaldy','Teknik Informatika','081999526675','DR'),
('240411100107','Moh. Ainor Ilyas Akbar','Teknik Informatika','081215996401','DR'),
('240411100217','Fathul Amin','Teknik Informatika','081249782272','DR'),
('240411100093','Iffah Tsabita Ihsani','Teknik Informatika','085936516461','DR'),
('240411100089','Tsabita Qalbi','Teknik Informatika','089528452500','DR'),
('240411100063','Evan Rafa Radya Alifian','Teknik Informatika','087852386596','DR'),
('240411100090','Ahmad Arfani','Teknik Informatika','085786872243','DR'),
('240411100228','Fahdimas Akmal','Teknik Informatika','085159716055','DR'),
('240411100108','Mohammad Elghifary','Teknik Informatika','087758668209','DR'),
('240411100215','Zaid Rengga As Shiddiq','Teknik Informatika','085232777587','DR'),
('240411100224','Mohammad Waqidi','Teknik Informatika','082332973665','DR'),
('240411100077','Ceillo Zaki Nugraha','Teknik Informatika','085847470610','DR'),
('240411100085','Moch. Zamroni Fahreza','Teknik Informatika','083878345386','DR'),
('240411100040','Genta Brilian Baskoro','Teknik Informatika','0895426443609','DR'),
('240411100033','Moh.Ridwan Hisyam','Teknik Informatika','085843544115','DR'),
('240411100062','Amellya Nurcahya Zultya Putri','Teknik Informatika','087734043869','DR'),
('240411100208','Moh. Akmal Fatih Ramadhan','Teknik Informatika','087741033957','DR'),
('240411100034','Ainur Raftuzzakk','Teknik Informatika','081352602516','DR'),
('240411100193','R Muhammad Bayu Indrashakti','Teknik Informatika','087771168737','DR'),
('240411100195','Najwa Faizah','Teknik Informatika','085954133001','DR'),
('240411100153','Akhsanul Haq Muljadi','Teknik Informatika','085895888930','DR'),
('240411100156','Alif Bai''atur Ridhwan El Habibie','Teknik Informatika','083839996315','DR'),
('240411100164','Achmad Jihad Fisabilillah','Teknik Informatika','085847529371','DR'),
('240411100065','Diaz Rizki Pratama','Teknik Informatika','0895379256353','DR'),
('240411100231','Moch Zibyan Kadada','Teknik Informatika','085755310826','DR'),
('240411100024','Achmad Daniel Shahida','Teknik Informatika','081217323041','DR'),
('2404411100203','Tierza Briliyan Taszaahuddin','Teknik Informatika','087740170457','DR'),
('240411100104','Faruq Kusuma','Teknik Informatika','083857412726','DR'),
('240411100130','Hasnah Latifiyah Agizni','Teknik Informatika','087717402191','DR'),
('240411100029','Aisyah Salsabilah','Teknik Informatika','081336730800','DR'),
('240411100113','Dea Cathrine Girsang','Teknik Informatika','082172268863','DR'),
('240411100109','Muhammad Ammar Abdulhakim','Teknik Informatika','082244262345','DR'),
('240411100052','Aditiya Dwi Ramadani','Teknik Informatika','088805366642','DR'),
('240411100129','RB. Ainul Yakin','Teknik Informatika','085236839100','DR'),
('240411100073','Maulana Malik Ibrahim','Teknik Informatika','087765760066','DR'),
('240411100133','M Alif Nasikin','Teknik Informatika','082130330401','DR'),
('240411100184','Tanata Wian Poernomo','Teknik Informatika','083877199817','DR'),
('240411100097','Ahmad Thorif Izzuddin','Teknik Informatika','081217143858','DR'),
('240411100160','Surya Maulana Akhmad','Teknik Informatika','082131287078','DR'),
('240411100080','Kevin Koligombowo Mangaraja','Teknik Informatika','082235866754','DR'),
('240411100191','Firdausi Nuzula','Teknik Informatika','085232512326','DR'),
('240411100161','Maulidiyah Zahwaa Azzahra','Teknik Informatika','081358569281','DR'),
('240411100173','Mario Alifian Destara','Teknik Informatika','081252624372','DR'),
('240411100143','Reza Fashih Hilmy Aisy','Teknik Informatika','085179994306','DR'),
('240411100212','Hilmy Farras Abdillah','Teknik Informatika','082330039348','DR'),
('220441100018','Putri Ayu Lestari','Sistem Informasi','081234567801','G2'),
('220441100024','Naufal Hakim Wijaya','Sistem Informasi','081234567802','G2'),
('220441100042','Bagas Dwi Saputra','Sistem Informasi','081234567803','G3'),
('220441100055','Tari Wulandari Kusuma','Sistem Informasi','081234567804','G3'),
('230441100065','Nadya Rahmawati','Sistem Informasi','081234567805','RA'),
('230441100079','Galang Prakoso','Sistem Informasi','081234567806','TP'),
('230441100091','Nisa Kurniawati','Sistem Informasi','081234567807','RT'),
('230441100108','Faris Setiawan Hidayat','Sistem Informasi','081234567808','PH'),
('240441100014','Alya Zahra Permata','Sistem Informasi','081234567809','DR'),
('240441100037','Reza Mahendra Putra','Sistem Informasi','081234567810','DR'),
('220421100014','Hendra Wijaya Kusuma','Teknik Industri','081345678901','G2'),
('220421100029','Ratna Sari Dewi','Teknik Industri','081345678902','G2'),
('220421100051','Sinta Dewi Maharani','Teknik Industri','081345678903','G3'),
('220421100068','Yusuf Aditya Ramadhan','Teknik Industri','081345678904','G3'),
('230421100083','Ilham Maulana Putra','Teknik Industri','081345678905','RA'),
('230421100097','Dina Puspita Ningrum','Teknik Industri','081345678906','TP'),
('230421100112','Rizky Darmawan','Teknik Industri','081345678907','TH'),
('230421100125','Vina Oktaviani','Teknik Industri','081345678908','AP'),
('240421100019','Bima Sakti Nugraha','Teknik Industri','081345678909','DR'),
('240421100044','Citra Ayu Kartika','Teknik Industri','081345678910','DR'),
('220451100021','Arif Rahman Hakim','Teknik Mesin','085234567811','G2'),
('220451100034','Teguh Prasetyo Utomo','Teknik Mesin','085234567812','G2'),
('220451100047','Bayu Aji Pamungkas','Teknik Mesin','085234567813','G3'),
('220451100062','Dwi Cahyo Santoso','Teknik Mesin','085234567814','G3'),
('230451100075','Feri Anggara Putra','Teknik Mesin','085234567815','RA'),
('230451100088','Hadi Susanto Wibowo','Teknik Mesin','085234567816','TP'),
('230451100103','Wahyu Tri Atmojo','Teknik Mesin','085234567817','GH'),
('230451100119','Eko Purnomo Aji','Teknik Mesin','085234567818','AP'),
('240451100011','Agung Budi Setiawan','Teknik Mesin','085234567819','DR'),
('240451100028','Surya Dharma Putra','Teknik Mesin','085234567820','DR'),
('220431100019','Dimas Wahyu Nugroho','Teknik Elektro','085734567821','G2'),
('220431100031','Mega Puspita Sari','Teknik Elektro','085734567822','G2'),
('220431100046','Antonius Budi Hartono','Teknik Elektro','085734567823','G3'),
('220431100059','Indra Gunawan','Teknik Elektro','085734567824','G3'),
('230431100044','Fajar Sidik Pratama','Teknik Elektro','085734567825','RA'),
('230431100072','Lestari Handayani','Teknik Elektro','085734567826','TP'),
('230431100086','Yoga Pratama Kusuma','Teknik Elektro','085734567827','RT'),
('230431100104','Kurniawan Adi Saputra','Teknik Elektro','085734567828','AP'),
('240431100015','Nanda Putri Rahayu','Teknik Elektro','085734567829','DR'),
('240431100033','Gilang Ramadhan','Teknik Elektro','085734567830','DR'),
('220461100012','Tegar Rizky Ramadhan','Teknik Mekatronika','087834567831','G2'),
('220461100026','Dicky Kurniawan','Teknik Mekatronika','087834567832','G2'),
('220461100038','Rina Kartika Sari','Teknik Mekatronika','087834567833','G3'),
('220461100053','Raka Dwi Putra','Teknik Mekatronika','087834567834','G3'),
('230461100039','Andika Pratama Putra','Teknik Mekatronika','087834567835','RA'),
('230461100064','Maya Anggraini','Teknik Mekatronika','087834567836','TP'),
('230461100077','Fikri Alamsyah','Teknik Mekatronika','087834567837','RT'),
('230461100090','Siti Khotimah','Teknik Mekatronika','087834567838','AP'),
('240461100016','Bagus Setiaji','Teknik Mekatronika','087834567839','DR'),
('240461100041','Tiara Amalia Putri','Teknik Mekatronika','087834567840','DR');
DELETE s FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim;

-- 3. Akun & Biodata Mahasiswa
INSERT INTO `users` (`username`, `pw`, `role`, `nama`, `aktif`, `must_change`)
SELECT `nim`, @pw, 'mahasiswa', `nama`, 1, 0 FROM `_src`;

INSERT INTO `mahasiswa` (`user_id`, `nim`, `prodi`, `email`, `hp`)
SELECT u.id, s.nim, s.prodi, IF(s.nim='240411100144','zakariamujur6@gmail.com',CONCAT(s.nim,'@student.trunojoyo.ac.id')), s.hp
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim;

-- 4. Pendaftaran Yudisium (70 Yudisiawan, 46 Antrean Aktif, dan 138 Draft)
INSERT INTO `pendaftaran` (`mhs_id`, `nama_beda`, `submitted_at`, `verified_at`, `gelombang_id`, `reworks`)
SELECT u.id,
       IF(s.nim IN ('240411100006','240411100076','220441100018'), 1, 0),
       CASE s.st WHEN 'G2' THEN NOW() - INTERVAL 41 DAY WHEN 'G3' THEN NOW() - INTERVAL 5 DAY WHEN 'DR' THEN NULL ELSE NOW() - INTERVAL 2 DAY END,
       CASE s.st WHEN 'G2' THEN NOW() - INTERVAL 38 DAY WHEN 'G3' THEN NOW() - INTERVAL 1 DAY ELSE NULL END,
       CASE s.st WHEN 'G2' THEN (SELECT id FROM `gelombang` WHERE `nama`='Gelombang II' LIMIT 1)
                 WHEN 'G3' THEN (SELECT id FROM `gelombang` WHERE `nama`='Gelombang III' LIMIT 1) ELSE NULL END,
       IF(s.st IN ('RF','RT'), 1, 0)
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim;

-- 5. Skor TOEFL (seluruh Yudisiawan, Antrean kecuali yg belum tes, dan sebagian Draft)
INSERT INTO `skor_toefl` (`mhs_id`, `skor`, `tgl_tes`, `no_sertifikat`, `oleh`)
SELECT u.id,
       CASE WHEN s.nim='240411100144' THEN 515 WHEN s.st='TH' THEN 385 + MOD(u.id, 10) ELSE 460 + MOD(u.id * 13, 85) END,
       IF(s.st IN ('G2','G3'), CURDATE() - INTERVAL 28 DAY, CURDATE() - INTERVAL 14 DAY),
       CONCAT('TOEFL/2026/', RIGHT(s.nim, 4)), (SELECT id FROM `users` WHERE `username`='toefl' LIMIT 1)
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim
WHERE s.nim <> '230431100044' AND (s.st <> 'DR' OR MOD(u.id, 3) = 0);

-- 6. Kewajiban Perpustakaan & Bebas Tanggungan
INSERT INTO `kewajiban` (`mhs_id`, `unit`, `deskripsi`, `selesai`, `at`, `done_at`)
SELECT u.id, IF(s.st IN ('PH','PP'),'pustaka','tgg'),
       CASE s.st WHEN 'PH' THEN 'Buku: Pemrograman Web Lanjut terlambat 5 hari'
                 WHEN 'PP' THEN 'Softfile Laporan TA: Belum unggah naskah ke repositori perpustakaan'
                 WHEN 'GH' THEN 'Laboratorium: Pengembalian kunci loker dan alat praktikum'
                 ELSE 'Jurusan/Prodi: Verifikasi berkas bebas tanggungan laboratorium' END,
       0, NOW() - INTERVAL 3 DAY, NULL
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim WHERE s.st IN ('PH','PP','GH','GP');

INSERT INTO `kewajiban` (`mhs_id`, `unit`, `deskripsi`, `selesai`, `at`, `done_at`)
SELECT u.id, IF(s.st='G3','pustaka','tgg'),
       IF(s.st='G3','Buku referensi tugas akhir (sudah dikembalikan)','Laboratorium: Peminjaman modul praktikum jaringan komputer (selesai)'),
       1, NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 3 DAY
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim WHERE s.nim IN ('240411100144','240411100141','220421100014');

-- 7. Persetujuan 3 Unit untuk Seluruh Pendaftar Terkirim
INSERT INTO `persetujuan` (`pendaftaran_id`, `unit`, `status`, `catatan`, `oleh`, `at`)
SELECT pid, unit, st_unit, catatan,
       IF(st_unit='pending', NULL, (SELECT id FROM `users` WHERE `username`=CASE unit WHEN 'toefl' THEN 'toefl' WHEN 'pustaka' THEN 'perpus' ELSE 'tanggungan' END LIMIT 1)),
       IF(st_unit='pending', NULL, NOW() - INTERVAL 10 HOUR)
FROM (
  SELECT p.id AS pid, un.unit,
    CASE
      WHEN s.st IN ('G2','G3','RA','RF','RT') THEN 'ok'
      WHEN un.unit='toefl'   AND s.st='TH' THEN 'held'
      WHEN un.unit='toefl'   AND s.st IN ('PP','PH','GP','GH') THEN 'ok'
      WHEN un.unit='pustaka' AND s.st='PH' THEN 'held'
      WHEN un.unit='pustaka' AND s.st IN ('TP','TH','GP','GH') THEN 'ok'
      WHEN un.unit='tgg'     AND s.st='GH' THEN 'held'
      WHEN un.unit='tgg'     AND s.st IN ('TP','TH','PP','PH') THEN 'ok'
      ELSE 'pending' END AS st_unit,
    CASE
      WHEN un.unit='toefl'   AND s.st='TH' THEN 'Skor TOEFL masih di bawah batas minimum, silakan ikuti tes ulang'
      WHEN un.unit='pustaka' AND s.st='PH' THEN 'Masih terdapat pinjaman buku/repositori perpustakaan yang belum selesai'
      WHEN un.unit='tgg'     AND s.st='GH' THEN 'Masih terdapat tanggungan pengembalian alat/berkas laboratorium'
      ELSE '' END AS catatan
  FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim JOIN `pendaftaran` p ON p.mhs_id=u.id
  CROSS JOIN (SELECT 'toefl' AS unit UNION ALL SELECT 'pustaka' UNION ALL SELECT 'tgg') un
  WHERE s.st <> 'DR'
) x;

-- 8. Berkas Digital Mahasiswa
INSERT INTO `berkas` (`pendaftaran_id`, `jenis`, `file`, `asli`, `ukuran`, `status`, `catatan`, `at`)
SELECT p.id, d.jenis, CONCAT('dummy_', s.nim, '_', d.jenis, '.', d.ext), CONCAT(d.jenis, '_', s.nim, '.', d.ext), d.kb * 1024,
       CASE WHEN s.st IN ('G2','G3') THEN 'ok'
            WHEN s.st='RF' AND d.jenis='foto' THEN 'rejected'
            WHEN s.st='RT' AND d.jenis='ta' THEN 'rejected'
            WHEN d.jenis IN ('foto','ijazah','ktp','kk','ktm') THEN 'ok' ELSE 'uploaded' END,
       CASE WHEN s.st='RF' AND d.jenis='foto' THEN 'Latar belakang pas foto harus polos merah atau biru sesuai ketentuan.'
            WHEN s.st='RT' AND d.jenis='ta' THEN 'Halaman pengesahan Laporan TA belum tercantum tanda tangan pembimbing.' ELSE '' END,
       p.submitted_at
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim JOIN `pendaftaran` p ON p.mhs_id=u.id
CROSS JOIN (
  SELECT 'foto' AS jenis,'jpg' AS ext,185 AS kb UNION ALL SELECT 'ijazah','pdf',420 UNION ALL SELECT 'ktp','pdf',260
  UNION ALL SELECT 'kk','pdf',390 UNION ALL SELECT 'ktm','pdf',210 UNION ALL SELECT 'slta','pdf',480
  UNION ALL SELECT 'sidang','pdf',512 UNION ALL SELECT 'transkrip','pdf',640 UNION ALL SELECT 'ta','pdf',1420 UNION ALL SELECT 'nama','pdf',310
) d
WHERE s.st <> 'DR' AND (d.jenis <> 'nama' OR p.nama_beda = 1);

INSERT INTO `berkas` (`pendaftaran_id`, `jenis`, `file`, `asli`, `ukuran`, `status`, `catatan`, `at`)
SELECT p.id, d.jenis, CONCAT('dummy_', s.nim, '_', d.jenis, '.', d.ext), CONCAT(d.jenis, '_', s.nim, '.', d.ext), d.kb * 1024, 'uploaded', '', NOW() - INTERVAL 1 DAY
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim JOIN `pendaftaran` p ON p.mhs_id=u.id
CROSS JOIN (SELECT 'foto' AS jenis,'jpg' AS ext,180 AS kb UNION ALL SELECT 'ktp','pdf',255 UNION ALL SELECT 'ktm','pdf',205) d
WHERE s.st = 'DR' AND MOD(u.id, 4) = 0;

-- 9. Notifikasi & Riwayat Aktivitas
INSERT INTO `notifikasi` (`user_id`, `pesan`, `at`)
SELECT u.id, 'Berkas dinyatakan lengkap. Anda terdaftar sebagai yudisiawan Gelombang III. Sabtu, 19 Desember 2026 pukul 08.00 WIB, Auditorium Fakultas Teknik UTM', p.verified_at
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim JOIN `pendaftaran` p ON p.mhs_id=u.id WHERE s.st='G3';

INSERT INTO `notifikasi` (`user_id`, `pesan`, `at`)
SELECT u.id,
  CASE s.st
    WHEN 'RA' THEN 'Seluruh unit telah menyetujui. Berkas Anda sedang diverifikasi Admin Akademik.'
    WHEN 'TH' THEN 'Unit TOEFL menahan: Skor masih di bawah batas minimum, silakan ikuti tes ulang.'
    WHEN 'PH' THEN 'Perpustakaan menahan: Masih terdapat pinjaman buku/repositori yang belum selesai.'
    WHEN 'GH' THEN 'Unit bebas tanggungan menahan: Masih terdapat tanggungan pengembalian alat/berkas laboratorium.'
    WHEN 'RF' THEN 'Pas foto warna ditolak: Latar belakang pas foto harus polos merah atau biru sesuai ketentuan. Cukup unggah ulang berkas ini.'
    ELSE 'Laporan TA ditolak: Halaman pengesahan Laporan TA belum tercantum tanda tangan pembimbing. Cukup unggah ulang berkas ini.' END,
  NOW() - INTERVAL 8 HOUR
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim WHERE s.st IN ('RA','TH','PH','GH','RF','RT');

INSERT INTO `notifikasi` (`user_id`, `pesan`, `at`)
SELECT u.id, 'Pendaftaran diterima. Permohonan dikirim ke Unit TOEFL, Perpustakaan, dan Unit bebas tanggungan secara bersamaan.', NOW() - INTERVAL 2 DAY
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim WHERE s.nim='240411100144';

INSERT INTO `audit` (`at`, `aktor`, `pesan`) VALUES
(NOW() - INTERVAL 3 DAY,  'Petugas Unit TOEFL',      'Mencatat skor TOEFL Zakaria Mujur Prasetyo: 515'),
(NOW() - INTERVAL 2 DAY,  'Zakaria Mujur Prasetyo',  'Mengirim pendaftaran yudisium'),
(NOW() - INTERVAL 1 DAY,  'Sistem',                  'Fathul Aziz Saifuddin masuk daftar yudisiawan Gelombang III'),
(NOW() - INTERVAL 1 DAY,  'Sistem',                  'Hendra Wijaya Kusuma masuk daftar yudisiawan Gelombang III'),
(NOW() - INTERVAL 12 HOUR,'Petugas Unit TOEFL',      'Menyetujui Elsa Maria Hutahean'),
(NOW() - INTERVAL 10 HOUR,'Admin Akademik Fakultas', 'Menolak Pas foto warna Dhafin Rizqika Akhmad'),
(NOW() - INTERVAL 8 HOUR, 'Admin Akademik Fakultas', 'Menolak Laporan TA Nadya Rahmawati');

DROP TEMPORARY TABLE IF EXISTS `_src`;
COMMIT;

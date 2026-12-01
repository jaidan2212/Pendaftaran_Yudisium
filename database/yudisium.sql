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
  `keterangan` varchar(200) NOT NULL DEFAULT '',
  `file` varchar(80) NOT NULL,
  `asli` varchar(150) NOT NULL,
  `ukuran` int(11) NOT NULL,
  `status` enum('uploaded','ok','rejected') NOT NULL DEFAULT 'uploaded',
  `catatan` varchar(300) NOT NULL DEFAULT '',
  `at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `pendaftaran_id` (`pendaftaran_id`,`jenis`),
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
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `nim` (`nim`),
  CONSTRAINT `mahasiswa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `mahasiswa` VALUES (1,'240411100101','Teknik Informatika','');
INSERT INTO `mahasiswa` VALUES (2,'240411100112','Teknik Informatika','');
INSERT INTO `mahasiswa` VALUES (3,'240411100123','Sistem Informasi','');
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
  `role` enum('mahasiswa','toefl','perpus','tanggungan','admin','wisuda') NOT NULL,
  `nama` varchar(100) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `must_change` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `users` VALUES (1,'240411100101','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','mahasiswa','Rina Wulandari',1,0);
INSERT INTO `users` VALUES (2,'240411100112','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','mahasiswa','Dimas Pratama',1,0);
INSERT INTO `users` VALUES (3,'240411100123','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','mahasiswa','Siti Aminah',1,0);
INSERT INTO `users` VALUES (4,'toefl','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','toefl','Petugas Unit TOEFL',1,0);
INSERT INTO `users` VALUES (5,'perpus','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','perpus','Petugas Perpustakaan',1,0);
INSERT INTO `users` VALUES (6,'tanggungan','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','tanggungan','Petugas Bebas Tanggungan',1,0);
INSERT INTO `users` VALUES (7,'admin','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','admin','Admin Akademik Fakultas',1,0);
INSERT INTO `users` VALUES (8,'wisuda','$2y$10$HBXbHi79g09srPqPIFXKC.PYP/HPFHXzfKnUXltuQ4OsVmzfaRecW','wisuda','Bagian Data Wisudawan',1,0);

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
CREATE TEMPORARY TABLE `_src` (`nim` VARCHAR(20) PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `prodi` VARCHAR(80) NOT NULL, `st` CHAR(2) NOT NULL) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `_src` (`nim`, `nama`, `prodi`, `st`) VALUES
('240411100144','Zakaria Mujur Prasetyo','Teknik Informatika','TP'),
('240411100124','Elsa Maria Hutahean','Teknik Informatika','G2'),
('240411100141','Fathul Aziz Saifuddin','Teknik Informatika','G2'),
('240411100076','Ahmad Soleh Majid','Teknik Informatika','G2'),
('240411100099','Dhafin Rizqika Akhmad','Teknik Informatika','G2'),
('240411100070','Iman Wahyudy','Teknik Informatika','G2'),
('240411100163','Ryan Hidayat','Teknik Informatika','G2'),
('240411100046','Mohammad Al Farabi Sidqi','Teknik Informatika','G2'),
('240411100189','M. Rizky','Teknik Informatika','G2'),
('240411100174','Denisa Triana Putri','Teknik Informatika','G2'),
('240411100134','Salwa Sekar Gading','Teknik Informatika','G2'),
('240411100030','Ryan Eka Maulana','Teknik Informatika','G2'),
('240411100096','Hasbulloh Alif Salsabila','Teknik Informatika','G2'),
('240411100035','Mohammad Dani Ferdiansyah','Teknik Informatika','G2'),
('240411100006','Laila Maghfiroh','Teknik Informatika','G2'),
('240411100009','Muhammad Ainul Fuady','Teknik Informatika','G2'),
('240411100140','Badruz Zaman Ash Sholih','Teknik Informatika','G2'),
('240411100117','Achmad Junaidi Syafaruddin','Teknik Informatika','G2'),
('240411100044','Miftahul Arifin','Teknik Informatika','G2'),
('240411100220','Syahrul Rahman Dana','Teknik Informatika','G2'),
('240411100002','Harana Adiaya Prayojana','Teknik Informatika','G2'),
('240411100105','A. Fikri Mutawakkil','Teknik Informatika','G2'),
('240411100012','Achmad Saiful Fuadi','Teknik Informatika','G2'),
('240411100120','Zainur Rozikin','Teknik Informatika','G2'),
('240411100181','Rizki Pratama Sunarko','Teknik Informatika','G2'),
('240411100008','Dini Restanti Artamulya','Teknik Informatika','G2'),
('240411100071','Rahardian Ananta','Teknik Informatika','G3'),
('240411100041','Dewi Hajar Sintiasari','Teknik Informatika','G3'),
('240411100003','Moh Rafie Nazar J','Teknik Informatika','G3'),
('240411100020','Reno Syaelendra','Teknik Informatika','G3'),
('240411100207','Kasyfu Rafi Susanto','Teknik Informatika','G3'),
('240411100045','Muhammad Habib Muariffullah','Teknik Informatika','G3'),
('240411100219','Aden Muliana Azis','Teknik Informatika','G3'),
('240411100150','Bunga Adenis Dea Fanny','Teknik Informatika','G3'),
('240411100198','Dhiyaul Haq','Teknik Informatika','G3'),
('240411100158','Abdullah Nurizqi A.M','Teknik Informatika','G3'),
('240411100114','Muhammad Farrel Fastha','Teknik Informatika','G3'),
('240411100201','Rifqi Fairurrafi','Teknik Informatika','G3'),
('240411100081','Riska Nana Nuril Fadilah','Teknik Informatika','G3'),
('240411100211','Kamaliyyatul Bararah','Teknik Informatika','G3'),
('240411100175','Muhamad Jayro Fadil Mukolip','Teknik Informatika','G3'),
('240411100031','Ahmad Syahrul Farihin','Teknik Informatika','G3'),
('240411100032','Anindya Rizky Rahmayunita','Teknik Informatika','G3'),
('240411100069','Ailsa Ratimaya Anindya','Teknik Informatika','G3'),
('240411100010','Irwan Dwi Mukhlisin','Teknik Informatika','G3'),
('240411100037','Yulia Oktafia Safitri','Teknik Informatika','G3'),
('240411100075','Javier Saviola Asfarez Ananta','Teknik Informatika','G3'),
('240411100026','Kurnia Maulinda Sari','Teknik Informatika','G3'),
('240411100116','Karomatul Jamilia','Teknik Informatika','G3'),
('240411100167','Yoga Andrian Febriyanto','Teknik Informatika','G3'),
('240411100060','Hazby Jefry Aji','Teknik Informatika','G3'),
('240411100042','Nabila Hanif Febriyanti','Teknik Informatika','RF'),
('240411100115','Dedy Nurohim','Teknik Informatika','RT'),
('240411100225','Moh Rizqon Akbar','Teknik Informatika','AP'),
('240411100058','Sulhan Humaidi','Teknik Informatika','PP'),
('240411100050','Moh. Yusuf Ardiansyah','Teknik Informatika','GP'),
('240411100131','Mochammad Zaenal Abidin','Teknik Informatika','RA'),
('240411100088','Farhan Alfian Anshori','Teknik Informatika','RA'),
('240411100155','Alfaita Lauva Cholida','Teknik Informatika','TP'),
('240411100166','Aslih Maulana Syadat','Teknik Informatika','TH'),
('240411100017','Mutiatulloh','Teknik Informatika','PH'),
('240411100227','Mely Susantika Dewi','Teknik Informatika','GH'),
('240411100087','Muhammad Izzul Millah Aqil','Teknik Informatika','RF'),
('240411100007','Rachelia Andini Tendean','Teknik Informatika','RT'),
('240411100223','Muhammad Sirul Amin','Teknik Informatika','AP'),
('240411100100','Verdi Setyawan Ardiansyah Putra','Teknik Informatika','PP'),
('240411100066','Agus Salim','Teknik Informatika','GP'),
('240411100154','Ainur Suharyanto','Teknik Informatika','RA'),
('240411100110','Ahmad Wildan Jaysyurrahman','Teknik Informatika','RA'),
('240411100136','Riko Tampati','Teknik Informatika','TP'),
('240411100022','Adibil Azwar','Teknik Informatika','TH'),
('240411100098','A. Choiril Anwar El-Asfihani Risydan','Teknik Informatika','PH'),
('240411100047','Uwes Alqorni','Teknik Informatika','GH'),
('240411100128','Qomaruddin','Teknik Informatika','RF'),
('240411100149','Rendi Yulistio Firmansyah','Teknik Informatika','RT'),
('240411100049','Sucipto Budiono','Teknik Informatika','AP'),
('240411100137','Deo Candra Saputra','Teknik Informatika','DR'),
('240411100119','Muhammad Ali Murtadho','Teknik Informatika','DR'),
('240411100199','Muhammad Afriza Rasya Habibi','Teknik Informatika','DR'),
('24011100132','Angga Pratama','Teknik Informatika','DR'),
('240411100159','Mutia Awalul Syifani','Teknik Informatika','DR'),
('240411100192','Fitria Cahaya Kurnia','Teknik Informatika','DR'),
('240411100169','Nurhabibatul Umah','Teknik Informatika','DR'),
('240411100048','Moh. Fani Efendi','Teknik Informatika','DR'),
('240411100091','Wildan Haydar Amru','Teknik Informatika','DR'),
('240411100188','Ach Rayyan','Teknik Informatika','DR'),
('240411100190','Fathan Ruhul Alam','Teknik Informatika','DR'),
('240411100025','Aisya','Teknik Informatika','DR'),
('240411100092','Moh Rafif Zaki','Teknik Informatika','DR'),
('240411100018','Siti Nur Fadhilah','Teknik Informatika','DR'),
('240411100178','Abyan Naufal Yunianto','Teknik Informatika','DR'),
('240411100118','M Hendrik Purwanto','Teknik Informatika','DR'),
('240411100001','Rafli Khiyanuran Bazhari','Teknik Informatika','DR'),
('240411100079','Mohammad Aziz Huzaini','Teknik Informatika','DR'),
('240411100200','Anas','Teknik Informatika','DR'),
('240411100067','Zuhroh','Teknik Informatika','DR'),
('240411100125','Triswanti Jannatul Ma''wa','Teknik Informatika','DR'),
('240411100095','Yohanes Oktanio','Teknik Informatika','DR'),
('240411100015','Muhammad Arfian Hidayatullah','Teknik Informatika','DR'),
('240411100059','Putra Fajar Suhardi','Teknik Informatika','DR'),
('240411100038','Dien Latif Asyari','Teknik Informatika','DR'),
('240411100148','Wahyu Ari Ananda Fitrotul Huda','Teknik Informatika','DR'),
('240411100023','Shofiatul Mahmudah','Teknik Informatika','DR'),
('240411100183','Mohammad Jefri Yusuf','Teknik Informatika','DR'),
('240411100126','Cucu Hasanatul Ahfa','Teknik Informatika','DR'),
('240411100162','Yudhistira Anugrah','Teknik Informatika','DR'),
('240411100036','Rakha Syuraih','Teknik Informatika','DR'),
('240411100147','Intan Resti Haslindawati','Teknik Informatika','DR'),
('240411100205','Amelia Fiqriyet','Teknik Informatika','DR'),
('240411100082','Nabila Yusriana I''ffa Adam','Teknik Informatika','DR'),
('240411100218','Nur Muhammad Sholeh','Teknik Informatika','DR'),
('240411100056','Ravi Dian Fahrezi','Teknik Informatika','DR'),
('240411100019','Rifda Nahariyah Ramadhani','Teknik Informatika','DR'),
('240411100176','Nurul Hasanah','Teknik Informatika','DR'),
('240411100230','Moh Nashrun Yasir','Teknik Informatika','DR'),
('240411100145','Allifah Sayyidaturrhohma','Teknik Informatika','DR'),
('240411100187','Muhammad Ilham','Teknik Informatika','DR'),
('240411100013','Brian Baharatisy Ismail','Teknik Informatika','DR'),
('240411100157','Ahmad Maulana Ishaq','Teknik Informatika','DR'),
('240411100064','Ani Nur Kumalasari','Teknik Informatika','DR'),
('240411100061','Galih Nur Alif Tri Pamungkas','Teknik Informatika','DR'),
('240411100028','Azka Syaikhu','Teknik Informatika','DR'),
('240411100146','Pradityo Sasongko P','Teknik Informatika','DR'),
('240411100186','Ariel Ibnu Firmansyah MS','Teknik Informatika','DR'),
('240411100121','Alexius Bago','Teknik Informatika','DR'),
('240411100139','Mohammad Andri Firmansyah','Teknik Informatika','DR'),
('240411100039','Firda Nayla Zahwa','Teknik Informatika','DR'),
('240411100074','Dewi Geizya','Teknik Informatika','DR'),
('240411100152','Ahmad Labib Arifuddin','Teknik Informatika','DR'),
('240411100229','Muhammad Yusril Firmansyah','Teknik Informatika','DR'),
('240411100005','Afni Dwi Santia Afandi','Teknik Informatika','DR'),
('240411100179','Okan Syailendra Wahyudi','Teknik Informatika','DR'),
('240411100213','Zulfikar Ramdan F','Teknik Informatika','DR'),
('240411100072','Eka Safanoli Safitri','Teknik Informatika','DR'),
('240411100222','Muhammat Akrom','Teknik Informatika','DR'),
('240411100196','Lailatul Hasanah','Teknik Informatika','DR'),
('240411100021','Matsna Rizal Mujtaba','Teknik Informatika','DR'),
('240411100210','Ahmad Syamsul Fuadi','Teknik Informatika','DR'),
('240411100171','Ahmad Ubaidillah Mappattiro','Teknik Informatika','DR'),
('240411100014','Irma Annisatul Jannah','Teknik Informatika','DR'),
('240411100106','Saiful Rijal','Teknik Informatika','DR'),
('240411100209','M. Fatihul Umam','Teknik Informatika','DR'),
('240411100083','Muhammad Zidan Dhikrulloh Perdana','Teknik Informatika','DR'),
('240411100170','Safri Iwanussuyuf','Teknik Informatika','DR'),
('2440411100016','Achmad Zulkarnaen','Teknik Informatika','DR'),
('240411100202','Marshella Aulia Putri','Teknik Informatika','DR'),
('240411100111','Liwa Ul Hamdi','Teknik Informatika','DR'),
('240411100127','Sariyanto','Teknik Informatika','DR'),
('240411100168','Muhammad Isa','Teknik Informatika','DR'),
('240411100027','Ahmad Dafi Zidni Alfarisi','Teknik Informatika','DR'),
('240411100078','Magdalena Jovita Hatuopar','Teknik Informatika','DR'),
('240411100204','Sabrina Nur Haliza','Teknik Informatika','DR'),
('240411100206','Rosul Muhammad Dani','Teknik Informatika','DR'),
('240411100122','Nur Fadilah','Teknik Informatika','DR'),
('240411100180','Muhammad Fathul Iman Wahid','Teknik Informatika','DR'),
('240411100094','Raihan Aryanova Narendra','Teknik Informatika','DR'),
('240411100011','Rae Rangga Gazelle','Teknik Informatika','DR'),
('240411100138','Nur Atiya Sukmawati','Teknik Informatika','DR'),
('240411100135','Ahmad Hadi Nuryani','Teknik Informatika','DR'),
('240411100053','Rian Renaldy','Teknik Informatika','DR'),
('240411100107','Moh. Ainor Ilyas Akbar','Teknik Informatika','DR'),
('240411100217','Fathul Amin','Teknik Informatika','DR'),
('240411100093','Iffah Tsabita Ihsani','Teknik Informatika','DR'),
('240411100089','Tsabita Qalbi','Teknik Informatika','DR'),
('240411100063','Evan Rafa Radya Alifian','Teknik Informatika','DR'),
('240411100090','Ahmad Arfani','Teknik Informatika','DR'),
('240411100228','Fahdimas Akmal','Teknik Informatika','DR'),
('240411100108','Mohammad Elghifary','Teknik Informatika','DR'),
('240411100215','Zaid Rengga As Shiddiq','Teknik Informatika','DR'),
('240411100224','Mohammad Waqidi','Teknik Informatika','DR'),
('240411100077','Ceillo Zaki Nugraha','Teknik Informatika','DR'),
('240411100085','Moch. Zamroni Fahreza','Teknik Informatika','DR'),
('240411100040','Genta Brilian Baskoro','Teknik Informatika','DR'),
('240411100033','Moh.Ridwan Hisyam','Teknik Informatika','DR'),
('240411100062','Amellya Nurcahya Zultya Putri','Teknik Informatika','DR'),
('240411100208','Moh. Akmal Fatih Ramadhan','Teknik Informatika','DR'),
('240411100034','Ainur Raftuzzakk','Teknik Informatika','DR'),
('240411100193','R Muhammad Bayu Indrashakti','Teknik Informatika','DR'),
('240411100195','Najwa Faizah','Teknik Informatika','DR'),
('240411100153','Akhsanul Haq Muljadi','Teknik Informatika','DR'),
('240411100156','Alif Bai''atur Ridhwan El Habibie','Teknik Informatika','DR'),
('240411100164','Achmad Jihad Fisabilillah','Teknik Informatika','DR'),
('240411100065','Diaz Rizki Pratama','Teknik Informatika','DR'),
('240411100231','Moch Zibyan Kadada','Teknik Informatika','DR'),
('240411100024','Achmad Daniel Shahida','Teknik Informatika','DR'),
('2404411100203','Tierza Briliyan Taszaahuddin','Teknik Informatika','DR'),
('240411100104','Faruq Kusuma','Teknik Informatika','DR'),
('240411100130','Hasnah Latifiyah Agizni','Teknik Informatika','DR'),
('240411100029','Aisyah Salsabilah','Teknik Informatika','DR'),
('240411100113','Dea Cathrine Girsang','Teknik Informatika','DR'),
('240411100109','Muhammad Ammar Abdulhakim','Teknik Informatika','DR'),
('240411100052','Aditiya Dwi Ramadani','Teknik Informatika','DR'),
('240411100129','RB. Ainul Yakin','Teknik Informatika','DR'),
('240411100073','Maulana Malik Ibrahim','Teknik Informatika','DR'),
('240411100133','M Alif Nasikin','Teknik Informatika','DR'),
('240411100184','Tanata Wian Poernomo','Teknik Informatika','DR'),
('240411100097','Ahmad Thorif Izzuddin','Teknik Informatika','DR'),
('240411100160','Surya Maulana Akhmad','Teknik Informatika','DR'),
('240411100080','Kevin Koligombowo Mangaraja','Teknik Informatika','DR'),
('240411100191','Firdausi Nuzula','Teknik Informatika','DR'),
('240411100161','Maulidiyah Zahwaa Azzahra','Teknik Informatika','DR'),
('240411100173','Mario Alifian Destara','Teknik Informatika','DR'),
('240411100143','Reza Fashih Hilmy Aisy','Teknik Informatika','DR'),
('240411100212','Hilmy Farras Abdillah','Teknik Informatika','DR'),
('220441100018','Putri Ayu Lestari','Sistem Informasi','G2'),
('220441100024','Naufal Hakim Wijaya','Sistem Informasi','G2'),
('220441100042','Bagas Dwi Saputra','Sistem Informasi','G3'),
('220441100055','Tari Wulandari Kusuma','Sistem Informasi','G3'),
('230441100065','Nadya Rahmawati','Sistem Informasi','RA'),
('230441100079','Galang Prakoso','Sistem Informasi','TP'),
('230441100091','Nisa Kurniawati','Sistem Informasi','RT'),
('230441100108','Faris Setiawan Hidayat','Sistem Informasi','PH'),
('240441100014','Alya Zahra Permata','Sistem Informasi','DR'),
('240441100037','Reza Mahendra Putra','Sistem Informasi','DR'),
('220421100014','Hendra Wijaya Kusuma','Teknik Industri','G2'),
('220421100029','Ratna Sari Dewi','Teknik Industri','G2'),
('220421100051','Sinta Dewi Maharani','Teknik Industri','G3'),
('220421100068','Yusuf Aditya Ramadhan','Teknik Industri','G3'),
('230421100083','Ilham Maulana Putra','Teknik Industri','RA'),
('230421100097','Dina Puspita Ningrum','Teknik Industri','TP'),
('230421100112','Rizky Darmawan','Teknik Industri','TH'),
('230421100125','Vina Oktaviani','Teknik Industri','AP'),
('240421100019','Bima Sakti Nugraha','Teknik Industri','DR'),
('240421100044','Citra Ayu Kartika','Teknik Industri','DR'),
('220451100021','Arif Rahman Hakim','Teknik Mesin','G2'),
('220451100034','Teguh Prasetyo Utomo','Teknik Mesin','G2'),
('220451100047','Bayu Aji Pamungkas','Teknik Mesin','G3'),
('220451100062','Dwi Cahyo Santoso','Teknik Mesin','G3'),
('230451100075','Feri Anggara Putra','Teknik Mesin','RA'),
('230451100088','Hadi Susanto Wibowo','Teknik Mesin','TP'),
('230451100103','Wahyu Tri Atmojo','Teknik Mesin','GH'),
('230451100119','Eko Purnomo Aji','Teknik Mesin','AP'),
('240451100011','Agung Budi Setiawan','Teknik Mesin','DR'),
('240451100028','Surya Dharma Putra','Teknik Mesin','DR'),
('220431100019','Dimas Wahyu Nugroho','Teknik Elektro','G2'),
('220431100031','Mega Puspita Sari','Teknik Elektro','G2'),
('220431100046','Antonius Budi Hartono','Teknik Elektro','G3'),
('220431100059','Indra Gunawan','Teknik Elektro','G3'),
('230431100044','Fajar Sidik Pratama','Teknik Elektro','RA'),
('230431100072','Lestari Handayani','Teknik Elektro','TP'),
('230431100086','Yoga Pratama Kusuma','Teknik Elektro','RT'),
('230431100104','Kurniawan Adi Saputra','Teknik Elektro','AP'),
('240431100015','Nanda Putri Rahayu','Teknik Elektro','DR'),
('240431100033','Gilang Ramadhan','Teknik Elektro','DR'),
('220461100012','Tegar Rizky Ramadhan','Teknik Mekatronika','G2'),
('220461100026','Dicky Kurniawan','Teknik Mekatronika','G2'),
('220461100038','Rina Kartika Sari','Teknik Mekatronika','G3'),
('220461100053','Raka Dwi Putra','Teknik Mekatronika','G3'),
('230461100039','Andika Pratama Putra','Teknik Mekatronika','RA'),
('230461100064','Maya Anggraini','Teknik Mekatronika','TP'),
('230461100077','Fikri Alamsyah','Teknik Mekatronika','RT'),
('230461100090','Siti Khotimah','Teknik Mekatronika','AP'),
('240461100016','Bagus Setiaji','Teknik Mekatronika','DR'),
('240461100041','Tiara Amalia Putri','Teknik Mekatronika','DR');
DELETE s FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim;

-- 3. Akun & Biodata Mahasiswa
INSERT INTO `users` (`username`, `pw`, `role`, `nama`, `aktif`, `must_change`)
SELECT `nim`, @pw, 'mahasiswa', `nama`, 1, 0 FROM `_src`;

INSERT INTO `mahasiswa` (`user_id`, `nim`, `prodi`, `email`)
SELECT u.id, s.nim, s.prodi, IF(s.nim='240411100144','zakariamujur6@gmail.com',CONCAT(s.nim,'@student.trunojoyo.ac.id'))
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim;

-- 4. Pendaftaran Yudisium (70 Yudisiawan, 46 Antrean Aktif, dan 138 Draft)
INSERT INTO `pendaftaran` (`mhs_id`, `nama_beda`, `submitted_at`, `verified_at`, `gelombang_id`, `reworks`)
SELECT u.id,
       0,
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
            WHEN d.jenis='foto' THEN 'ok' ELSE 'uploaded' END,
       CASE WHEN s.st='RF' AND d.jenis='foto' THEN 'Latar belakang pas foto harus polos merah atau biru sesuai ketentuan.'
            WHEN s.st='RT' AND d.jenis='ta' THEN 'Halaman pengesahan Laporan TA belum tercantum tanda tangan pembimbing.' ELSE '' END,
       p.submitted_at
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim JOIN `pendaftaran` p ON p.mhs_id=u.id
CROSS JOIN (
  SELECT 'slta' AS jenis,'pdf' AS ext,480 AS kb
  UNION ALL SELECT 'foto','jpg',185
  UNION ALL SELECT 'ta','pdf',1420
) d
WHERE s.st <> 'DR';

INSERT INTO `berkas` (`pendaftaran_id`, `jenis`, `file`, `asli`, `ukuran`, `status`, `catatan`, `at`)
SELECT p.id, d.jenis, CONCAT('dummy_', s.nim, '_', d.jenis, '.', d.ext), CONCAT(d.jenis, '_', s.nim, '.', d.ext), d.kb * 1024, 'uploaded', '', NOW() - INTERVAL 1 DAY
FROM `_src` s JOIN `users` u ON u.username COLLATE utf8mb4_general_ci = s.nim JOIN `pendaftaran` p ON p.mhs_id=u.id
CROSS JOIN (SELECT 'foto' AS jenis,'jpg' AS ext,180 AS kb) d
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
    WHEN 'RF' THEN 'Pas foto 3x4 ditolak: Latar belakang pas foto harus polos merah atau biru sesuai ketentuan. Cukup unggah ulang berkas ini.'
    ELSE 'Laporan TA (PDF) ditolak: Halaman pengesahan Laporan TA belum tercantum tanda tangan pembimbing. Cukup unggah ulang berkas ini.' END,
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
(NOW() - INTERVAL 10 HOUR,'Admin Akademik Fakultas', 'Menolak Pas foto 3x4 Dhafin Rizqika Akhmad'),
(NOW() - INTERVAL 8 HOUR, 'Admin Akademik Fakultas', 'Menolak Laporan TA (PDF) Nadya Rahmawati');

DROP TEMPORARY TABLE IF EXISTS `_src`;
COMMIT;

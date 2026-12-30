<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
    if (!class_exists('Model') && is_file($root . '/core/Model.php')) {
        require_once $root . '/core/Model.php';
    }
    if (!class_exists('SecurityHelper') && is_file($root . '/helpers/SecurityHelper.php')) {
        require_once $root . '/helpers/SecurityHelper.php';
    }
    if (!class_exists('UploadHelper') && is_file($root . '/helpers/UploadHelper.php')) {
        require_once $root . '/helpers/UploadHelper.php';
    }
    if (!class_exists('DokumenAcuanModel') && is_file($root . '/models/DokumenAcuanModel.php')) {
        require_once $root . '/models/DokumenAcuanModel.php';
    }

    // 1. Widen klasifikasi_arsip.deskripsi so long PK.3/2018 descriptions (e.g. KU.04, 285 chars) fit intact
    $descStmt = $pdo->prepare(
        "SELECT LOWER(DATA_TYPE) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'klasifikasi_arsip' AND COLUMN_NAME = 'deskripsi'
         LIMIT 1"
    );
    $descStmt->execute();
    $descType = (string) ($descStmt->fetchColumn() ?: '');
    if (!in_array($descType, ['text', 'mediumtext', 'longtext'], true)) {
        $pdo->exec('ALTER TABLE `klasifikasi_arsip` MODIFY COLUMN `deskripsi` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL');
    }

    // 2. Extend keuangan_dokumen_acuan.modul ENUM to include 'master_klasifikasi'
    $enumStmt = $pdo->prepare(
        "SELECT LOWER(COLUMN_TYPE) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'keuangan_dokumen_acuan' AND COLUMN_NAME = 'modul'
         LIMIT 1"
    );
    $enumStmt->execute();
    $colType = (string) ($enumStmt->fetchColumn() ?: '');
    if ($colType !== '' && !str_contains($colType, "'master_klasifikasi'")) {
        $pdo->exec(
            "ALTER TABLE `keuangan_dokumen_acuan`
             MODIFY COLUMN `modul` ENUM('master_sbu','master_mak','master_jra','master_klasifikasi') NOT NULL"
        );
    }

    // 3. Official 313 classification codes from Perka BNPP Nomor PK.3 Tahun 2018 (18 pokok + 73 sub + 222 sub-sub)
    // Generated programmatically from verified extraction JSON; tuple format: [kode, nama, deskripsi]
    $entries = [
        // --- FASILITATIF: PR (Perencanaan) ---
        ['PR', 'Perencanaan', 'FUNGSI FASILITATIF'],
        ['PR.01', 'Rencana dan Program', 'Rencana dan Program - Jangka Panjang, Jangka Menengah, Jangka Pendek, Rencana Kerja Anggaran'],
        ['PR.01.01', 'Rencana dan Program Jangka Panjang', 'Pengumpulan data, pengolahan sampai penetapan rencana jangka panjang, antara lain Master Plan (Rencana Induk).'],
        ['PR.01.02', 'Rencana dan Program Jangka Menengah', 'Pengumpulan data, pengolahan sampai penetapan rencana jangka menengah, antara lain Rencana Stratejik dan Indikator Kinerja Utama (IKU).'],
        ['PR.01.03', 'Rencana dan Program Jangka Pendek', 'Pengumpulan data, pengolahan sampai penetapan rencana jangka pendek, antara lain Rencana Kinerja Tahunan (RKT) dan Penetapan Kinerja (PK).'],
        ['PR.01.04', 'Rencana Kerja Anggaran', 'RASKIP, RKA-K/L, penelaahan RKA-K/L, materi penyampaian Nota Keuangan, materi pembahasan RAPBN Basarnas, dan pembahasan RAPBN oleh Komisi DPR RI.'],
        ['PR.02', 'Evaluasi dan Pelaporan', 'Evaluasi dan Pelaporan - Evaluasi Program dan Evaluasi Kinerja LPNK/Unit Kerja'],
        ['PR.02.01', 'Evaluasi Program LPNK/Unit Kerja', 'Monitoring, evaluasi, penyiapan, dan penyusunan laporan rencana, program, dan anggaran, antara lain Laporan Bulanan, Triwulan, Tahunan, dan Pakta Integritas.'],
        ['PR.02.02', 'Evaluasi Kinerja LPNK/Unit Kerja', 'Evaluasi kinerja LPNK/unit kerja, antara lain LAKIP, Rencana Aksi, Pemantauan Rencana Aksi, Capaian Kinerja, Laporan Monitoring, dan Laporan Insidentil.'],
        // --- FASILITATIF: KS (Kerja Sama) ---
        ['KS', 'Kerja Sama', 'FUNGSI FASILITATIF'],
        ['KS.01', 'Kerja Sama Dalam Negeri', 'Kerja Sama Dalam Negeri - Instansi Pemerintah, Pendidikan/PT, Ormas, Media Massa, DPR-RI'],
        ['KS.01.01', 'Instansi Pemerintah', 'Koordinasi dan kerja sama dengan Kementerian, LPNK, BUMN, dan Pemerintah Daerah.'],
        ['KS.01.02', 'Lembaga Pendidikan dan Perguruan Tinggi', 'Koordinasi dan kerja sama dengan lembaga pendidikan dan perguruan tinggi.'],
        ['KS.01.03', 'Organisasi Kemasyarakatan', 'Koordinasi dan kerja sama dengan organisasi kemasyarakatan.'],
        ['KS.01.04', 'Media Massa', 'Koordinasi dan kerja sama dengan media massa.'],
        ['KS.01.05', 'Dengar Pendapat/Hearing DPR-RI', 'Koordinasi dan kerja sama DPR-RI meliputi dengar pendapat/hearing dan Nota Jawaban DPR RI.'],
        ['KS.02', 'Kerja Sama Luar Negeri', 'Kerja Sama Luar Negeri - Bilateral, Regional, Multilateral, Badan PBB dan Non-PBB'],
        ['KS.02.01', 'Hubungan Kerja Sama Bilateral', 'Penjajakan, penelaahan, tindak lanjut, pengembangan, pembinaan sampai pelaporan kerja sama bilateral.'],
        ['KS.02.02', 'Hubungan Kerja Sama Regional', 'Penjajakan, penelaahan, tindak lanjut, pengembangan, pembinaan sampai pelaporan kerja sama regional.'],
        ['KS.02.03', 'Hubungan Kerja Sama Multilateral', 'Penjajakan, penelaahan, tindak lanjut, pengembangan, pembinaan sampai pelaporan kerja sama multilateral.'],
        ['KS.02.04', 'Hubungan Kerja Sama dengan Badan-Badan Perserikatan Bangsa-Bangsa (PBB) dan nonPBB', 'Penjajakan, penelaahan, tindak lanjut, pengembangan, pembinaan sampai pelaporan kerja sama dengan badan-badan PBB maupun internasional non-PBB.'],
        ['KS.03', 'Bantuan Teknis', 'Bantuan Teknis - Bantuan Keuangan, Tenaga Ahli, Bea Siswa'],
        ['KS.03.01', 'Bantuan Keuangan', 'Pinjaman atau hibah luar negeri dari penjajakan hingga laporan, termasuk blue book, grey book, MoU, dan dokumen loan agreement.'],
        ['KS.03.02', 'Bantuan Tenaga Ahli', 'Penjajakan, penerimaan/penempatan, perpanjangan, evaluasi, dan laporan bantuan tenaga ahli.'],
        ['KS.03.03', 'Bantuan Bea Siswa', 'Bantuan beasiswa dari/ke luar negeri meliputi penjajakan, penerimaan/pemberian, evaluasi, dan laporan.'],
        ['KS.04', 'Pelaksanaan Konvensi dan Perjanjian Internasional', 'Pelaksanaan Konvensi dan Perjanjian Internasional - Monitoring, Pembahasan, Tindak Lanjut'],
        ['KS.04.01', 'Monitoring Pelaksanaan Konvensi dan Perjanjian Internasional', 'Monitoring pelaksanaan konvensi dan perjanjian internasional mulai persiapan/perencanaan sampai pelaporan.'],
        ['KS.04.02', 'Pembahasan Konvensi dan Perjanjian Internasional', 'Pembahasan konvensi dan perjanjian internasional mulai persiapan/perencanaan sampai pelaporan.'],
        ['KS.04.03', 'Tindak Lanjut Pelaksanaan Konvensi dan Perjanjian Internasional', 'Tindak lanjut pelaksanaan konvensi dan perjanjian internasional sejak persiapan/perencanaan sampai pelaporan.'],
        ['KS.05', 'Kunjungan Misi Luar Negeri/Perwakilan Asing', 'Kunjungan Misi Luar Negeri/Perwakilan Asing - Penerimaan Kunjungan, Penyediaan Bahan Informasi'],
        ['KS.05.01', 'Penerimaan Kunjungan Misi/Perwakilan Asing', 'Penerimaan kunjungan misi/perwakilan asing mulai persiapan/perencanaan sampai pelaporan.'],
        ['KS.05.02', 'Penyediaan Bahan Informasi', 'Penyediaan bahan informasi kunjungan misi/perwakilan asing.'],
        ['KS.06', 'Pertemuan Ilmiah', 'Kongres, konferensi, seminar, dan/atau lokakarya atas bantuan/kerja sama luar negeri di dalam/luar negeri dari perencanaan sampai laporan ilmiah.'],
        // --- FASILITATIF: KU (Keuangan) ---
        ['KU', 'Keuangan', 'FUNGSI FASILITATIF'],
        ['KU.01', 'Pelaksanaan Anggaran', 'Pelaksanaan Anggaran - Penyusunan Anggaran, Pendapatan, Belanja, Penatausahaan Belanja'],
        ['KU.01.01', 'Penyusunan Anggaran', 'Pagu indikatif/sementara, pagu definitif, RKA, DIPA, POK, revisi anggaran, serta ketentuan penatausahaan dan pertanggungjawaban anggaran.'],
        ['KU.01.02', 'Pendapatan', 'SSP, SSBP, Target PNBP, SSPB, piutang negara, surat tagihan, dan sewa BMN.'],
        ['KU.01.03', 'Belanja', 'Pelaksanaan belanja gaji, tunjangan, barang pakai habis, perjalanan dinas, dan barang inventaris (peralatan kantor, tanah/bangunan, kendaraan, software, instalasi/jaringan, peralatan SAR).'],
        ['KU.01.04', 'Penatausahaan Belanja', 'Dokumen belanja & pendukung (uang muka, invoice, kwitansi, faktur pajak, BAP/BAST, SPP/SPM/SP2D), pembukuan bendahara (BKU, BKP, rekening koran), daftar gaji, iuran internasional, PMN, hutang negara, arus kas (LRA/ADK, LKKA), dan data rekening BUN.'],
        ['KU.02', 'Bantuan Keuangan/Pinjaman Luar Negeri', 'Alokasi/relokasi dana luar negeri, aplikasi penarikan BLN, Payment Advice, SP2D/SPM BLN, Replenishment (NOL, WA, SE), staff appraisal report, progress/monthly/quarterly/annual report, dan posisi hutang negara.'],
        ['KU.03', 'Pengelola APBN/Dana Pinjaman/Hibah Luar Negeri (PHLN)', 'Keputusan Kepala Badan tentang penetapan KPA, KPB, PPK, Pejabat Pembuat Daftar Gaji, PPSPM, bendahara penerimaan/pengeluaran, dan pengelola barang.'],
        ['KU.04', 'Sistem Akuntansi Instansi (SAI)', 'SAK dan SIMAK-BMN meliputi manual SAI, SAIBA/SIMAK/Persediaan/SAKTI/SPAN/e-Rekon/SIMFONI, BAR, dokumen sumber (DT, PK, PN, DS, BJ, STS, SSBP, Giro 5/8, SP2D, SPDR, SSP, SSPB), Listing, Laporan Keuangan Semester/Tahunan (LRA, LO, LPE, Neraca, CaLK, BMN), dan Laporan Realisasi Triwulan.'],
        ['KU.05', 'Pertanggungjawaban Keuangan Negara', 'LHP BPK-RI, hasil pengawasan/pemeriksaan BPKP dan internal, tindak lanjut/tanggapan LHP, serta penyelesaian TP dan TGR.'],
        // --- FASILITATIF: PL (Perlengkapan) ---
        ['PL', 'Perlengkapan', 'FUNGSI FASILITATIF'],
        ['PL.01', 'Barang Milik Negara (BMN)', 'Barang Milik Negara (BMN) - Rencana Kebutuhan, Data, Inventarisasi, Penghapusan, Penetapan, Pengamanan'],
        ['PL.01.01', 'Rencana Kebutuhan', 'Rencana kebutuhan BMN berupa tanah, gedung/bangunan, peralatan dan mesin, persediaan, sarana komunikasi/informasi, software, prasarana fisik, dan sarana penelitian.'],
        ['PL.01.02', 'Data BMN', 'Pengumpulan dan pengklasifikasian data serta stock opname BMN.'],
        ['PL.01.03', 'Inventarisasi BMN', 'Inventarisasi seluruh kategori BMN (tanah, gedung/bangunan, peralatan/mesin, persediaan, sarana komunikasi/informasi, software, prasarana fisik, sarana penelitian).'],
        ['PL.01.04', 'Penghapusan BMN', 'Penghapusan seluruh kategori BMN.'],
        ['PL.01.05', 'Penetapan BMN', 'Penetapan penggunaan seluruh kategori BMN.'],
        ['PL.01.06', 'Pengamanan BMN', 'Penyimpanan, pengamanan, penyerahan, dan pendistribusian BMN di lingkungan Basarnas.'],
        ['PL.02', 'Kerumahtanggaan', 'Pengelolaan urusan perlengkapan, rumah tangga, dan kesehatan pegawai: keamanan/ketertiban, klinik kesehatan, tagihan listrik/telepon/air, sanitasi, dan ruangan.'],
        ['PL.03', 'Pemeliharaan', 'Pemeliharaan BMN dan perlengkapan rumah tangga: gedung/bangunan, kendaraan dinas, halaman/taman, dan jaringan listrik/air/telepon.'],
        ['PL.04', 'Pengadaan Barang/Jasa', 'Pembinaan, pelaksanaan, dan pengelolaan sistem informasi sampai evaluasi pengadaan barang dan jasa di Basarnas.'],
        ['PL.04.01', 'Pembinaan Pengadaan Barang/Jasa', 'Pengembangan kelembagaan, pelayanan hukum personil PBJ, bimbingan/pelatihan SDM, konsultasi/pendampingan, layanan informasi, serta pemantauan dan evaluasi PBJ.'],
        ['PL.04.02', 'Persiapan Pengadaan Barang/Jasa', 'Strategi pengadaan, inventarisasi paket, riset pasar, RUP, KAK, penyusunan/penetapan HPS, dan penyusunan dokumen pengadaan.'],
        ['PL.04.03', 'Pelaksanaan Pengadaan Barang/Jasa', 'Proses pengadaan dari pengumuman hingga penetapan pemenang untuk barang persediaan, perlengkapan kantor, tanah/bangunan, kendaraan, instalasi/jaringan, dan peralatan SAR.'],
        ['PL.04.04', 'Sistem Informasi Pengadaan Barang/Jasa', 'Registrasi/verifikasi akun, pengembangan sistem informasi, SIRUP, e-Monev, e-Katalog, dan SIKAP.'],
        ['PL.04.05', 'LPSE', 'Sistem teknis LPSE meliputi pengajuan pembuatan akun, pakta integritas admin, perubahan jadwal lelang, laporan admin sistem, serta upgrade dan perbaikan sistem.'],
        // --- FASILITATIF: ADM (Administrasi) ---
        ['ADM', 'Administrasi', 'FUNGSI FASILITATIF'],
        ['ADM.01', 'Kearsipan', 'Kearsipan - Sistem, Pengelolaan, Pengembangan, Sosialisasi, Bimbingan, Supervisi, Audit'],
        ['ADM.01.01', 'Sistem Kearsipan', 'Penyusunan sampai dengan penetapan sistem kearsipan.'],
        ['ADM.01.02', 'Pengelolaan Kearsipan', 'Ketatalaksanaan, pengolahan, penyimpanan, analisa nilai guna, pemindahan, penyerahan, pemusnahan, perawatan/konservasi, pelacakan arsip, dan penyelamatan arsip vital.'],
        ['ADM.01.03', 'Pengembangan Kearsipan', 'Pengembangan SDM dan teknologi kearsipan mulai pelaksanaan kegiatan sampai pelaporan.'],
        ['ADM.01.04', 'Sosialisasi Kearsipan', 'Sosialisasi dan pembinaan kearsipan mulai pelaksanaan kegiatan sampai pelaporan.'],
        ['ADM.01.05', 'Bimbingan Kearsipan', 'Bimbingan dan penyuluhan kearsipan mulai pelaksanaan kegiatan sampai pelaporan.'],
        ['ADM.01.06', 'Supervisi Kearsipan', 'Supervisi dan monitoring penyelenggaraan kearsipan mulai pelaksanaan kegiatan sampai pelaporan.'],
        ['ADM.01.07', 'Audit Kearsipan', 'Audit penyelenggaraan kearsipan mulai perencanaan, pelaksanaan kegiatan sampai pelaporan.'],
        ['ADM.02', 'Persuratan', 'Urusan naskah dinas: pemberitahuan pindah kantor, penambahan nomor telepon, alamat pejabat, spesimen tanda tangan pejabat, cap dinas, penomoran, pengiriman, dan ekspedisi.'],
        // --- FASILITATIF: HM (Humas) ---
        ['HM', 'Humas', 'FUNGSI FASILITATIF'],
        ['HM.01', 'Publikasi dan Dokumentasi', 'Publikasi dan Dokumentasi - Publikasi, Dokumentasi, Pameran, Layanan Informasi dan Pengaduan Masyarakat'],
        ['HM.01.01', 'Publikasi', 'Penyebarluasan informasi melalui media elektronik, media cetak, naskah berita, monitoring media, media sosial, poster, buletin, leaflet, booklet, brosur, dan kliping.'],
        ['HM.01.02', 'Dokumentasi', 'Pengumpulan, pengolahan, dan penyajian dokumentasi kegiatan dinas pimpinan dan kedinasan dalam media kertas, foto, video, rekaman suara, multimedia, serta tukar-menukar dokumentasi.'],
        ['HM.01.03', 'Pameran', 'Kegiatan pameran mulai dari persiapan sampai evaluasi dan laporan.'],
        ['HM.01.04', 'Layanan Informasi dan Pengaduan Masyarakat', 'Kegiatan layanan informasi publik dan pengaduan masyarakat.'],
        ['HM.02', 'Hubungan Media', 'Kegiatan kehumasan dalam/luar negeri, antara lain Bakohumas, konsultasi, stakeholder, dan konferensi pers.'],
        ['HM.03', 'Protokol', 'Kegiatan protokoler pimpinan: kunjungan kerja, penerimaan tamu, rapat pimpinan, upacara dan pelantikan, agenda pimpinan, serta konsumsi dan akomodasi.'],
        // --- FASILITATIF: HK (Hukum) ---
        ['HK', 'Hukum', 'FUNGSI FASILITATIF'],
        ['HK.01', 'Perundang-undangan', 'Perundang-undangan - Produk Lembaga Tertinggi Negara sampai Peraturan Daerah'],
        ['HK.01.01', 'Produk Lembaga Tertinggi Negara', 'Surat pemrakarsa, naskah akademik, rancangan awal sampai akhir, telaah hukum, penetapan, pengundangan sampai salinan produk lembaga tinggi negara.'],
        ['HK.01.02', 'Undang-Undang/Peraturan Pemerintah Pengganti Undang-Undang', 'Proses penyusunan sampai pengundangan dan salinan UU/Perppu.'],
        ['HK.01.03', 'Peraturan Pemerintah', 'Proses penyusunan sampai pengundangan dan salinan Peraturan Pemerintah.'],
        ['HK.01.04', 'Peraturan Presiden', 'Proses penyusunan sampai pengundangan dan salinan Peraturan Presiden.'],
        ['HK.01.05', 'Keputusan Presiden', 'Proses penyusunan sampai pengundangan dan salinan Keputusan Presiden.'],
        ['HK.01.06', 'Instruksi Presiden', 'Proses penyusunan sampai pengundangan dan salinan Instruksi Presiden.'],
        ['HK.01.07', 'Peraturan/Keputusan/Instruksi/Edaran Menteri/Kepala LPNK', 'Proses penyusunan sampai pengundangan dan salinan produk hukum Menteri/Kepala LPNK.'],
        ['HK.01.08', 'Peraturan Pemerintah Daerah', 'Proses penyusunan sampai pengundangan dan salinan Peraturan Pemerintah Daerah.'],
        ['HK.02', 'Perundang-Undangan Badan Nasional Pencarian dan Pertolongan', 'Perundang-Undangan Basarnas - Peraturan, Keputusan, Instruksi/SE Kepala Badan sampai KPA'],
        ['HK.02.01', 'Peraturan Kepala Badan', 'Surat pemrakarsa, naskah akademik, rancangan awal sampai akhir, telaah hukum, penetapan, pengundangan sampai salinan Peraturan Kepala Badan.'],
        ['HK.02.02', 'Keputusan Kepala Badan', 'Proses penyusunan sampai penetapan, pengundangan, dan salinan Keputusan Kepala Badan.'],
        ['HK.02.03', 'Instruksi/Surat Edaran Kepala Badan', 'Proses penyusunan sampai penetapan, pengundangan, dan salinan Instruksi/Surat Edaran Kepala Badan.'],
        ['HK.02.04', 'Keputusan Pejabat Pimpinan Tinggi Madya', 'Proses penyusunan sampai penetapan, pengundangan, dan salinan Keputusan Pejabat Pimpinan Tinggi Madya.'],
        ['HK.02.05', 'Instruksi/Surat Edaran Setingkat Pejabat Pimpinan Tinggi Madya', 'Proses penyusunan sampai penetapan Instruksi/Surat Edaran setingkat Pejabat Pimpinan Tinggi Madya.'],
        ['HK.02.06', 'Peraturan/Keputusan Pejabat Setingkat Pejabat Pimpinan Tinggi Pratama', 'Proses penyusunan sampai penetapan Peraturan/Keputusan setingkat Pejabat Pimpinan Tinggi Pratama.'],
        ['HK.02.07', 'Instruksi/Surat Edaran Pejabat Setingkat Pejabat Pimpinan Tinggi Pratama', 'Proses penyusunan sampai penetapan Instruksi/Surat Edaran setingkat Pejabat Pimpinan Tinggi Pratama.'],
        ['HK.02.08', 'Peraturan/Keputusan Kepala Kantor Pencarian dan Pertolongan/Kepala Balai Diklat', 'Proses penyusunan sampai penetapan Peraturan/Keputusan Kepala Kantor SAR/Kepala Balai Diklat.'],
        ['HK.02.09', 'Peraturan/Keputusan Kuasa Pengguna Anggaran', 'Proses penyusunan sampai penetapan Peraturan/Keputusan Kuasa Pengguna Anggaran (KPA).'],
        ['HK.03', 'Nota Kesepahaman/MoU/Perjanjian Kerja Sama', 'Nota Kesepahaman/MoU, Kontrak, Perjanjian Kerja Sama, dan Letter of Intent (LoI) dalam maupun luar negeri.'],
        ['HK.04', 'Pidana', 'Pidana - Kejahatan dan Pelanggaran'],
        ['HK.04.01', 'Pidana Masalah Kejahatan', 'Kejahatan keamanan negara, pemalsuan surat/uang, penghinaan, penganiayaan, pencurian, penggelapan, dan penipuan/pemerasan/pengancaman.'],
        ['HK.04.02', 'Pidana Masalah Pelanggaran', 'Pelanggaran keselamatan umum, ketertiban umum, kesusilaan, asal usul dan perkawinan, serta pelanggaran jabatan.'],
        ['HK.05', 'Perdata', 'Perdata - Orang, Kebendaan, Perikatan, Pembuktian, Peradilan Administrasi Negara/TUN'],
        ['HK.05.01', 'Perdata Masalah Orang', 'Tempat tinggal/domisili, perwalian, akta catatan sipil, dan perkawinan.'],
        ['HK.05.02', 'Perdata Masalah Kebendaan', 'Bezit dan hak terkait, hak milik, hak numpang karang, hak usaha, hipotik, dan surat gadai.'],
        ['HK.05.03', 'Perdata Masalah Perikatan', 'Kontrak, jual-beli, sewa-menyewa, pemberian kuasa, dan hibah.'],
        ['HK.05.04', 'Perdata Masalah Pembuktian', 'Bukti kepemilikan dan surat keterangan.'],
        ['HK.05.05', 'Peradilan Administrasi Negara/Tata Usaha Negara (TUN)', 'Somasi, keputusan PTUN, keputusan PTTUN, dan Mahkamah Agung (MA).'],
        ['HK.06', 'Dokumentasi dan Informasi Hukum', 'Dokumentasi dan Informasi Hukum - Perundang-undangan dan Produk Hukum Basarnas'],
        ['HK.06.01', 'Dokumentasi Perundang-undangan', 'Dokumentasi produk lembaga tinggi negara, UU/Perppu, PP, Perpres, Keppres, Inpres, produk Menteri/Kepala LPNK, dan Perda.'],
        ['HK.06.02', 'Dokumentasi Produk Hukum Badan Nasional Pencarian dan Pertolongan', 'Dokumentasi Peraturan/Keputusan/Instruksi/SE Kepala Badan, Pejabat Pimpinan Tinggi Madya/Pratama, Kepala Kantor/Balai Diklat, dan KPA.'],
        ['HK.07', 'Bantuan Hukum', 'Bantuan Hukum - Pengadilan Agama, Pidana, Perdata, Penelaahan Hukum'],
        ['HK.07.01', 'Pengadilan Agama', 'Bantuan hukum kepada pegawai Basarnas dalam kasus yang berkaitan dengan Pengadilan Agama.'],
        ['HK.07.02', 'Kasus Hukum Pidana', 'Bantuan hukum pegawai Basarnas dalam kasus pidana terkait tugas dan kewajiban pelaksanaan program termasuk penelaahan hukum.'],
        ['HK.07.03', 'Kasus Hukum Perdata', 'Bantuan hukum pegawai Basarnas dalam kasus perdata terkait tugas dan kewajiban pelaksanaan program termasuk penelaahan hukum.'],
        ['HK.07.04', 'Penelahaan Hukum', 'Aspek hukum dalam pembuatan surat keputusan, kontrak perjanjian, serta peraturan perundang-undangan.'],
        ['HK.08', 'Kekayaan Intelektual', 'Kekayaan Intelektual - Hak Cipta, Paten, Desain Industri, Rahasia Dagang, Merk, Desain Tata Letak'],
        ['HK.08.01', 'Hak Cipta', 'Naskah dinas terkait Hak Cipta.'],
        ['HK.08.02', 'Hak Paten', 'Naskah dinas terkait Hak Paten.'],
        ['HK.08.03', 'Hak Desain Industri', 'Naskah dinas terkait Hak Desain Industri.'],
        ['HK.08.04', 'Hak Rahasia Dagang', 'Naskah dinas terkait Hak Rahasia Dagang.'],
        ['HK.08.05', 'Hak Merk', 'Naskah dinas terkait Hak Merk.'],
        ['HK.08.06', 'Desain Tata Letak', 'Naskah dinas terkait Desain Tata Letak.'],
        // --- FASILITATIF: KP (Kepegawaian) ---
        ['KP', 'Kepegawaian', 'FUNGSI FASILITATIF'],
        ['KP.01', 'Perencanaan Pegawai', 'Perencanaan Pegawai - Formasi, Pengadaan, Pengangkatan CPNS/PNS/Honorer'],
        ['KP.01.01', 'Formasi', 'Usulan kebutuhan pegawai, permintaan formasi ke KemenPAN-RB dan BKN, persetujuan, penetapan formasi, dan formasi khusus.'],
        ['KP.01.02', 'Pengadaan Pegawai', 'Pengumuman, seleksi administrasi, pemanggilan peserta tes, SKD, SKB, penetapan kelulusan, dan berkas lamaran tidak diterima.'],
        ['KP.01.03', 'Pengangkatan Calon Pegawai Negeri Sipil (CPNS), Pegawai Negeri Sipil (PNS) dan Tenaga Honorer', 'Pemeriksaan kesehatan hingga pengangkatan: nota usul pengangkatan, SK CPNS/PNS/Tenaga Honorer, dan Berita Acara Sumpah PNS.'],
        ['KP.02', 'Pengembangan Pegawai', 'Pengembangan Pegawai - Kompetensi SDM, Pembinaan Mental, Ujian Dinas, Ijin Belajar, Penyesuaian Ijazah, Kursus/Magang'],
        ['KP.02.01', 'Kompetensi Sumber Daya Manusia', 'Perencanaan (Talent Mapping), pelaksanaan assessment pegawai, pelaporan, serta evaluasi pengembangan kompetensi.'],
        ['KP.02.02', 'Pembinaan Mental', 'Pembinaan mental termasuk kerohanian, konsultasi psikologi, dan terapi.'],
        ['KP.02.03', 'Ujian Dinas', 'Perencanaan, pelaksanaan, monitoring, dan evaluasi kegiatan ujian dinas.'],
        ['KP.02.04', 'Ijin Belajar', 'Permohonan Ijin Belajar dan penetapan Surat Ijin Belajar.'],
        ['KP.02.05', 'Penyesuaian Ijazah', 'Pelaksanaan ujian penyesuaian ijazah, pengajuan penyesuaian ijazah ke BKN, dan penetapan Pencantuman Gelar.'],
        ['KP.02.06', 'Kursus/Magang', 'Perencanaan, pendataan peserta, pelaksanaan, evaluasi, dan penerbitan surat keterangan kursus/magang.'],
        ['KP.03', 'Mutasi Pegawai', 'Mutasi Pegawai - Alih Tugas, Keluarga, KGB, Masa Kerja, Kenaikan Pangkat/Jabatan, Pengangkatan/Pemberhentian Jabatan'],
        ['KP.03.01', 'Alih Tugas', 'Mutasi antar instansi, mutasi unit kerja, mutasi jabatan, diperbantukan, ditugaskan, dipekerjakan, dan alih status kepegawaian.'],
        ['KP.03.02', 'Mutasi Keluarga', 'Surat ijin/penolakan pernikahan/perceraian, surat nikah/cerai, akta kelahiran anak, dan surat keterangan meninggal dunia.'],
        ['KP.03.03', 'Kenaikan Gaji Berkala', 'Pendataan sampai penetapan kenaikan gaji berkala.'],
        ['KP.03.04', 'Penyesuaian Masa Kerja', 'Perhitungan masa kerja untuk penyesuaian ruang gaji.'],
        ['KP.03.05', 'Kenaikan Pangkat/Golongan/Jabatan', 'Pendataan hingga penetapan kenaikan pangkat/golongan (termasuk input aplikasi BKN) serta penetapan kenaikan jabatan, SPMT, dan SPMJ.'],
        ['KP.03.06', 'Pengangkatan dan Pemberhentian Dalam Jabatan Struktural', 'Perencanaan, pengumuman, seleksi, penetapan pengangkatan/pemberhentian, berita acara, SPP, SPMT, dan SPMJ jabatan struktural.'],
        ['KP.03.07', 'Pengangkatan dan Pemberhentian Dalam Jabatan Fungsional', 'Penetapan dalam jabatan fungsional, berita acara sumpah, SPMT, dan SPMJ.'],
        ['KP.04', 'Penilaian dan Disiplin', 'Penilaian dan Disiplin - Prestasi Kerja, Angka Kredit, Disiplin, Keberatan Pegawai'],
        ['KP.04.01', 'Penilaian Prestasi Kerja Pegawai', 'Usul dan penetapan penilaian prestasi kerja pegawai.'],
        ['KP.04.02', 'Penetapan Angka Kredit', 'Usul, penilaian, dan penetapan angka kredit Jabatan Fungsional Tertentu.'],
        ['KP.04.03', 'Disiplin Pegawai', 'Daftar hadir, rekapitulasi daftar hadir, penggunaan seragam dinas, catatan pelanggaran, serta hukuman disiplin ringan, sedang, dan berat.'],
        ['KP.04.04', 'Penyelesaian Keberatan Pegawai', 'Usul dan penetapan penyelesaian keberatan pegawai.'],
        ['KP.05', 'Cuti', 'Cuti - Cuti Besar, Sakit/Bersalin/Tahunan, Alasan Penting, Diluar Tanggungan Negara'],
        ['KP.05.01', 'Cuti Besar', 'Usulan sampai penetapan cuti besar.'],
        ['KP.05.02', 'Cuti Sakit, Cuti Bersalin, Cuti Tahunan', 'Usulan sampai penetapan cuti sakit, cuti bersalin, dan cuti tahunan.'],
        ['KP.05.03', 'Cuti Alasan Penting', 'Usulan sampai penetapan cuti alasan penting.'],
        ['KP.05.04', 'Cuti Diluar Tanggungan Negara', 'Usul sampai penetapan cuti di luar tanggungan negara.'],
        ['KP.06', 'Administrasi Kepegawaian', 'Administrasi Kepegawaian - Identitas Pegawai, Data Kepegawaian, Pendelegasian Wewenang'],
        ['KP.06.01', 'Dokumentasi Identitas Pegawai', 'KARPEG, Karis/Karsu, Bukti Diri/NIP, keanggotaan organisasi profesi kedinasan, parpol/ormas/LSM, dan LP2P.'],
        ['KP.06.02', 'Data Kepegawaian', 'DUK, personal file/berkas perorangan pegawai, daftar nominatif pegawai, dan DRH.'],
        ['KP.06.03', 'Pendelegasian Wewenang', 'Surat Perintah Pelaksana Harian (Plh/PH) dan Surat Perintah Pelaksana Tugas (Plt).'],
        ['KP.07', 'Kesejahteraan Pegawai', 'Kesejahteraan Pegawai - Tunjangan, Asuransi, Penghargaan, Perumahan, Bansos, Angkutan, Konsumsi'],
        ['KP.07.01', 'Tunjangan Keluarga', 'Tunjangan keluarga dan penyesuaian tunjangan keluarga.'],
        ['KP.07.02', 'Tunjangan Kebutuhan Pokok', 'Pemberian kebutuhan pokok (misal beras, gula, terigu).'],
        ['KP.07.03', 'Tunjangan Jabatan', 'Tunjangan jabatan struktural dan fungsional dari pengusulan sampai penetapan.'],
        ['KP.07.04', 'Tunjangan Risiko Bahaya Penyelenggaraan Pencarian dan Pertolongan (TRT)', 'Pengusulan, penilaian, sampai penetapan Tunjangan Risiko Bahaya Penyelenggaraan Pencarian dan Pertolongan (TRT).'],
        ['KP.07.05', 'Tunjangan Kinerja', 'Pengusulan, penetapan, mutasi, hingga penghentian tunjangan kinerja.'],
        ['KP.07.06', 'Asuransi Kesehatan', 'BPJS Kesehatan, Taspen, pemeriksaan kesehatan pejabat/pegawai, dan donor darah.'],
        ['KP.07.07', 'Penghargaan', 'Pemberian penghargaan/piagam (Bintang, Satyalancana, dll.) dari usulan sampai penetapan dan penyerahan.'],
        ['KP.07.08', 'Perumahan', 'Perumahan pegawai, antara lain Bapetarum dan Taperum.'],
        ['KP.07.09', 'Bantuan Sosial', 'Bantuan/tunjangan bagi pegawai/keluarga terkena musibah maupun pihak lain serta khitanan massal/kegiatan sosial.'],
        ['KP.07.10', 'Angkutan Pegawai', 'Angkutan pegawai termasuk kendaraan evakuasi pegawai dan peminjaman kendaraan dinas untuk rekreasi/sosial.'],
        ['KP.07.11', 'Konsumsi', 'Pengadaan makan siang dan makanan tambahan (kudapan) pegawai dari pendanaan sampai pelaksanaan.'],
        ['KP.08', 'Pemberhentian Pegawai', 'Pemberhentian Pegawai - Dengan Hormat, Tidak Dengan Hormat, Tewas, Meninggal Dunia'],
        ['KP.08.01', 'Dengan Hormat', 'Pemberhentian dengan hormat (APS/bukan APS, dengan/tanpa hak pensiun) sampai SK pensiun termasuk pensiun duda/janda/anak dan Taspen.'],
        ['KP.08.02', 'Tidak Dengan Hormat', 'Pengajuan, proses pemberhentian, sampai dikeluarkannya SK pemberhentian tidak dengan hormat.'],
        ['KP.08.03', 'Pemberhentian Dan Penetapan Pensiun Pegawai/Janda/Duda/PNS Yang Tewas', 'Pemberhentian dan penetapan pensiun pegawai/janda/duda/PNS yang tewas.'],
        ['KP.08.04', 'Meninggal Dunia', 'Pemberhentian sebagai PNS karena meninggal dunia dari pengajuan/pemberitahuan sampai SK.'],
        ['KP.09', 'Organisasi Non Kedinasan', 'Organisasi Non Kedinasan - KORPRI, Dharma Wanita, Koperasi'],
        ['KP.09.01', 'KORPRI', 'Kegiatan organisasi KORPRI Basarnas.'],
        ['KP.09.02', 'Dharma Wanita', 'Kegiatan organisasi Dharma Wanita Basarnas.'],
        ['KP.09.03', 'Koperasi', 'Kegiatan koperasi Basarnas.'],
        // --- FASILITATIF: DL (Pendidikan dan Pelatihan) ---
        ['DL', 'Pendidikan dan Pelatihan', 'FUNGSI FASILITATIF'],
        ['DL.01', 'Pelatihan', 'Pelatihan - Pra Jabatan, Penjenjangan Struktural, Penjenjangan Fungsional, Bimbingan Teknis'],
        ['DL.01.01', 'Pra Jabatan', 'Persiapan, pelaksanaan, dan evaluasi pelatihan Pra Jabatan.'],
        ['DL.01.02', 'Penjenjangan Jabatan Struktural', 'Seleksi, pelaksanaan, dan evaluasi Diklatpim Tingkat I, II, III, dan IV.'],
        ['DL.01.03', 'Penjenjangan Jabatan Fungsional', 'Pendidikan, pelatihan, dan uji kompetensi peningkatan jenjang jabatan fungsional.'],
        ['DL.01.04', 'Bimbingan Teknis', 'Penawaran, peserta, penyelenggaraan, pelaporan, dan evaluasi bimbingan teknis.'],
        ['DL.02', 'Kebutuhan Diklat', 'Kebutuhan Diklat - Analisa Diklat, Kurikulum dan Silabus, Pengembangan, Evaluasi Diklat'],
        ['DL.02.01', 'Analisa Diklat', 'Analisa kebutuhan jenis diklat SDM baik diklat substantif maupun fasilitatif.'],
        ['DL.02.02', 'Kurikulum dan Silabus', 'Penyusunan kurikulum dan silabus diklat mulai pembahasan sampai penetapan.'],
        ['DL.02.03', 'Pengembangan', 'Pengembangan pendidikan dan pelatihan sumber daya manusia.'],
        ['DL.02.04', 'Evaluasi Diklat', 'Evaluasi pasca diklat mulai persiapan sampai pelaksanaan.'],
        ['DL.03', 'Penyelenggaraan Diklat', 'Penyelenggaraan Diklat - Diklat Substantif dan Diklat Fasilitatif'],
        ['DL.03.01', 'Diklat Substantif', 'Perencanaan, pelaksanaan, dan pelaporan diklat substantif (peserta, SK tim penyelenggara/pengajar, sarpras, jadwal, panduan, bahan ajar, daftar hadir, evaluasi, STTPL, sambutan).'],
        ['DL.03.02', 'Diklat Fasilitatif', 'Perencanaan, pelaksanaan, dan pelaporan diklat fasilitatif (peserta, SK tim penyelenggara/pengajar, jadwal, panduan, bahan ajar, daftar hadir, evaluasi, STTPL, sambutan).'],
        ['DL.04', 'Pendidikan', 'Pendidikan - Diploma, Sarjana, Pasca Sarjana, Doktor'],
        ['DL.04.01', 'Program Diploma', 'Perencanaan, pelaksanaan, pelaporan, dan evaluasi pendidikan program Diploma (beasiswa/ikatan dinas/penawaran).'],
        ['DL.04.02', 'Program Sarjana', 'Perencanaan, pelaksanaan, pelaporan, dan evaluasi pendidikan program Sarjana (beasiswa/ikatan dinas/penawaran).'],
        ['DL.04.03', 'Program Pasca Sarjana', 'Perencanaan, pelaksanaan, pelaporan, dan evaluasi pendidikan program Pasca Sarjana (beasiswa/ikatan dinas/penawaran).'],
        ['DL.04.04', 'Program Doktor', 'Perencanaan, pelaksanaan, pelaporan, dan evaluasi pendidikan program Doktor (beasiswa/ikatan dinas/penawaran).'],
        // --- FASILITATIF: OT (Organisasi dan Tata Laksana) ---
        ['OT', 'Organisasi dan Tata Laksana', 'FUNGSI FASILITATIF'],
        ['OT.01', 'Organisasi', 'Organisasi - Basarnas, UPT, Balai Diklat, Pos SAR, Unit Siaga SAR'],
        ['OT.01.01', 'Badan Nasional Pencarian dan Pertolongan', 'Pembentukan, perubahan, penyempurnaan, dan evaluasi organisasi Basarnas.'],
        ['OT.01.02', 'Unit Pelaksana Teknis (UPT)', 'Pembentukan, perubahan, penyempurnaan, dan evaluasi organisasi UPT (Kantor SAR dan Balai Diklat).'],
        ['OT.01.03', 'Balai Pendidikan dan Pelatihan', 'Pembentukan, perubahan, penyempurnaan, dan evaluasi organisasi Balai Pendidikan dan Pelatihan.'],
        ['OT.01.04', 'Pos Pencarian dan Pertolongan', 'Pembentukan, perubahan, penyempurnaan, dan evaluasi organisasi Pos SAR.'],
        ['OT.01.05', 'Unit Siaga Pencarian dan Pertolongan', 'Pembentukan, perubahan, penyempurnaan, dan evaluasi organisasi Unit Siaga SAR.'],
        ['OT.02', 'Analisis Jabatan', 'Penyusunan informasi jabatan, uraian tugas, dan persyaratan jabatan struktural (JPT, administrator, pengawas), fungsional, dan pelaksana.'],
        ['OT.03', 'Standar Kompetensi', 'Standar Kompetensi - Jabatan Struktural dan Jabatan Fungsional'],
        ['OT.03.01', 'Standar Kompetensi Jabatan Struktural', 'Standar kompetensi dan persyaratan jabatan struktural.'],
        ['OT.03.02', 'Standar Kompetensi Jabatan Fungsional', 'Standar kompetensi dan persyaratan jabatan fungsional.'],
        ['OT.04', 'Analisis Beban Kerja', 'Pengukuran beban kerja jabatan dan unit kerja serta pemetaan kekuatan pegawai di unit kerja.'],
        ['OT.05', 'Nomenklatur Jabatan', 'Perumusan, persiapan, pelaksanaan, monitoring, dan evaluasi nomenklatur jabatan (uraian tugas).'],
        ['OT.06', 'Tata Laksana', 'Tata Laksana - SOP, Proses Bisnis, Pembakuan Sarana Kerja'],
        ['OT.06.01', 'Standar Operasional Prosedur (SOP)', 'Penyusunan dan evaluasi pedoman mutu dan prosedur: SOP teknis, SOP administratif, dan sistem mekanisme kerja.'],
        ['OT.06.02', 'Proses Bisnis', 'Penyusunan, penyelarasan, dan evaluasi proses bisnis.'],
        ['OT.06.03', 'Pembakuan Sarana Kerja', 'Pembakuan sarana kerja meliputi logo/lambang Basarnas dan seragam kerja.'],
        ['OT.07', 'Reformasi Birokrasi', 'Perumusan, persiapan, pelaksanaan, monitoring, dan evaluasi reformasi birokrasi di lingkungan Basarnas.'],
        ['OT.08', 'Evaluasi Jabatan', 'Evaluasi jabatan struktural, jabatan fungsional tertentu, dan jabatan fungsional umum di Basarnas.'],
        // --- FASILITATIF: PS (Pengawasan) ---
        ['PS', 'Pengawasan', 'FUNGSI FASILITATIF'],
        ['PS.01', 'Kebijakan Pengawasan', 'Kebijakan Pengawasan - Perencanaan, Kerjasama, Laporan Hasil Pengawasan'],
        ['PS.01.01', 'Perencanaan Pengawasan', 'Penyusunan, penetapan, sampai pemantauan rencana dan program pengawasan.'],
        ['PS.01.02', 'Kerjasama Pengawasan', 'Penyusunan sampai penetapan kerja sama pengawasan.'],
        ['PS.01.03', 'Laporan Hasil Pengawasan', 'Ikhtisar Laporan Hasil Pengawasan APIP semesteran/tahunan (KemenPAN-RB, BPKP, UKP4) serta tanggapan atas LHP BPK-RI.'],
        ['PS.02', 'Audit', 'Audit - Kinerja, Keuangan, Tujuan Tertentu, BMN, Reviu, Evaluasi, Pendampingan/Konseling'],
        ['PS.02.01', 'Audit Kinerja', 'Rencana kegiatan, surat-menyurat, penugasan, pelaksanaan, sampai laporan hasil audit kinerja.'],
        ['PS.02.02', 'Audit Keuangan', 'Rencana kegiatan, surat-menyurat, penugasan, pelaksanaan, sampai laporan hasil audit keuangan.'],
        ['PS.02.03', 'Audit Dengan Tujuan Tertentu', 'Pemeriksaan dengan tujuan tertentu, pemeriksaan khusus, gratifikasi, dan benturan kepentingan dari rencana sampai laporan.'],
        ['PS.02.04', 'Audit BMN', 'Audit BMN dan hibah dari rencana, penugasan, pelaksanaan, sampai laporan hasil audit.'],
        ['PS.02.05', 'Reviu', 'Rencana kegiatan, surat-menyurat, penugasan, pelaksanaan, sampai laporan hasil reviu.'],
        ['PS.02.06', 'Evaluasi', 'Rencana kegiatan, surat-menyurat, penugasan, pelaksanaan, sampai laporan hasil evaluasi.'],
        ['PS.02.07', 'Pendampingan/Konseling', 'Rencana kegiatan, surat-menyurat, penugasan, pelaksanaan, sampai laporan hasil pendampingan.'],
        ['PS.03', 'Pemantauan Tindaklanjut', 'Pemantauan Tindaklanjut - Eksternal, Pengawasan APIP, Sistem Informasi Pengawasan'],
        ['PS.03.01', 'Tindaklanjut Eksternal', 'Pemantauan tindak lanjut LHP BPK-RI atau LHP lainnya sampai pelaporan.'],
        ['PS.03.02', 'Tindaklanjut Pengawasan APIP', 'Pemantauan tindak lanjut Laporan Hasil Pengawasan APIP sampai pelaporan.'],
        ['PS.03.03', 'Sistem Informasi Pengawasan', 'Perencanaan, pelaksanaan, pengembangan, sampai pelaporan sistem informasi pengawasan APIP.'],
        ['PS.04', 'Pengawasan Melekat', 'Pengawasan Melekat - Pengaduan APIP, Whistle Blowing System (WBS), Pengendalian Gratifikasi'],
        ['PS.04.01', 'Pengaduan APIP', 'Pengaduan masyarakat maupun pegawai perihal kode etik APIP Basarnas.'],
        ['PS.04.02', 'Whistle Blowing System (WBS)', 'Pengaduan internal/eksternal terkait unsur pidana, perlindungan pelapor, dan kegiatan WBS lainnya.'],
        ['PS.04.03', 'Pengendalian Gratifikasi', 'Pelaporan gratifikasi dari pegawai Basarnas.'],
        ['PS.05', 'Sistem Pengendalian Intern', 'Sistem Pengendalian Intern - Pembinaan Anti Korupsi, Penguatan Pengawasan, Pembinaan Reformasi Birokrasi'],
        ['PS.05.01', 'Pembinaan Anti Korupsi', 'Sosialisasi/kampanye anti korupsi, WBK/WBBM, Zona Integritas, LHKPN, LHKASN, pemantauan sampai pelaporan, dan Saber Pungli.'],
        ['PS.05.02', 'Penguatan Pengawasan', 'Seminar, sosialisasi, workshop, dan pemantauan sampai pelaporan penguatan pengawasan.'],
        ['PS.05.03', 'Pembinaan Reformasi Birokrasi', 'Pembinaan reformasi birokrasi mulai perencanaan sampai pelaporan.'],
        // --- FASILITATIF: DI (Data dan Informasi) ---
        ['DI', 'Data dan Informasi', 'FUNGSI FASILITATIF'],
        ['DI.01', 'Pelayanan Informasi', 'Pelayanan Informasi - Pengumpulan, Pengolahan, Penyajian Data dan Informasi'],
        ['DI.01.01', 'Pengumpulan Data', 'Dokumen persiapan pengumpulan data, pelaksanaan pengumpulan data, dan survei indeks kepuasan masyarakat.'],
        ['DI.01.02', 'Pengolahan Data', 'Dokumen persiapan, pelaksanaan, dan hasil pengolahan data.'],
        ['DI.01.03', 'Penyajian Data', 'Penyajian data statistik dan penyajian data non statistik.'],
        ['DI.01.04', 'Penyajian Informasi', 'Penyajian informasi gambar, gambar bergerak, dan pengelolaan konten website.'],
        ['DI.02', 'Sistem Informasi', 'Sistem Informasi - Teknologi, Rancangan, Inventarisasi, Pemeliharaan, Monitoring, Lisensi, Sewa Layanan'],
        ['DI.02.01', 'Teknologi Informasi', 'Pengelolaan teknologi informasi meliputi aplikasi, jaringan, website, dan pengelolaan informasi.'],
        ['DI.02.02', 'Rancangan Teknologi Informasi', 'Perencanaan pembuatan aplikasi, pembangunan infrastruktur, dan penyusunan road map Teknologi Informasi.'],
        ['DI.02.03', 'Inventarisasi Teknologi Informasi', 'Rencana inventarisasi, inventarisasi perangkat keras dan perangkat lunak, serta evaluasi inventarisasi aplikasi dan jaringan.'],
        ['DI.02.04', 'Pemeliharaan Teknologi Informasi', 'Rencana pemeliharaan, laporan kerusakan aplikasi dan jaringan, pemeliharaan jaringan, pemeliharaan aplikasi, dan evaluasi pemeliharaan.'],
        ['DI.02.05', 'Monitoring Teknologi Informasi', 'Rencana monitoring aplikasi dan jaringan, monitoring jaringan, dan monitoring aplikasi.'],
        ['DI.02.06', 'Lisensi', 'Lisensi perangkat keras, lisensi perangkat lunak, dan permohonan lisensi TI.'],
        ['DI.02.07', 'Sewa Layanan', 'Sewa layanan bandwidth, sewa layanan website, dan sewa layanan domain.'],
        // --- SUBSTANTIF: OPS (Operasi) ---
        ['OPS', 'Operasi', 'FUNGSI SUBSTANTIF'],
        ['OPS.01', 'Perencanaan dan Standardisasi Operasi', 'Perencanaan dan Standardisasi Operasi - Rencana/Pengembangan dan Standardisasi Operasi'],
        ['OPS.01.01', 'Rencana dan Pengembangan Operasi', 'Rencana nasional SAR, rencana kontingensi, analisa operasi, serta monitoring dan evaluasi pengembangan, pengerahan potensi, pengendalian, dan dukungan operasi.'],
        ['OPS.01.02', 'Standardisasi Operasi', 'Peraturan, SOP, petunjuk pelaksanaan, petunjuk teknis, dan standar kebutuhan di bidang operasi SAR.'],
        ['OPS.02', 'Pengerahan Potensi dan Pengendalian Operasi', 'Pengerahan Potensi dan Pengendalian Operasi - Kapal, Pesawat Udara, Penanganan Khusus, Bencana, Kondisi Membahayakan Manusia'],
        ['OPS.02.01', 'Kecelakaan Kapal', 'Berita SAR, laporan pelaksanaan operasi (precom/excom, briefing/debriefing, renops, bagan, sprin, peta, dokumentasi), laporan asistensi, uji fungsi/kompetensi, dan rakor/rakernis kecelakaan kapal.'],
        ['OPS.02.02', 'Kecelakaan Pesawat Udara', 'Berita SAR, laporan pelaksanaan operasi, laporan asistensi, uji fungsi/kompetensi, dan rakor/rakernis kecelakaan pesawat udara.'],
        ['OPS.02.03', 'Kecelakaan Dengan Penanganan Khusus', 'Berita SAR, laporan pelaksanaan operasi, laporan asistensi, uji fungsi/kompetensi, dan rakor/rakernis kecelakaan dengan penanganan khusus.'],
        ['OPS.02.04', 'Bencana', 'Berita SAR, laporan pelaksanaan operasi, laporan asistensi, uji fungsi/kompetensi, rakor/rakernis bencana, dan assessment INSARAG.'],
        ['OPS.02.05', 'Kondisi Membahayakan Manusia', 'Berita SAR, laporan pelaksanaan operasi, laporan asistensi, uji fungsi/kompetensi, dan rakor/rakernis kondisi membahayakan manusia.'],
        ['OPS.03', 'Dukungan Operasi', 'Dukungan Operasi - Penatausahaan dan Pelaksanaan Dukungan Operasi'],
        ['OPS.03.01', 'Penatausahaan Dukungan Operasi', 'Dokumen penggantian biaya operasi, laporan verifikasi biaya operasi, dan surat perintah asistensi operasi.'],
        ['OPS.03.02', 'Pelaksanaan Dukungan Operasi', 'Security clearance, berita SAR pergerakan sarana operasi, permohonan logistik/perbekalan, permohonan dukungan operasi (rekomendasi/pengantar), dan pendokumentasian naskah dinas operasi.'],
        // --- SUBSTANTIF: KSG (Kesiapsiagaan) ---
        ['KSG', 'Kesiapsiagaan', 'FUNGSI SUBSTANTIF'],
        ['KSG.01', 'Perencanaan dan Standardisasi Siaga dan Latihan', 'Perencanaan dan Standardisasi Siaga dan Latihan - Rencana/Pengembangan dan Standardisasi'],
        ['KSG.01.01', 'Rencana dan Pengembangan Siaga dan Latihan', 'Laporan analisis siaga, analisis latihan, evaluasi siaga, dan evaluasi latihan.'],
        ['KSG.01.02', 'Standardisasi Siaga dan Latihan', 'Peraturan dan SOP terkait siaga, latihan, serta fasilitas siaga dan latihan.'],
        ['KSG.02', 'Siaga dan Latihan', 'Siaga dan Latihan - Siaga, Latihan, Pengelolaan Fasilitas Siaga dan Latihan'],
        ['KSG.02.01', 'Siaga', 'Siaga rutin (sprin siaga, berita SAR, penunjukan SMC, serah terima siaga Kagahar/Operator/Rescuer, cek peralatan, daftar hadir, jurnal) dan siaga khusus (termasuk laporan koordinasi instansi/organisasi berpotensi).'],
        ['KSG.02.02', 'Latihan', 'Perencanaan sampai evaluasi latihan SAR gabungan, bersama, antar tim, tim, perorangan, dan asistensi latihan SAR.'],
        ['KSG.02.03', 'Pengelolaan Fasilitas Siaga dan Latihan', 'Laporan inventaris, laporan perawatan, dan dokumen peminjaman fasilitas siaga dan latihan.'],
        // --- SUBSTANTIF: KOM (Sistem Komunikasi) ---
        ['KOM', 'Sistem Komunikasi', 'FUNGSI SUBSTANTIF'],
        ['KOM.01', 'Perencanaan dan Standardisasi', 'Perencanaan dan Standardisasi - Rencana/Pengembangan dan Standardisasi Komunikasi'],
        ['KOM.01.01', 'Rencana dan Pengembangan Komunikasi', 'Rencana pengembangan, pemantauan, evaluasi, optimalisasi, dan revitalisasi sistem komunikasi serta rencana penempatan perangkat.'],
        ['KOM.01.02', 'Standardisasi Komunikasi', 'Peraturan sistem komunikasi, peraturan latihan/gelar komunikasi, SOP sistem komunikasi, dan spesifikasi teknis perangkat komunikasi.'],
        ['KOM.02', 'Dukungan Komunikasi dan Sertifikasi', 'Dukungan Komunikasi dan Sertifikasi - Dukungan Komunikasi dan Sertifikasi Pemancar Sinyal Marabahaya'],
        ['KOM.02.01', 'Dukungan Komunikasi', 'Bimbingan teknis, familiarisasi peralatan, personil komunikasi, pemasangan perangkat/jaringan, dan uji fungsi alat komunikasi.'],
        ['KOM.02.02', 'Sertifikasi Pemancar Sinyal Marabahaya', 'Sertifikasi dan validasi pemancar sinyal marabahaya: registrasi beacon (ELT/EPIRB/PLB) dan surat keterangan uji fungsi.'],
        ['KOM.03', 'Inventarisasi dan Pemeliharaan Sistem Komunikasi', 'Inventarisasi dan Pemeliharaan Sistem Komunikasi - Inventarisasi dan Pemeliharaan'],
        ['KOM.03.01', 'Inventarisasi Peralatan Komunikasi', 'Inventarisasi peralatan komunikasi, alat deteksi dini, dan inventarisasi peralatan deteksi dini.'],
        ['KOM.03.02', 'Pemeliharaan Sistem Komunikasi', 'Pemeliharaan sistem komunikasi, deteksi dini, jaringan komunikasi, alat komunikasi, sewa tower, dan Ijin Stasiun Radio (ISR).'],
        // --- SUBSTANTIF: SP (Sarana dan Prasarana) ---
        ['SP', 'Sarana dan Prasarana', 'FUNGSI SUBSTANTIF'],
        ['SP.01', 'Perencanaan dan Standardisasi Sarana Prasarana', 'Perencanaan dan Standardisasi Sarana Prasarana - Rencana/Pengembangan dan Standardisasi'],
        ['SP.01.01', 'Rencana dan Pengembangan Sarana Prasarana', 'Penawaran/presentasi peralatan, rencana kebutuhan, analisis kebutuhan/pengembangan (TOR/RAB/RKA), rencana penempatan, evaluasi (LAKIP/rencana aksi), dan pemantauan sarpras.'],
        ['SP.01.02', 'Standardisasi Sarana Prasarana', 'Peraturan sarpras, peraturan standardisasi, SOP sarpras, dan spesifikasi teknis sarana dan prasarana.'],
        ['SP.02', 'Dukungan Sarana Prasarana', 'Dukungan Sarana Prasarana - Dukungan Perbekalan dan Dukungan Sarana Prasarana'],
        ['SP.02.01', 'Dukungan Perbekalan', 'Penerimaan, permintaan, pengeluaran, usulan penghapusan, dan stock opname peralatan SAR dan perbekalan.'],
        ['SP.02.02', 'Dukungan Sarana Prasarana', 'Penerimaan, permintaan, pengeluaran, usulan penghapusan sarana prasarana, serta familiarisasi peralatan.'],
        ['SP.03', 'Pemeliharaan Sarana Prasarana', 'Pemeliharaan Sarana Prasarana - Sarana Laut, Darat, Udara, Peralatan SAR'],
        ['SP.03.01', 'Pemeliharaan Sarana Laut', 'Perencanaan, inventarisasi, penggunaan, pelaksanaan, pemantauan/pengawasan, dan evaluasi pemeliharaan sarana laut.'],
        ['SP.03.02', 'Pemeliharaan Sarana Darat', 'Perencanaan, inventarisasi, pelaksanaan, pemantauan/pengawasan, evaluasi, dan pemakaian sarana darat.'],
        ['SP.03.03', 'Pemeliharaan Sarana Udara', 'Perencanaan, pelaksanaan, pemantauan/pengawasan, evaluasi pemeliharaan, permintaan suku cadang, dan permintaan dukungan BBM sarana udara.'],
        ['SP.03.04', 'Peralatan Pencarian dan Pertolongan', 'Perencanaan, pelaksanaan, pemantauan/pengawasan, dan evaluasi pemeliharaan peralatan pencarian dan pertolongan.'],
        // --- SUBSTANTIF: BNG (Bina Tenaga) ---
        ['BNG', 'Bina Tenaga', 'FUNGSI SUBSTANTIF'],
        ['BNG.01', 'Perencanaan dan Standardisasi Tenaga', 'Perencanaan dan Standardisasi Tenaga - Rencana/Pengembangan dan Standardisasi Tenaga'],
        ['BNG.01.01', 'Rencana dan Pengembangan Tenaga', 'Laporan perencanaan pengembangan kompetensi, analisis kompetensi, analisis kebutuhan diklat teknis, dan evaluasi kompetensi tenaga.'],
        ['BNG.01.02', 'Standardisasi Tenaga', 'Peraturan kompetensi/diklat teknis, silabus dan kurikulum, bahan ajar, SOP diklat tenaga, pemantauan diklat teknis, dan peraturan politeknik bidang SAR.'],
        ['BNG.02', 'Pengelolaan Tenaga', 'Pengelolaan Tenaga - Penyiapan Tenaga, Sertifikasi Tenaga, Pembinaan Jabatan Fungsional'],
        ['BNG.02.01', 'Penyiapan Tenaga', 'Laporan pembinaan tenaga, evaluasi pembinaan tenaga, database tenaga SAR, dan pengawakan sarana SAR.'],
        ['BNG.02.02', 'Sertifikasi Tenaga', 'Sertifikasi tenaga, uji kompetensi, sertifikat uji kompetensi, dan lembaga sertifikasi profesi.'],
        ['BNG.02.03', 'Pembinaan Jabatan Fungsional', 'Bimbingan teknis jabatan fungsional, berkas DUPAK, Penetapan Angka Kredit (PAK), dan database jabatan fungsional bidang SAR.'],
        // --- SUBSTANTIF: BNP (Bina Potensi) ---
        ['BNP', 'Bina Potensi', 'FUNGSI SUBSTANTIF'],
        ['BNP.01', 'Perencanaan dan Standardisasi Potensi', 'Perencanaan dan Standardisasi Potensi - Rencana Pengembangan dan Standardisasi Potensi'],
        ['BNP.01.01', 'Rencana Pengembangan Potensi', 'Laporan pelaksanaan pelatihan teknis potensi, kompetensi teknis potensi, analisa kebutuhan pelatihan, perencanaan pengembangan kompetensi, dan evaluasi perencanaan/standardisasi potensi.'],
        ['BNP.01.02', 'Standardisasi Potensi', 'Peraturan kompetensi teknis dan pembinaan potensi, silabus/kurikulum, bahan ajar pelatihan teknis potensi, dan SOP bina potensi.'],
        ['BNP.02', 'Pengelolaan Potensi Pencarian dan Pertolongan (Potensi)', 'Pengelolaan Potensi SAR - Penyiapan Potensi, Sertifikasi Potensi, Pemasyarakatan'],
        ['BNP.02.01', 'Penyiapan Potensi', 'Penyiapan bahan, perencanaan, pelaksanaan (workshop, pelatihan, jambore, forum koordinasi), dan evaluasi pembinaan potensi (pemantauan, rekomendasi kegiatan petualangan).'],
        ['BNP.02.02', 'Sertifikasi Potensi', 'Database potensi, uji kompetensi potensi, dan sertifikasi potensi.'],
        ['BNP.02.03', 'Pemasyarakatan', 'Sosialisasi SAR, diseminasi, bimbingan penyuluhan SAR, dan SAR Goes to School (kunjungan sekolah, penerbitan buku, pendampingan).'],
    ];

    $upsertStmt = $pdo->prepare(
        'INSERT INTO klasifikasi_arsip (kode, nama, deskripsi)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
             nama = VALUES(nama),
             deskripsi = VALUES(deskripsi)'
    );

    $remapMap = [
        'KSG.03' => 'KSG.02.03',
        'BNP.03' => 'BNP.02.03',
    ];
    $refTables = ['master_jra', 'documents', 'penomoran_surat', 'arsip_berkas'];
    $legacyCodes = ['-', 'KSG.03', 'BNP.03'];

    $pdo->beginTransaction();
    try {
        foreach ($entries as $entry) {
            $upsertStmt->execute([$entry[0], $entry[1], $entry[2]]);
        }

        // 4. Remap non-PK.3/2018 legacy codes to their official equivalents
        foreach ($remapMap as $oldKode => $newKode) {
            foreach ($refTables as $tbl) {
                $upd = $pdo->prepare("UPDATE `{$tbl}` SET kode_klasifikasi = ? WHERE kode_klasifikasi = ?");
                $upd->execute([$newKode, $oldKode]);
            }
        }

        // 5. Remove non-PK.3/2018 placeholder/legacy rows only when unreferenced everywhere
        $delStmt = $pdo->prepare('DELETE FROM klasifikasi_arsip WHERE kode = ?');
        foreach ($legacyCodes as $oldKode) {
            $refs = 0;
            foreach ($refTables as $tbl) {
                $cnt = $pdo->prepare("SELECT COUNT(*) FROM `{$tbl}` WHERE kode_klasifikasi = ?");
                $cnt->execute([$oldKode]);
                $refs += (int) $cnt->fetchColumn();
            }
            if ($refs === 0) {
                $delStmt->execute([$oldKode]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // 6. Seed official Perka BNPP PK.3 Tahun 2018 PDF into uploads/acuan_keuangan/ if source exists
    $sourcePdf = '/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798551449911_996b08dc.pdf';
    if (is_file($sourcePdf) && is_readable($sourcePdf) && class_exists('DokumenAcuanModel')) {
        $chkAcuan = $pdo->prepare(
            "SELECT file_path FROM keuangan_dokumen_acuan
             WHERE modul = 'master_klasifikasi' AND tahun_anggaran = 2018 AND nomor_dokumen = 'PK.3 Tahun 2018'
             LIMIT 1"
        );
        $chkAcuan->execute();
        $existingFile = (string) ($chkAcuan->fetchColumn() ?: '');
        $uploadsDir = defined('UPLOADS_DIR') ? UPLOADS_DIR : ($root . '/uploads');
        $alreadyStored = $existingFile !== ''
            && basename($existingFile) === $existingFile
            && is_file($uploadsDir . '/acuan_keuangan/' . $existingFile);

        if (!$alreadyStored) {
            $acuanModel = new DokumenAcuanModel($pdo);
            $acuanModel->saveFromLocalFile(
                DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI,
                2018,
                'Peraturan Kepala BNPP Nomor PK.3 Tahun 2018 tentang Klasifikasi Arsip',
                'PK.3 Tahun 2018',
                $sourcePdf,
                'Perka_BNPP_PK3_2018_Klasifikasi_Arsip.pdf',
                null
            );
        }
    }
};

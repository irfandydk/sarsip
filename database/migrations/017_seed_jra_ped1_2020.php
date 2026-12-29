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
    if (!class_exists('MasterJraModel') && is_file($root . '/models/MasterJraModel.php')) {
        require_once $root . '/models/MasterJraModel.php';
    }

    // Tuple schema:
    // [kode_seri, jenis_jra, grup_primer, kode_klasifikasi, urutan_pedoman, nama_seri, sub_seri,
    //  kata_kunci_kategori, retensi_aktif_tahun, retensi_aktif_pemicu, retensi_aktif_teks,
    //  retensi_inaktif_tahun, retensi_inaktif_teks, nasib_akhir, skkaad_default, keterangan_jra, is_default_for_kode]
    // Embedded verbatim from Pedoman JRA BNPP Nomor PED-1 Tahun 2020 (Lampiran I & Lampiran II).
    $series = [
        // =========================================================================
        // LAMPIRAN I: JADWAL RETENSI ARSIP FASILITATIF (12 BIDANG)
        // =========================================================================

        // --- A. PERENCANAAN (PR) ---
        ['FAS-PR-01', 'fasilitatif', 'PR', 'PR.01.01', 101, 'Rencana dan Program', 'Rencana dan Program Jangka Panjang/Rencana Induk (Master Plan)', null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-PR-02', 'fasilitatif', 'PR', 'PR.01.02', 102, 'Rencana dan Program', 'Rencana dan Program Jangka Menengah: Rencana Strategis & Indikator Kinerja Utama (IKU)', null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-PR-03', 'fasilitatif', 'PR', 'PR.01.03', 103, 'Rencana dan Program', 'Program Kerja Tahunan Badan Nasional Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PR-04', 'fasilitatif', 'PR', 'PR.01.03', 104, 'Rencana dan Program', 'Program Kerja Tahunan Unit Kerja', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PR-05', 'fasilitatif', 'PR', 'PR.01.03', 105, 'Rencana dan Program', 'Usulan Program Kerja Tahunan Unit Kerja beserta data pendukungnya', null, 2, 'sejak_diciptakan', '2 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-06', 'fasilitatif', 'PR', 'PR.01.03', 106, 'Rencana dan Program', 'Usulan Program Kerja Tahunan Lembaga', null, 2, 'sejak_diciptakan', '2 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-07', 'fasilitatif', 'PR', 'PR.01.03', 107, 'Rencana dan Program', 'Penetapan Kinerja (PK) Kepala Badan Nasional Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PR-08', 'fasilitatif', 'PR', 'PR.01.03', 108, 'Rencana dan Program', 'Penetapan Kinerja (PK) Pimpinan Unit Kerja', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Pimpinan Tinggi Madya, Permanen', 0],
        ['FAS-PR-09', 'fasilitatif', 'PR', 'PR.01.04', 109, 'Rencana Kerja Anggaran', 'Rancangan Anggaran Satuan Kerja Instansi Pemerintah (RASKIP)', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-10', 'fasilitatif', 'PR', 'PR.01.04', 110, 'Rencana Kerja Anggaran', 'Rencana Kerja Anggaran Kementerian/Lembaga (RKA-K/L)', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PR-11', 'fasilitatif', 'PR', 'PR.01.04', 111, 'Rencana Kerja Anggaran', 'Penelaahan RKA-K/L', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-12', 'fasilitatif', 'PR', 'PR.01.04', 112, 'Rencana Kerja Anggaran', 'Materi Penyampaian Nota Keuangan', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-13', 'fasilitatif', 'PR', 'PR.01.04', 113, 'Rencana Kerja Anggaran', 'Materi Pembahasan RAPBN dari Badan Nasional Pencarian dan Pertolongan', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-14', 'fasilitatif', 'PR', 'PR.01.04', 114, 'Rencana Kerja Anggaran', 'Risalah pembahasan RAPBN oleh Komisi DPR RI', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PR-15', 'fasilitatif', 'PR', 'PR.02.01', 115, 'Evaluasi dan Pelaporan', 'Evaluasi Program Unit Kerja', null, 2, 'sejak_diciptakan', '2 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PR-16', 'fasilitatif', 'PR', 'PR.02.01', 116, 'Evaluasi dan Pelaporan', 'Evaluasi Program Lembaga', null, 2, 'sejak_diciptakan', '2 Tahun', 4, '4 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PR-17', 'fasilitatif', 'PR', 'PR.02.02', 117, 'Laporan Berkala', 'Laporan Bulanan Unit Kerja', null, 1, 'sejak_diciptakan', '1 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-18', 'fasilitatif', 'PR', 'PR.02.02', 118, 'Laporan Berkala', 'Laporan Triwulan Unit Kerja', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-19', 'fasilitatif', 'PR', 'PR.02.02', 119, 'Laporan Berkala', 'Laporan Tahunan Unit Kerja', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PR-20', 'fasilitatif', 'PR', 'PR.02.02', 120, 'Laporan Berkala', 'Laporan Tahunan Lembaga', null, 2, 'sejak_diciptakan', '2 Tahun', 4, '4 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PR-21', 'fasilitatif', 'PR', 'PR.02.02', 121, 'Evaluasi dan Pelaporan', 'Laporan Pakta Integritas', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-22', 'fasilitatif', 'PR', 'PR.02.02', 122, 'Laporan Akuntabilitas Kinerja Instansi Pemerintah (LAKIP)', 'LAKIP Lembaga', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PR-23', 'fasilitatif', 'PR', 'PR.02.02', 123, 'Laporan Akuntabilitas Kinerja Instansi Pemerintah (LAKIP)', 'LAKIP Unit Kerja', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-24', 'fasilitatif', 'PR', 'PR.02.02', 124, 'Evaluasi dan Pelaporan', 'Rencana Aksi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-25', 'fasilitatif', 'PR', 'PR.02.02', 125, 'Evaluasi dan Pelaporan', 'Pemantauan Rencana Aksi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-26', 'fasilitatif', 'PR', 'PR.02.02', 126, 'Evaluasi dan Pelaporan', 'Capaian Kinerja', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-27', 'fasilitatif', 'PR', 'PR.02.02', 127, 'Evaluasi dan Pelaporan', 'Laporan Monitoring', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PR-28', 'fasilitatif', 'PR', 'PR.02.02', 128, 'Evaluasi dan Pelaporan', 'Laporan Insidentil', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 0],

        // --- B. KERJA SAMA (KS) ---
        ['FAS-KS-01', 'fasilitatif', 'KS', 'KS.01.01', 201, 'Kerja Sama Dalam Negeri', 'Instansi Pemerintah', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-02', 'fasilitatif', 'KS', 'KS.01.02', 202, 'Kerja Sama Dalam Negeri', 'Lembaga Pendidikan dan Perguruan Tinggi', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-03', 'fasilitatif', 'KS', 'KS.01.03', 203, 'Kerja Sama Dalam Negeri', 'Organisasi Kemasyarakatan', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-04', 'fasilitatif', 'KS', 'KS.01.04', 204, 'Kerja Sama Dalam Negeri', 'Media Massa', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-05', 'fasilitatif', 'KS', 'KS.01.05', 205, 'Dengar Pendapat/Hearing DPR-RI', null, null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-06', 'fasilitatif', 'KS', 'KS.02.01', 206, 'Kerja Sama Luar Negeri', 'Kerja Sama Bilateral', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-07', 'fasilitatif', 'KS', 'KS.02.02', 207, 'Kerja Sama Luar Negeri', 'Kerja Sama Regional', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-08', 'fasilitatif', 'KS', 'KS.02.03', 208, 'Kerja Sama Luar Negeri', 'Kerja Sama Multilateral', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-09', 'fasilitatif', 'KS', 'KS.02.04', 209, 'Kerja Sama Luar Negeri', 'Kerja Sama dengan badan-badan PBB dan non-PBB', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-10', 'fasilitatif', 'KS', 'KS.03.01', 210, 'Bantuan Teknis', 'Bantuan Keuangan (blue book, grey book, MoU, Loan Agreement)', null, 0, 'selama_berlaku', 'Selama berlaku', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-11', 'fasilitatif', 'KS', 'KS.03.02', 211, 'Bantuan Teknis', 'Bantuan Tenaga Ahli', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-12', 'fasilitatif', 'KS', 'KS.03.03', 212, 'Bantuan Teknis', 'Bantuan Beasiswa', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KS-13', 'fasilitatif', 'KS', 'KS.04', 213, 'Pelaksanaan Konvensi dan Perjanjian Internasional', 'Monitoring Pelaksanaan Konvensi dan Perjanjian Internasional', null, 0, 'selama_berlaku', 'Selama masih berlaku', 5, '5 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KS-14', 'fasilitatif', 'KS', 'KS.04', 214, 'Pelaksanaan Konvensi dan Perjanjian Internasional', 'Pembahasan Konvensi dan Perjanjian Internasional', null, 0, 'selama_berlaku', 'Selama masih berlaku', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KS-15', 'fasilitatif', 'KS', 'KS.04', 215, 'Pelaksanaan Konvensi dan Perjanjian Internasional', 'Tindak Lanjut Pelaksanaan Konvensi dan Perjanjian Internasional', null, 0, 'selama_berlaku', 'Selama masih berlaku', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KS-16', 'fasilitatif', 'KS', 'KS.05', 216, 'Kunjungan Misi Luar Negeri/Perwakilan Asing', 'Penerimaan Kunjungan Misi/Perwakilan', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KS-17', 'fasilitatif', 'KS', 'KS.05', 217, 'Kunjungan Misi Luar Negeri/Perwakilan Asing', 'Penyediaan Bahan Informasi', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KS-18', 'fasilitatif', 'KS', 'KS.06', 218, 'Pertemuan Ilmiah', 'Kongres', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KS-19', 'fasilitatif', 'KS', 'KS.06', 219, 'Pertemuan Ilmiah', 'Konferensi', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KS-20', 'fasilitatif', 'KS', 'KS.06', 220, 'Pertemuan Ilmiah', 'Seminar/Lokakarya', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],

        // --- C. KEUANGAN (KU) ---
        ['FAS-KU-01', 'fasilitatif', 'KU', 'KU.01.01', 301, 'Penyusunan Anggaran', 'Ketetapan PAGU Indikatif/sementara', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-02', 'fasilitatif', 'KU', 'KU.01.01', 302, 'Penyusunan Anggaran', 'Ketetapan PAGU definitif', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 4, '4 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-03', 'fasilitatif', 'KU', 'KU.01.01', 303, 'Penyusunan Anggaran', 'Rencana Kerja Anggaran (RKA) Lembaga', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-04', 'fasilitatif', 'KU', 'KU.01.01', 304, 'Penyusunan Anggaran', 'Daftar Isian Pelaksanaan Anggaran (DIPA)', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KU-05', 'fasilitatif', 'KU', 'KU.01.01', 305, 'Penyusunan Anggaran', 'Petunjuk Operasional Kegiatan (POK) beserta revisinya', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-06', 'fasilitatif', 'KU', 'KU.01.01', 306, 'Penyusunan Anggaran', 'Ketentuan/Peraturan perencanaan, pelaksanaan, penatausahaan dan pertanggungjawaban anggaran Lembaga', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-07', 'fasilitatif', 'KU', 'KU.01.01', 307, 'Penyusunan Anggaran', 'Target Penerimaan Negara Bukan Pajak (PNBP)', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 4, '4 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-08', 'fasilitatif', 'KU', 'KU.01.02', 308, 'Realisasi Pendapatan', 'Surat Setoran Pajak (SSP)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-09', 'fasilitatif', 'KU', 'KU.01.02', 309, 'Realisasi Pendapatan', 'Surat Setoran Bukan Pajak (SSBP) / bukti setor PNBP', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-KU-10', 'fasilitatif', 'KU', 'KU.01.02', 310, 'Realisasi Pendapatan', 'Bukti Setor Sisa Anggaran Lebih atau Pengembalian Belanja', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-11', 'fasilitatif', 'KU', 'KU.01.02', 311, 'Realisasi Pendapatan', 'Bukti Setor Bunga atau Jasa Giro Bank', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-12', 'fasilitatif', 'KU', 'KU.01.02', 312, 'Realisasi Pendapatan', 'Laporan Realisasi Pendapatan Negara satuan kerja', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-13', 'fasilitatif', 'KU', 'KU.01.02', 313, 'Realisasi Pendapatan', 'Berkas kelebihan pembayaran gaji atau tunjangan kinerja', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KU-14', 'fasilitatif', 'KU', 'KU.01.02', 314, 'Realisasi Pendapatan', 'Piutang Negara', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-15', 'fasilitatif', 'KU', 'KU.01.02', 315, 'Realisasi Pendapatan', 'Sewa Barang Milik Negara', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-16', 'fasilitatif', 'KU', 'KU.01.03', 316, 'Belanja', 'Surat Penyedia Dana (SPP-UP, SPP-TUP, SPP-GU)', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-17', 'fasilitatif', 'KU', 'KU.01.03', 317, 'Belanja', 'Dokumen belanja barang pakai habis beserta data dukungnya', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-18', 'fasilitatif', 'KU', 'KU.01.03', 318, 'Belanja', 'Dokumen belanja barang inventaris: Barang bergerak/inventaris', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', 'Termasuk dokumen pengadaan barang/jasa (pengumuman lelang, SPK, kontrak/addendum)', 0],
        ['FAS-KU-19', 'fasilitatif', 'KU', 'KU.01.03', 319, 'Belanja', 'Dokumen belanja barang inventaris: Tanah dan bangunan', null, 0, 'selama_berlaku', 'Selama masih dikuasai', 1, '1 Tahun', 'permanen', 'Biasa', 'Termasuk dokumen pengadaan tanah dan bangunan', 0],
        ['FAS-KU-20', 'fasilitatif', 'KU', 'KU.01.03', 320, 'Belanja', 'Dokumen belanja jasa beserta data dukungnya', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', 'Termasuk dokumen pengadaan jasa (SPK, kontrak/addendum, perjalanan dinas)', 1],
        ['FAS-KU-21', 'fasilitatif', 'KU', 'KU.01.03', 321, 'Belanja', 'Software komputer', null, 0, 'selama_berlaku', 'Selama software masih digunakan', 1, '1 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-22', 'fasilitatif', 'KU', 'KU.01.04', 322, 'Dokumen Pembayaran Keuangan', 'Pengajuan kebutuhan penarikan kas, tagihan pihak ketiga, SPP, SPM, SP2D', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-KU-23', 'fasilitatif', 'KU', 'KU.01.04', 323, 'Dokumen Penatausahaan Anggaran', 'BKU, BKP, kartu pengawasan kredit anggaran, rekening koran, LPJ Bendahara', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-24', 'fasilitatif', 'KU', 'KU.01.04', 324, 'Penatausahaan Belanja', 'Daftar Gaji/Tunjangan/Honorarium', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KU-25', 'fasilitatif', 'KU', 'KU.01.04', 325, 'Penatausahaan Belanja', 'Kartu Gaji', null, 0, 'setelah_berhenti_pensiun', 'Selama menjadi pegawai', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KU-26', 'fasilitatif', 'KU', 'KU.01.04', 326, 'Dokumen Akuntansi Keuangan/Laporan Kas', 'BA Pemeriksaan Kas, Register Penutupan Kas, ADK, Lap. Pendapatan, BAR KPPN, LKKA', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-27', 'fasilitatif', 'KU', 'KU.01.04', 327, 'Penatausahaan Belanja', 'Laporan perkembangan realisasi penerimaan, belanja pegawai, barang dan modal', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-28', 'fasilitatif', 'KU', 'KU.01.04', 328, 'Laporan Keuangan Tahunan', 'LRA, Neraca, LAK, LPE, Laporan BMN, LO, CaLK, BAR', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-29', 'fasilitatif', 'KU', 'KU.02', 329, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Alokasi dan Relokasi Penggunaan Dana Luar Negeri (Usulan Luncuran Dana)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KU-30', 'fasilitatif', 'KU', 'KU.02', 330, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Aplikasi Penarikan Dana Bantuan Luar Negeri (BLN)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-31', 'fasilitatif', 'KU', 'KU.02', 331, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Otorisasi Penarikan Dana (Payment Advice)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-32', 'fasilitatif', 'KU', 'KU.02', 332, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Realisasi Pencairan Dana BLN (SP2D, SPM, SPP, Kontrak, BA)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-33', 'fasilitatif', 'KU', 'KU.02', 333, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Replenishment (NOL, Project Implementation, WA, SE)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-34', 'fasilitatif', 'KU', 'KU.02', 334, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Staff Appraisal Report', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-35', 'fasilitatif', 'KU', 'KU.02', 335, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Progress/Monthly/Quarterly/Completion/Annual Report', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-36', 'fasilitatif', 'KU', 'KU.02', 336, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Laporan Hutang Negara (Pembayaran & Posisi Hutang Negara)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-37', 'fasilitatif', 'KU', 'KU.02', 337, 'Bantuan Keuangan/Pinjaman Luar Negeri/Hibah', 'Ketentuan/Peraturan yang menyangkut Bantuan/Pinjaman Luar Negeri', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah perjanjian pinjaman berakhir', 0, '-', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-38', 'fasilitatif', 'KU', 'KU.03', 338, 'Pengelola APBN/Pinjaman Hibah', 'Keputusan Kepala Lembaga tentang KPA, KPB/J, PPK, PP Daftar Gaji, SPM, Bendahara, Pengelola Barang & BA serah terima', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-KU-39', 'fasilitatif', 'KU', 'KU.04', 339, 'Sistem Akuntansi Instansi (SAI)', 'Manual Implementasi SAI', null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak ada perubahan', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-40', 'fasilitatif', 'KU', 'KU.04', 340, 'Sistem Akuntansi Instansi (SAI)', 'SAIBA, SIMAK, Persediaan, SAKTI, SPAN, e-Rekon, SIMFONI', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pemeriksaan', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-41', 'fasilitatif', 'KU', 'KU.04', 341, 'Sistem Akuntansi Instansi (SAI)', 'Arsip Data Komputer (ADK) dan Berita Acara Rekonsiliasi (BAR)', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-42', 'fasilitatif', 'KU', 'KU.04', 342, 'Sistem Akuntansi Instansi (SAI)', 'Daftar Transaksi, PK, PN, DS, BJ, STS, SSBP, Giro 5/8, SP2D, SPDR, SSP, SSPB', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-KU-43', 'fasilitatif', 'KU', 'KU.04', 343, 'Sistem Akuntansi Instansi (SAI)', 'Laporan Realisasi Triwulan SAI Tingkat Kementerian/Eselon I/Wilayah/Satker', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah UU pertanggungjawaban APBN disahkan', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KU-44', 'fasilitatif', 'KU', 'KU.05', 344, 'Pertanggungjawaban Keuangan Negara', 'Laporan Hasil Pemeriksaan Atas Laporan Keuangan oleh BPK RI', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-KU-45', 'fasilitatif', 'KU', 'KU.05', 345, 'Pertanggungjawaban Keuangan Negara', 'Hasil Pengawasan dan Pemeriksaan oleh BPKP', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah tindak lanjut hasil pemeriksaan telah selesai', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-KU-46', 'fasilitatif', 'KU', 'KU.05', 346, 'Pertanggungjawaban Keuangan Negara', 'Hasil Pengawasan dan Pemeriksaan Internal', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah tindak lanjut hasil pemeriksaan telah selesai', 5, '5 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KU-47', 'fasilitatif', 'KU', 'KU.05', 347, 'Pertanggungjawaban Keuangan Negara', 'Laporan Tindak Lanjut/Tanggapan LHP', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah tindak lanjut hasil pemeriksaan telah selesai', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-KU-48', 'fasilitatif', 'KU', 'KU.05', 348, 'Pertanggungjawaban Keuangan Negara', 'Dokumen Penyelesaian Keuangan Negara: TP dan TGR', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah tagihan TP/TGR dilunasi', 5, '5 Tahun setelah hak dan kewajiban habis', 'musnah', 'Terbatas', null, 0],

        // --- D. PERLENGKAPAN (PL) ---
        ['FAS-PL-01', 'fasilitatif', 'PL', 'PL.01.01', 401, 'Barang Milik Negara (BMN)', 'Rencana Kebutuhan BMN', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-02', 'fasilitatif', 'PL', 'PL.01', 402, 'Barang Milik Negara (BMN)', 'Pengadaan Barang (Telaah lelang/pemilihan/penunjukan langsung & Dokumen lelang)', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pemeriksaan', 5, '5 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-03', 'fasilitatif', 'PL', 'PL.01', 403, 'Barang Milik Negara (BMN)', 'Penyimpanan barang dan distribusi (SBBM & SBBK)', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pemeriksaan', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-04', 'fasilitatif', 'PL', 'PL.01.02', 404, 'Barang Milik Negara (BMN)', 'Data BMN/SIMAK BMN', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran', 4, '4 Tahun', 'musnah', 'Biasa', 'Musnah setelah data diperbarui', 1],
        ['FAS-PL-05', 'fasilitatif', 'PL', 'PL.01.03', 405, 'Barang Milik Negara (BMN)', 'Inventarisasi BMN', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran', 4, '4 Tahun', 'musnah', 'Biasa', 'Musnah setelah data diperbarui', 1],
        ['FAS-PL-06', 'fasilitatif', 'PL', 'PL.01.04', 406, 'Barang Milik Negara (BMN)', 'Penghapusan BMN', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah penetapan dan pelaksanaan penghapusan', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-07', 'fasilitatif', 'PL', 'PL.01.05', 407, 'Barang Milik Negara (BMN)', 'Penetapan BMN dari Kementerian Keuangan', null, 1, 'sejak_diciptakan', '1 Tahun', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-PL-08', 'fasilitatif', 'PL', 'PL.01.06', 408, 'Barang Milik Negara (BMN)', 'Pengamanan BMN', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran berakhir', 5, '5 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-09', 'fasilitatif', 'PL', 'PL.02', 409, 'Kerumahtanggaan', 'Keamanan dan ketertiban', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-10', 'fasilitatif', 'PL', 'PL.02', 410, 'Kerumahtanggaan', 'Klinik kesehatan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-11', 'fasilitatif', 'PL', 'PL.02', 411, 'Kerumahtanggaan', 'Tagihan listrik, telepon, dan air', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-12', 'fasilitatif', 'PL', 'PL.02', 412, 'Kerumahtanggaan', 'Sanitasi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-13', 'fasilitatif', 'PL', 'PL.02', 413, 'Kerumahtanggaan', 'Ruangan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-14', 'fasilitatif', 'PL', 'PL.03', 414, 'Pemeliharaan', 'Gedung/bangunan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-15', 'fasilitatif', 'PL', 'PL.03', 415, 'Pemeliharaan', 'Kendaraan dinas', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-16', 'fasilitatif', 'PL', 'PL.03', 416, 'Pemeliharaan', 'Halaman/taman', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-17', 'fasilitatif', 'PL', 'PL.03', 417, 'Pemeliharaan', 'Jaringan, listrik, telepon, air', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-18', 'fasilitatif', 'PL', 'PL.04.01', 418, 'Pembinaan Pengadaan Barang/Jasa', 'Pengembangan kelembagaan pengadaan barang dan jasa', null, 1, 'sejak_diciptakan', '1 Tahun', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-19', 'fasilitatif', 'PL', 'PL.04.01', 419, 'Pembinaan Pengadaan Barang/Jasa', 'Konsultasi/pendampingan pengadaan barang dan jasa', null, 1, 'sejak_diciptakan', '1 Tahun', 5, '5 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-20', 'fasilitatif', 'PL', 'PL.04.01', 420, 'Pembinaan Pengadaan Barang/Jasa', 'Pelayanan hukum bagi personil pengadaan barang dan jasa', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah memiliki keputusan hukum tetap', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-PL-21', 'fasilitatif', 'PL', 'PL.04.01', 421, 'Pembinaan Pengadaan Barang/Jasa', 'Bimbingan/pelatihan/pembinaan SDM pengadaan barang dan jasa', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-22', 'fasilitatif', 'PL', 'PL.04.01', 422, 'Pembinaan Pengadaan Barang/Jasa', 'Layanan informasi pengadaan barang/jasa', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-23', 'fasilitatif', 'PL', 'PL.04.02', 423, 'Pengadaan Barang/Jasa', 'Pelaksanaan Pengadaan Barang Persediaan', null, 1, 'sejak_diciptakan', '1 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-24', 'fasilitatif', 'PL', 'PL.04.03', 424, 'Pengadaan Barang/Jasa', 'Pelaksanaan Pengadaan Tanah, Gedung/Bangunan, Peralatan dan Mesin, Jalan/Irigasi/Jaringan', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah serah terima hasil pengadaan', 5, '5 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-25', 'fasilitatif', 'PL', 'PL.04.04', 425, 'Sistem Informasi Pengadaan Barang/Jasa', 'Registrasi dan verifikasi akun', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah serah terima hasil pengadaan', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PL-26', 'fasilitatif', 'PL', 'PL.04.04', 426, 'Sistem Informasi Pengadaan Barang/Jasa', 'Pengembangan sistem informasi', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah serah terima hasil pengadaan', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-PL-27', 'fasilitatif', 'PL', 'PL.04.04', 427, 'Sistem Informasi Pengadaan Barang/Jasa', 'SIRUP, e-Monev, e-Katalog, e-market, SIKaP', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah serah terima hasil pengadaan', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PL-28', 'fasilitatif', 'PL', 'PL.04.05', 428, 'Layanan Pengadaan Secara Elektronik (LPSE)', 'Dokumen pengajuan pembuatan akun dan pakta integritas admin sistem', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun/selama menjadi panitia pengadaan', 'musnah', 'Terbatas', null, 1],
        ['FAS-PL-29', 'fasilitatif', 'PL', 'PL.04.05', 429, 'Layanan Pengadaan Secara Elektronik (LPSE)', 'Dokumen perubahan jadwal lelang, laporan admin sistem, upgrade dan perbaikan sistem', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],

        // --- E. ADMINISTRASI (ADM) ---
        ['FAS-ADM-01', 'fasilitatif', 'ADM', 'ADM.01.01', 501, 'Kearsipan', 'Sistem Kearsipan', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah ditetapkan', 3, '3 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-ADM-02', 'fasilitatif', 'ADM', 'ADM.01.02', 502, 'Pengelolaan Kearsipan', 'Daftar arsip', null, 0, 'selama_berlaku', 'Selama dipergunakan', 1, '1 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-ADM-03', 'fasilitatif', 'ADM', 'ADM.01.02', 503, 'Pengelolaan Kearsipan', 'Pemeliharaan arsip dan ruang penyimpanan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-ADM-04', 'fasilitatif', 'ADM', 'ADM.01.02', 504, 'Pengelolaan Kearsipan', 'Daftar Pencarian arsip', null, 0, 'selama_berlaku', 'Selama dipergunakan', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-ADM-05', 'fasilitatif', 'ADM', 'ADM.01.02', 505, 'Pengelolaan Kearsipan', 'Daftar arsip informasi publik', null, 0, 'selama_berlaku', 'Selama dipergunakan', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-ADM-06', 'fasilitatif', 'ADM', 'ADM.01.02', 506, 'Pengelolaan Kearsipan', 'Daftar arsip vital', null, 0, 'selama_berlaku', 'Selama dipergunakan', 1, '1 Tahun', 'permanen', 'Terbatas', null, 0],
        ['FAS-ADM-07', 'fasilitatif', 'ADM', 'ADM.01.02', 507, 'Kearsipan', 'Layanan arsip (peminjaman dan penggunaan)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-ADM-08', 'fasilitatif', 'ADM', 'ADM.01.04', 508, 'Pembinaan Kearsipan', 'Sosialisasi, apresiasi, lokakarya, workshop, penyuluhan kearsipan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-ADM-09', 'fasilitatif', 'ADM', 'ADM.01.05', 509, 'Pembinaan Kearsipan', 'Bimbingan Kearsipan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-ADM-10', 'fasilitatif', 'ADM', 'ADM.01.06', 510, 'Pembinaan Kearsipan', 'Supervisi Kearsipan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-ADM-11', 'fasilitatif', 'ADM', 'ADM.01.07', 511, 'Pembinaan Kearsipan', 'Audit Kearsipan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-ADM-12', 'fasilitatif', 'ADM', 'ADM.01.02', 512, 'Penyusutan Arsip', 'Pemindahan arsip inaktif (BA pemindahan & daftar arsip yang dipindahkan)', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-ADM-13', 'fasilitatif', 'ADM', 'ADM.01.02', 513, 'Penyusutan Arsip', 'Pemusnahan arsip yang tidak bernilaiguna (BA, daftar, rekomendasi, SK)', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-ADM-14', 'fasilitatif', 'ADM', 'ADM.01.02', 514, 'Penyusutan Arsip', 'Penyerahan arsip statis (BA serah terima & daftar arsip yang diserahkan)', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-ADM-15', 'fasilitatif', 'ADM', 'ADM.02', 515, 'Administrasi Persuratan', 'Buku agenda dan buku ekspedisi/lembar pengantar', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],

        // --- F. HUMAS (HM) ---
        ['FAS-HM-01', 'fasilitatif', 'HM', 'HM.01.01', 601, 'Publikasi dan Dokumentasi', 'Publikasi media elektronik, media cetak (kliping koran)', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HM-02', 'fasilitatif', 'HM', 'HM.01.01', 602, 'Publikasi dan Dokumentasi', 'Brosur/leaflet/poster/plakat', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-03', 'fasilitatif', 'HM', 'HM.01.01', 603, 'Publikasi dan Dokumentasi', 'Pengumuman/pemberitaan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-04', 'fasilitatif', 'HM', 'HM.01.02', 604, 'Publikasi dan Dokumentasi', 'Dokumentasi/liputan kegiatan dinas pimpinan, acara kedinasan dan peristiwa', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah, kecuali kegiatan/peristiwa yang berkaitan dengan kepala lembaga, Permanen', 1],
        ['FAS-HM-05', 'fasilitatif', 'HM', 'HM.01.02', 605, 'Publikasi dan Dokumentasi', 'Dokumen persidangan dan rapat (sidang kabinet, RDP, rakor, pidato)', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-HM-06', 'fasilitatif', 'HM', 'HM.01.01', 606, 'Publikasi dan Dokumentasi', 'Penerbitan majalah, buletin, jurnal, koran', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-07', 'fasilitatif', 'HM', 'HM.01.03', 607, 'Publikasi dan Dokumentasi', 'Pameran', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HM-08', 'fasilitatif', 'HM', 'HM.01.04', 608, 'Publikasi dan Dokumentasi', 'Layanan Informasi', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HM-09', 'fasilitatif', 'HM', 'HM.02', 609, 'Hubungan Media', 'Forum kehumasan: Bakohumas', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HM-10', 'fasilitatif', 'HM', 'HM.02', 610, 'Hubungan Media', 'Hubungan dengan organisasi sosial/LSM', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-11', 'fasilitatif', 'HM', 'HM.02', 611, 'Hubungan Media', 'Hubungan dengan perusahaan, perguruan tinggi, sekolah', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-12', 'fasilitatif', 'HM', 'HM.02', 612, 'Hubungan Media', 'Konferensi pers/siaran pers/press release/wawancara', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Kepala Lembaga dan pejabat negara, Permanen', 0],
        ['FAS-HM-13', 'fasilitatif', 'HM', 'HM.03', 613, 'Keprotokolan', 'Penyelenggaraan acara kedinasan (upacara, pelantikan, peresmian, jamuan)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali memuat Pejabat Negara/Tokoh Nasional, Permanen', 1],
        ['FAS-HM-14', 'fasilitatif', 'HM', 'HM.03', 614, 'Keprotokolan', 'Buku tamu', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali memuat Pejabat Negara/Tokoh Nasional, Permanen', 0],
        ['FAS-HM-15', 'fasilitatif', 'HM', 'HM.03', 615, 'Keprotokolan', 'Agenda kegiatan Kepala lembaga / PPT Madya / PPT Pratama', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah, kecuali kegiatan/peristiwa yang berkaitan dengan kepala lembaga, Permanen', 0],
        ['FAS-HM-16', 'fasilitatif', 'HM', 'HM.03', 616, 'Keprotokolan', 'Kunjungan dinas dalam dan luar negeri: Kepala lembaga', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-HM-17', 'fasilitatif', 'HM', 'HM.03', 617, 'Keprotokolan', 'Kunjungan dinas dalam dan luar negeri: Pejabat lain', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-18', 'fasilitatif', 'HM', 'HM.03', 618, 'Keprotokolan', 'Kunjungan dinas eksternal (Presiden/Wapres/Pejabat Negara/Tamu Luar Negeri)', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-HM-19', 'fasilitatif', 'HM', null, 619, 'Kepustakaan', 'Penyimpanan deposit bahan pustaka', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-20', 'fasilitatif', 'HM', null, 620, 'Kepustakaan', 'Buku induk koleksi', null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak dipergunakan', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-21', 'fasilitatif', 'HM', null, 621, 'Kepustakaan', 'Pengadaan & pengolahan bahan pustaka (daftar terseleksi, pesan, minta, terima, kirim, buram, accession, kendali)', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-22', 'fasilitatif', 'HM', null, 622, 'Kepustakaan', 'Shelf list/jajaran kartu utama/master list', null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak dipergunakan', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-23', 'fasilitatif', 'HM', null, 623, 'Kepustakaan', 'Data dan statistik anggota, pengunjung dan peminjaman', null, 2, 'sejak_diciptakan', '2 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah setelah data diperbarui', 0],
        ['FAS-HM-24', 'fasilitatif', 'HM', null, 624, 'Kepustakaan', 'Pertanyaan rujukan dan jawaban', null, 2, 'sejak_diciptakan', '2 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HM-25', 'fasilitatif', 'HM', null, 625, 'Kepustakaan', 'Preservasi bahan pustaka (survei kondisi & reprografi)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],

        // --- G. HUKUM (HK) ---
        ['FAS-HK-01', 'fasilitatif', 'HK', 'HK.01', 701, 'Rancangan Peraturan Perundang-Undangan SAR', 'Rancangan Undang-Undang dan/atau Perppu', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah diundangkan', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-HK-02', 'fasilitatif', 'HK', 'HK.01', 702, 'Rancangan Peraturan Perundang-Undangan SAR', 'Rancangan Peraturan Pemerintah', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah diundangkan', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-HK-03', 'fasilitatif', 'HK', 'HK.01', 703, 'Rancangan Peraturan Perundang-Undangan SAR', 'Rancangan Peraturan/Keputusan/Instruksi Presiden', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah diundangkan', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-HK-04', 'fasilitatif', 'HK', 'HK.02.01', 704, 'Peraturan Kepala Lembaga', 'Rancangan awal sampai akhir dan telaah hukum', null, 0, 'selama_berlaku', 'Selama berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-HK-05', 'fasilitatif', 'HK', 'HK.02.02', 705, 'Keputusan/Ketetapan Kepala Lembaga', 'Keputusan Kepala Badan', null, 0, 'selama_berlaku', 'Selama berlaku', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-HK-06', 'fasilitatif', 'HK', 'HK.02.04', 706, 'Keputusan/Ketetapan Kepala Lembaga', 'Keputusan pejabat eselon I/II', null, 0, 'selama_berlaku', 'Selama berlaku', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', 'Dinilai kembali kecuali yang bersifat Pengaturan, Permanen', 0],
        ['FAS-HK-07', 'fasilitatif', 'HK', 'HK.02.03', 707, 'Instruksi/Surat Edaran Kepala Badan', null, null, 0, 'selama_berlaku', 'Selama berlaku', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', 'Dinilai kembali kecuali yang bersifat Pengaturan, Permanen', 1],
        ['FAS-HK-08', 'fasilitatif', 'HK', 'HK.02.04', 708, 'Keputusan Pejabat Setingkat Pejabat Pimpinan Tinggi Madya', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HK-09', 'fasilitatif', 'HK', 'HK.02.05', 709, 'Instruksi/Surat Edaran Setingkat Pimpinan Tinggi Madya', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HK-10', 'fasilitatif', 'HK', 'HK.02.06', 710, 'Peraturan/Keputusan Pejabat Setingkat Pejabat Pimpinan Tinggi Pratama', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HK-11', 'fasilitatif', 'HK', 'HK.02.06', 711, 'Instruksi/Surat Edaran Pejabat Setingkat Pejabat Pimpinan Tinggi Pratama', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HK-12', 'fasilitatif', 'HK', 'HK.02.08', 712, 'Peraturan/Instruksi/Keputusan/Surat Edaran Kepala Kantor Pencarian dan Pertolongan/Kepala Balai Diklat', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HK-13', 'fasilitatif', 'HK', 'HK.02.08', 713, 'Peraturan/Keputusan/Instruksi/Edaran Kuasa Pengguna Anggaran', null, null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran berakhir', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HK-14', 'fasilitatif', 'HK', 'HK.03', 714, 'Nota Kesepahaman/MoU/Perjanjian Kerjasama', null, null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-HK-15', 'fasilitatif', 'HK', 'HK.02', 715, 'Surat Perintah', 'Surat perintah Kepala lembaga dan pejabat setingkat eselon I, II, III', 'Surat Perintah', 0, 'selama_berlaku', 'Selama berlaku', 1, '1 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HK-16', 'fasilitatif', 'HK', 'HK.02', 716, 'Standar/Pedoman/Prosedur Kerja/Petunjuk Pelaksanaan, Petunjuk Teknis', null, null, 0, 'selama_berlaku', 'Selama berlaku', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-HK-17', 'fasilitatif', 'HK', 'HK.06', 717, 'Sosialisasi/Penyuluhan/Pembinaan Hukum', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HK-18', 'fasilitatif', 'HK', 'HK.04', 718, 'Kasus/Sengketa Hukum', 'Pidana', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah keputusan berkekuatan hukum tetap dan dipenuhi hak dan kewajiban', 3, '3 Tahun', 'dinilai_kembali', 'Rahasia', null, 1],
        ['FAS-HK-19', 'fasilitatif', 'HK', 'HK.05', 719, 'Kasus/Sengketa Hukum', 'Perdata', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah keputusan berkekuatan hukum tetap dan dipenuhi hak dan kewajiban', 3, '3 Tahun', 'dinilai_kembali', 'Rahasia', null, 1],
        ['FAS-HK-20', 'fasilitatif', 'HK', 'HK.04', 720, 'Kasus/Sengketa Hukum', 'Tata Usaha Negara', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah keputusan berkekuatan hukum tetap dan dipenuhi hak dan kewajiban', 3, '3 Tahun', 'dinilai_kembali', 'Rahasia', null, 0],
        ['FAS-HK-21', 'fasilitatif', 'HK', 'HK.06', 721, 'Dokumentasi dan Informasi Hukum', 'Eksternal (Peraturan perundang-undangan yang dijadikan referensi)', null, 0, 'selama_berlaku', 'Selama berlaku', 1, '1 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-HK-22', 'fasilitatif', 'HK', 'HK.06', 722, 'Dokumentasi dan Informasi Hukum', 'Internal (Produk peraturan perundangan BNPP yang dijadikan referensi)', null, 0, 'selama_berlaku', 'Selama berlaku', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-HK-23', 'fasilitatif', 'HK', 'HK.07', 723, 'Bantuan Hukum/Konsultasi/Advokasi', null, null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah memperoleh keputusan berkekuatan hukum tetap', 3, '3 Tahun', 'dinilai_kembali', 'Rahasia', null, 1],
        ['FAS-HK-24', 'fasilitatif', 'HK', 'HK.08', 724, 'Hak atas Kekayaan Intelektual (HaKI)', 'Hak Cipta', null, 1, 'setelah_diperbarui', '1 Tahun setelah HaKI diperbarui', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-HK-25', 'fasilitatif', 'HK', 'HK.08', 725, 'Hak atas Kekayaan Intelektual (HaKI)', 'Hak Paten', null, 1, 'setelah_diperbarui', '1 Tahun setelah HKI diperbarui', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],

        // --- H. KEPEGAWAIAN (KP) ---
        ['FAS-KP-01', 'fasilitatif', 'KP', 'KP.01.01', 801, 'Formasi', 'Usulan kebutuhan pegawai', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-02', 'fasilitatif', 'KP', 'KP.01.01', 802, 'Formasi', 'Usulan permintaan formasi kepada Menpan dan RB dan Kepala BKN', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-03', 'fasilitatif', 'KP', 'KP.01.01', 803, 'Formasi', 'Persetujuan formasi dari Menpan dan RB', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-04', 'fasilitatif', 'KP', 'KP.01.01', 804, 'Formasi', 'Penetapan Formasi', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-05', 'fasilitatif', 'KP', 'KP.01.01', 805, 'Formasi', 'Penetapan Formasi Khusus', null, 2, 'setelah_ta_berakhir', '2 Tahun setelah tahun anggaran', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-06', 'fasilitatif', 'KP', 'KP.01.02', 806, 'Pengadaan Pegawai', 'Proses penerimaan pegawai (Pengumuman, Seleksi, SKD, SKB)', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah semua diangkat ASN', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-07', 'fasilitatif', 'KP', 'KP.01.02', 807, 'Pengadaan Pegawai', 'Penetapan pengumuman kelulusan', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah semua diangkat ASN', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-08', 'fasilitatif', 'KP', 'KP.01.02', 808, 'Pengadaan Pegawai', 'Berkas lamaran yang tidak diterima', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran berakhir', 0, '-', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-09', 'fasilitatif', 'KP', 'KP.01.03', 809, 'Pengangkatan CASN, ASN dan Tenaga Honorer', 'Nota usul pengangkatan', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah surat keputusan (SK) ditetapkan', 3, '3 Tahun', 'musnah', 'Terbatas', 'Musnah kecuali nota persetujuan masuk berkas perseorangan', 0],
        ['FAS-KP-10', 'fasilitatif', 'KP', 'KP.01.03', 810, 'Pengangkatan CASN, ASN dan Tenaga Honorer', 'Surat Keputusan CASN/ASN termasuk tenaga Honorer', null, 2, 'setelah_sk_ditetapkan', '2 Tahun setelah petikan SK ditetapkan', 3, '3 Tahun', 'berkas_perseorangan', 'Terbatas', null, 1],
        ['FAS-KP-11', 'fasilitatif', 'KP', 'KP.01.03', 811, 'Pengangkatan CASN, ASN dan Tenaga Honorer', 'Berita Acara Sumpah PNS', null, 0, 'setelah_sk_ditetapkan', '-', 0, '-', 'berkas_perseorangan', 'Terbatas', null, 0],
        ['FAS-KP-12', 'fasilitatif', 'KP', 'KP.02.01', 812, 'Pengembangan Pegawai', 'Kompetensi Sumber Daya Manusia', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-13', 'fasilitatif', 'KP', 'KP.02.01', 813, 'Pengembangan Pegawai', 'Pemetaan/Talent Mapping Pegawai', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KP-14', 'fasilitatif', 'KP', 'KP.02.02', 814, 'Pengembangan Pegawai', 'Pembinaan Mental', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-15', 'fasilitatif', 'KP', 'KP.02.03', 815, 'Pengembangan Pegawai', 'Ujian kompetensi', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-16', 'fasilitatif', 'KP', 'KP.02.01', 816, 'Pengembangan Pegawai', 'Sasaran Kinerja Pegawai (SKP) bagi ASN', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KP-17', 'fasilitatif', 'KP', 'KP.02.01', 817, 'Pengembangan Pegawai', 'Pakta Integritas Pegawai', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-18', 'fasilitatif', 'KP', 'KP.02.01', 818, 'Pengembangan Pegawai', 'Laporan Hasil Kekayaan Penyelenggara Negara (LHKPN)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'berkas_perseorangan', 'Terbatas', null, 0],
        ['FAS-KP-19', 'fasilitatif', 'KP', 'KP.02.01', 819, 'Pengembangan Pegawai', 'Penghargaan dan tanda jasa', null, 2, 'setelah_sk_ditetapkan', '2 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK masuk berkas perseorangan', 0],
        ['FAS-KP-20', 'fasilitatif', 'KP', 'KP.02.04', 820, 'Pengembangan Pegawai', 'Ijin Belajar / Kursus / Magang / Ujian Dinas', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-21', 'fasilitatif', 'KP', 'KP.02.05', 821, 'Pengembangan Pegawai', 'Ujian Penyesuaian Ijazah', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-22', 'fasilitatif', 'KP', 'KP.02.06', 822, 'Pengembangan Pegawai', 'Surat Tanda Tamat Pendidikan dan Latihan (STTPL) dan sertifikat', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'berkas_perseorangan', 'Biasa', null, 1],
        ['FAS-KP-23', 'fasilitatif', 'KP', 'KP.03.01', 823, 'Mutasi Pegawai', 'Alih Tugas (Mutasi Antar Instansi/Unit/Jabatan, Diperbantukan, Alih Status)', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK dan Nota Persetujuan masuk berkas perseorangan', 1],
        ['FAS-KP-24', 'fasilitatif', 'KP', 'KP.03.02', 824, 'Mutasi Pegawai', 'Mutasi Keluarga (Ijin Nikah/Cerai, Akta Lahir, Ket. Meninggal)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'berkas_perseorangan', 'Terbatas', null, 1],
        ['FAS-KP-25', 'fasilitatif', 'KP', 'KP.03.03', 825, 'Mutasi Pegawai', 'Kenaikan Gaji Berkala', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 0, '-', 'berkas_perseorangan', 'Terbatas', null, 1],
        ['FAS-KP-26', 'fasilitatif', 'KP', 'KP.03.04', 826, 'Mutasi Pegawai', 'Penyesuaian Masa Kerja', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'berkas_perseorangan', 'Biasa', null, 1],
        ['FAS-KP-27', 'fasilitatif', 'KP', 'KP.03.05', 827, 'Mutasi Pegawai', 'Kenaikan Pangkat/Golongan/Jabatan', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Nota Persetujuan dan SK masuk berkas perseorangan', 1],
        ['FAS-KP-28', 'fasilitatif', 'KP', 'KP.03.06', 828, 'Mutasi Pegawai', 'Pengangkatan dan Pemberhentian Dalam Jabatan Struktural', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK masuk berkas perseorangan', 1],
        ['FAS-KP-29', 'fasilitatif', 'KP', 'KP.03.07', 829, 'Mutasi Pegawai', 'Pengangkatan dan Pemberhentian Dalam Jabatan Fungsional', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'berkas_perseorangan', 'Biasa', null, 1],
        ['FAS-KP-30', 'fasilitatif', 'KP', 'KP.04', 830, 'Penilaian dan Disiplin', 'Penilaian Prestasi Kerja Pegawai', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KP-31', 'fasilitatif', 'KP', 'KP.04', 831, 'Penilaian dan Disiplin', 'Daftar Usul Penilaian Angka Kredit (DUPAK)', null, 1, 'setelah_ta_berakhir', '1 Tahun anggaran berjalan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK PAK masuk berkas perseorangan', 0],
        ['FAS-KP-32', 'fasilitatif', 'KP', 'KP.04', 832, 'Disiplin Pegawai', 'Daftar hadir, Rekapitulasi daftar hadir, Penggunaan seragam dinas', null, 1, 'setelah_ta_berakhir', '1 Tahun anggaran berjalan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali BAP masuk berkas perseorangan', 1],
        ['FAS-KP-33', 'fasilitatif', 'KP', 'KP.04', 833, 'Disiplin Pegawai', 'Panggilan permintaan keterangan, BAP, Hukuman disiplin ringan/sedang/berat', null, 1, 'setelah_ta_berakhir', '1 Tahun anggaran berjalan', 2, '2 Tahun', 'berkas_perseorangan', 'Terbatas', null, 0],
        ['FAS-KP-34', 'fasilitatif', 'KP', 'KP.04', 834, 'Penilaian dan Disiplin', 'Penyelesaian Keberatan Pegawai', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah memperoleh keputusan tetap', 2, '2 Tahun', 'berkas_perseorangan', 'Terbatas', null, 0],
        ['FAS-KP-35', 'fasilitatif', 'KP', 'KP.05', 835, 'Cuti', 'Cuti Besar', 'Cuti Besar', 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'berkas_perseorangan', 'Biasa', null, 0],
        ['FAS-KP-36', 'fasilitatif', 'KP', 'KP.05', 836, 'Cuti', 'Cuti Sakit, Cuti Bersalin, Cuti Tahunan', 'Cuti', 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pelaksanaan', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-37', 'fasilitatif', 'KP', 'KP.05', 837, 'Cuti', 'Cuti Alasan Penting', 'Cuti Alasan Penting', 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pelaksanaan', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-38', 'fasilitatif', 'KP', 'KP.05', 838, 'Cuti', 'Cuti Diluar Tanggungan Negara (CLTN)', 'CLTN', 3, 'setelah_selesai_tindak_lanjut', '3 Tahun setelah pelaksanaan', 1, '1 Tahun', 'berkas_perseorangan', 'Biasa', null, 0],
        ['FAS-KP-39', 'fasilitatif', 'KP', 'KP.06', 839, 'Administrasi Kepegawaian', 'Dokumentasi Identitas Pegawai (Karpeg/KPE, Karis/Karsu, LP2P/SPT/NPWP, LHKASN)', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah identitas ditetapkan', 2, '2 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-KP-40', 'fasilitatif', 'KP', 'KP.06', 840, 'Administrasi Kepegawaian', 'Data Kepegawaian: Daftar Urut Kepangkatan (DUK)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-41', 'fasilitatif', 'KP', 'KP.06', 841, 'Berkas Perseorangan/Personal File', 'Berkas Perseorangan Aparatur Sipil Negara (ASN)', null, 1, 'setelah_berhenti_pensiun', '1 Tahun setelah berhenti/pensiun', 9, '9 Tahun', 'musnah', 'Terbatas', 'Musnah, kecuali PPT Madya, pejabat lain dan ASN yang ditentukan Kepala Badan berjasa/terlibat peristiwa berskala nasional, Permanen', 0],
        ['FAS-KP-42', 'fasilitatif', 'KP', 'KP.06', 842, 'Berkas Perseorangan/Personal File', 'Berkas Perseorangan Kepala Badan Nasional Pencarian dan Pertolongan', null, 1, 'setelah_berhenti_pensiun', '1 Tahun setelah berhenti/pensiun', 4, '4 Tahun', 'permanen', 'Terbatas', null, 0],
        ['FAS-KP-43', 'fasilitatif', 'KP', 'KP.06', 843, 'Pendelegasian Wewenang', 'Surat Perintah Pelaksana Harian (Plh)', null, 1, 'sejak_diciptakan', '1 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-44', 'fasilitatif', 'KP', 'KP.06', 844, 'Pendelegasian Wewenang', 'Surat Perintah Pelaksana Tugas (Plt)', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-45', 'fasilitatif', 'KP', 'KP.07', 845, 'Kesejahteraan Pegawai', 'Tunjangan Keluarga', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-46', 'fasilitatif', 'KP', 'KP.07', 846, 'Kesejahteraan Pegawai', 'Tunjangan Kebutuhan Pokok', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah tahun anggaran', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-47', 'fasilitatif', 'KP', 'KP.07', 847, 'Kesejahteraan Pegawai', 'Tunjangan Jabatan', null, 0, 'selama_berlaku', 'Selama menduduki jabatan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah, kecuali SK masuk berkas perseorangan', 0],
        ['FAS-KP-48', 'fasilitatif', 'KP', 'KP.07', 848, 'Kesejahteraan Pegawai', 'Tunjangan Risiko Bahaya Penyelenggaraan Pencarian dan Pertolongan', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-49', 'fasilitatif', 'KP', 'KP.07', 849, 'Kesejahteraan Pegawai', 'Tunjangan Kinerja', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-50', 'fasilitatif', 'KP', 'KP.07', 850, 'Kesejahteraan Pegawai', 'Layanan Asuransi Kesehatan, Tabungan Perumahan, Bantuan Sosial, Angkutan Pegawai, Konsumsi', null, 2, 'sejak_diciptakan', '2 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-51', 'fasilitatif', 'KP', 'KP.08', 851, 'Pemberhentian Pegawai', 'Dengan Hormat', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK masuk berkas perseorangan', 1],
        ['FAS-KP-52', 'fasilitatif', 'KP', 'KP.08', 852, 'Pemberhentian Pegawai', 'Tidak Dengan Hormat', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Terbatas', 'Musnah kecuali SK masuk berkas perseorangan', 0],
        ['FAS-KP-53', 'fasilitatif', 'KP', 'KP.08', 853, 'Pemberhentian Pegawai', 'Pemberhentian dan Penetapan pensiun Pegawai/Janda/Duda/PNS yang Tewas', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK masuk berkas perseorangan', 0],
        ['FAS-KP-54', 'fasilitatif', 'KP', 'KP.08', 854, 'Pemberhentian Pegawai', 'Meninggal Dunia', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah SK ditetapkan', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali SK masuk berkas perseorangan', 0],
        ['FAS-KP-55', 'fasilitatif', 'KP', 'KP.09', 855, 'Organisasi Non Kedinasan', 'KORPRI', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah identitas terbit', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-KP-56', 'fasilitatif', 'KP', 'KP.09', 856, 'Organisasi Non Kedinasan', 'Dharma Wanita', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah identitas terbit', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-KP-57', 'fasilitatif', 'KP', 'KP.09', 857, 'Organisasi Non Kedinasan', 'Koperasi', null, 1, 'setelah_sk_ditetapkan', '1 Tahun setelah identitas terbit', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],

        // --- I. PENDIDIKAN DAN PELATIHAN (DL) ---
        ['FAS-DL-01', 'fasilitatif', 'DL', 'DL.01', 901, 'Pelatihan', 'Prajabatan', null, 1, 'setelah_sertifikat', '1 Tahun setelah Sertifikat terbit', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Sertifikat masuk berkas perseorangan', 1],
        ['FAS-DL-02', 'fasilitatif', 'DL', 'DL.01', 902, 'Pelatihan', 'Penjenjangan Jabatan Struktural (Diklatpim Tingkat I, II, III, IV)', null, 1, 'setelah_sertifikat', '1 Tahun setelah Sertifikat terbit', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Sertifikat masuk berkas perseorangan', 0],
        ['FAS-DL-03', 'fasilitatif', 'DL', 'DL.01', 903, 'Pelatihan', 'Penjenjangan Jabatan Fungsional', null, 1, 'setelah_sertifikat', '1 Tahun setelah Sertifikat terbit', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Sertifikat masuk berkas perseorangan', 0],
        ['FAS-DL-04', 'fasilitatif', 'DL', 'DL.01', 904, 'Pelatihan', 'Bimbingan Teknis', null, 1, 'setelah_sertifikat', '1 Tahun setelah Sertifikat terbit', 2, '2 Tahun', 'musnah', 'Biasa', 'Musnah kecuali Sertifikat masuk berkas perseorangan', 0],
        ['FAS-DL-05', 'fasilitatif', 'DL', 'DL.02', 905, 'Kebutuhan Diklat', 'Analisa Diklat', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-DL-06', 'fasilitatif', 'DL', 'DL.02', 906, 'Kebutuhan Diklat', 'Kurikulum dan Silabus', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-DL-07', 'fasilitatif', 'DL', 'DL.02', 907, 'Kebutuhan Diklat', 'Pengembangan', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DL-08', 'fasilitatif', 'DL', 'DL.02', 908, 'Kebutuhan Diklat', 'Evaluasi Diklat', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-DL-09', 'fasilitatif', 'DL', 'DL.03', 909, 'Penyelenggaraan Diklat', 'Diklat Substantif', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pemeriksaan', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-DL-10', 'fasilitatif', 'DL', 'DL.03', 910, 'Penyelenggaraan Diklat', 'Diklat Fasilitatif', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pemeriksaan', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DL-11', 'fasilitatif', 'DL', 'DL.03', 911, 'Penyelenggaraan Diklat', 'Registrasi sertifikat/STTPL Peserta Diklat & Buku induk registrasi sertifikat', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak digunakan', 1, '1 Tahun', 'dinilai_kembali', 'Biasa', null, 0],

        // --- J. ORGANISASI DAN TATA LAKSANA (OT) ---
        ['FAS-OT-01', 'fasilitatif', 'OT', 'OT.01', 1001, 'Struktur Organisasi', 'Pembentukan, Perubahan, Pembubaran', null, 0, 'selama_berlaku', 'Selama masih berlaku', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-OT-02', 'fasilitatif', 'OT', 'OT.05', 1002, 'Nomenklatur Jabatan/Uraian Jabatan dan Tata Kerja', null, null, 0, 'selama_berlaku', 'Selama masih berlaku', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-OT-03', 'fasilitatif', 'OT', 'OT.02', 1003, 'Analisis Jabatan dan Beban Kerja', 'Analisis Jabatan Struktural/Fungsional Tertentu/Fungsional Umum', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak berlaku', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-OT-04', 'fasilitatif', 'OT', 'OT.04', 1004, 'Analisis Beban Kerja', 'Analisis Beban Kerja Struktural/Fungsional Tertentu/Fungsional Umum', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak berlaku', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 1],
        ['FAS-OT-05', 'fasilitatif', 'OT', 'OT.08', 1005, 'Evaluasi Kelembagaan', null, null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-OT-06', 'fasilitatif', 'OT', 'OT.03', 1006, 'Standar Kompetensi Struktural dan Jabatan Pelaksana', null, null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak berlaku', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-OT-07', 'fasilitatif', 'OT', 'OT.06', 1007, 'Ketatalaksanaan', 'Proses Bisnis/Mekanisme Kerja', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-OT-08', 'fasilitatif', 'OT', 'OT.06', 1008, 'Ketatalaksanaan', 'Standar Operasional Prosedur (SOP) Teknis & Administratif', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak berlaku', 2, '2 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-OT-09', 'fasilitatif', 'OT', 'OT.06', 1009, 'Ketatalaksanaan', 'Pembakuan Sarana Kerja (Logo, lambang BNPP & Seragam kerja)', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-OT-10', 'fasilitatif', 'OT', 'OT.07', 1010, 'Internalisasi Reformasi Birokrasi', 'Perumusan reformasi birokrasi (Road map reformasi birokrasi)', null, 2, 'sejak_diciptakan', '2 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-OT-11', 'fasilitatif', 'OT', 'OT.07', 1011, 'Internalisasi Reformasi Birokrasi', 'Pelaksanaan reformasi birokrasi', null, 2, 'sejak_diciptakan', '2 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-OT-12', 'fasilitatif', 'OT', 'OT.07', 1012, 'Internalisasi Reformasi Birokrasi', 'Evaluasi reformasi birokrasi', null, 2, 'sejak_diciptakan', '2 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],

        // --- K. PENGAWASAN (PS) ---
        ['FAS-PS-01', 'fasilitatif', 'PS', 'PS.01', 1101, 'Kebijakan Pengawasan', 'Rencana Strategis Pengawasan', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah anggaran berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-PS-02', 'fasilitatif', 'PS', 'PS.01', 1102, 'Kebijakan Pengawasan', 'Rencana Kerja Tahunan & Rencana Kinerja Tahunan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-03', 'fasilitatif', 'PS', 'PS.01', 1103, 'Kebijakan Pengawasan', 'Penetapan Kinerja Tahunan', null, 1, 'setelah_ta_berakhir', '1 Tahun setelah anggaran berakhir', 5, '5 Tahun', 'permanen', 'Biasa', null, 0],
        ['FAS-PS-04', 'fasilitatif', 'PS', 'PS.01', 1104, 'Kebijakan Pengawasan', 'Rakor Pengawasan Tingkat Nasional', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-05', 'fasilitatif', 'PS', 'PS.01', 1105, 'Kebijakan Pengawasan', 'Kerjasama Pengawasan', null, 0, 'selama_berlaku', 'Selama masih berlaku', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-06', 'fasilitatif', 'PS', 'PS.01', 1106, 'Pelaksanaan Pengawasan', 'LHA, LHR, LHPO, LHE, LA yang memerlukan tindak lanjut', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 3, '3 Tahun', 'dinilai_kembali', 'Terbatas', null, 0],
        ['FAS-PS-07', 'fasilitatif', 'PS', 'PS.01', 1107, 'Pelaksanaan Pengawasan', 'LHA, LHR, LHPO, LHE, LA yang tidak memerlukan tindak lanjut', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-08', 'fasilitatif', 'PS', 'PS.01', 1108, 'Pelaksanaan Pengawasan', 'LHA Investigasi mengandung unsur TPK yang memerlukan tindak lanjut', null, 2, 'setelah_selesai_tindak_lanjut', '2 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 5, '5 Tahun', 'dinilai_kembali', 'Rahasia', null, 0],
        ['FAS-PS-09', 'fasilitatif', 'PS', 'PS.01', 1109, 'Pelaksanaan Pengawasan', 'Laporan Perkembangan Penanganan Surat Pengaduan Masyarakat', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Terbatas', 'Musnah kecuali terkait permasalahan hukum, Dinilai kembali', 0],
        ['FAS-PS-10', 'fasilitatif', 'PS', 'PS.01', 1110, 'Pelaksanaan Pengawasan', 'Laporan Pemutakhiran Data', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-11', 'fasilitatif', 'PS', 'PS.01', 1111, 'Pelaksanaan Pengawasan', 'Laporan Perkembangan Barang Milik Negara', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-PS-12', 'fasilitatif', 'PS', 'PS.01', 1112, 'Pelaksanaan Pengawasan', 'Laporan Kegiatan Pendampingan Penyusunan Laporan Keuangan dan Reviu', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-13', 'fasilitatif', 'PS', 'PS.01', 1113, 'Pelaksanaan Pengawasan', 'Good Corporate Governance (GCG)', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-PS-14', 'fasilitatif', 'PS', 'PS.02', 1114, 'Audit', 'Audit Kinerja', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah selesai tindak lanjut', 5, '5 Tahun', 'musnah', 'Terbatas', null, 1],
        ['FAS-PS-15', 'fasilitatif', 'PS', 'PS.02', 1115, 'Audit', 'Audit Keuangan', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah selesai tindak lanjut', 5, '5 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-PS-16', 'fasilitatif', 'PS', 'PS.02', 1116, 'Audit', 'Audit BMN', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah selesai tindak lanjut', 5, '5 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-PS-17', 'fasilitatif', 'PS', 'PS.02', 1117, 'Audit', 'Reviu', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah selesai tindak lanjut', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-18', 'fasilitatif', 'PS', 'PS.02', 1118, 'Audit', 'Evaluasi', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah selesai tindak lanjut', 5, '5 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-19', 'fasilitatif', 'PS', 'PS.02', 1119, 'Audit', 'Audit Dengan Tujuan Tertentu', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah selesai tindak lanjut', 5, '5 Tahun', 'dinilai_kembali', 'Rahasia', null, 0],
        ['FAS-PS-20', 'fasilitatif', 'PS', 'PS.02', 1120, 'Audit', 'Pendampingan/Konseling', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-21', 'fasilitatif', 'PS', 'PS.03', 1121, 'Pemantauan Tindak Lanjut', 'Tindak lanjut Eksternal', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah tindak lanjut pemeriksaan selesai', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-PS-22', 'fasilitatif', 'PS', 'PS.03', 1122, 'Pemantauan Tindak Lanjut', 'Tindak lanjut Pengawasan APIP', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah tindak lanjut pengawasan APIP selesai', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-23', 'fasilitatif', 'PS', 'PS.03', 1123, 'Pemantauan Tindak Lanjut', 'Sistem Informasi Pengawasan', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-24', 'fasilitatif', 'PS', 'PS.04', 1124, 'Pengawasan Melekat', 'Pengaduan APIP', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah tindak lanjut pengaduan APIP selesai', 3, '3 Tahun', 'musnah', 'Rahasia', null, 1],
        ['FAS-PS-25', 'fasilitatif', 'PS', 'PS.04', 1125, 'Pengawasan Melekat', 'Whistle Blowing System (WBS)', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah tindak lanjut WBS selesai', 3, '3 Tahun', 'musnah', 'Rahasia', null, 0],
        ['FAS-PS-26', 'fasilitatif', 'PS', 'PS.04', 1126, 'Pengawasan Melekat', 'Pengendalian Gratifikasi', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pelaporan', 3, '3 Tahun', 'musnah', 'Terbatas', null, 0],
        ['FAS-PS-27', 'fasilitatif', 'PS', 'PS.05', 1127, 'Sistem Pengendalian Intern', 'Pembinaan Anti Korupsi (Sosialisasi, WBK/WBBM, LHKPN, LHKASN, Saber pungli)', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah pelaporan', 4, '4 Tahun', 'musnah', 'Terbatas', 'Musnah kecuali rekomendasi WBK/WBBM, LHKPN, LHKASN Dinilai kembali', 1],
        ['FAS-PS-28', 'fasilitatif', 'PS', 'PS.05', 1128, 'Sistem Pengendalian Intern', 'Penguatan Pengawasan', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-PS-29', 'fasilitatif', 'PS', 'PS.05', 1129, 'Sistem Pengendalian Intern', 'Pembinaan Reformasi Birokrasi', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],

        // --- L. DATA DAN INFORMASI (DI) ---
        ['FAS-DI-01', 'fasilitatif', 'DI', 'DI.02', 1201, 'Rencana Strategis/Master Plan Pembangunan Sistem Informasi (SIM)', null, null, 0, 'selama_berlaku', 'Selama berlaku', 5, '5 Tahun', 'permanen', 'Biasa', null, 1],
        ['FAS-DI-02', 'fasilitatif', 'DI', 'DI.01', 1202, 'Pelayanan Informasi', 'Pengumpulan Data', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['FAS-DI-03', 'fasilitatif', 'DI', 'DI.01', 1203, 'Pelayanan Informasi', 'Pengolahan Data', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-04', 'fasilitatif', 'DI', 'DI.01', 1204, 'Pelayanan Informasi', 'Penyajian Data', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-05', 'fasilitatif', 'DI', 'DI.01', 1205, 'Pelayanan Informasi', 'Penyajian Informasi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-06', 'fasilitatif', 'DI', 'DI.02', 1206, 'Sistem Informasi', 'Teknologi Informasi', null, 1, 'sejak_diciptakan', '1 Tahun', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-DI-07', 'fasilitatif', 'DI', 'DI.02', 1207, 'Sistem Informasi', 'Rancangan Teknologi Informasi (perencanaan aplikasi, infrastruktur, road map IT)', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak digunakan', 5, '5 Tahun', 'dinilai_kembali', 'Biasa', null, 0],
        ['FAS-DI-08', 'fasilitatif', 'DI', 'DI.02', 1208, 'Sistem Informasi', 'Inventarisasi Teknologi Informasi', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah dilaksanakan', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-09', 'fasilitatif', 'DI', 'DI.02', 1209, 'Sistem Informasi', 'Pemeliharaan Teknologi Informasi', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-10', 'fasilitatif', 'DI', 'DI.02', 1210, 'Sistem Informasi', 'Layanan back up data digital', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'dinilai_kembali', 'Terbatas', null, 0],
        ['FAS-DI-11', 'fasilitatif', 'DI', 'DI.02', 1211, 'Sistem Informasi', 'Monitoring Teknologi Informasi', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-12', 'fasilitatif', 'DI', 'DI.02', 1212, 'Sistem Informasi', 'Lisensi (perangkat keras, perangkat lunak, permohonan lisensi)', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbaharui', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-13', 'fasilitatif', 'DI', 'DI.02', 1213, 'Sistem Informasi', 'Sewa Layanan (bandwidth, website, domain)', null, 1, 'setelah_tidak_berlaku', '1 Tahun setelah tidak digunakan', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['FAS-DI-14', 'fasilitatif', 'DI', 'DI.02', 1214, 'Sistem Informasi', 'Dokumen hosting (formulir permintaan, uji kelayakan, laporan pelaksanaan)', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'dinilai_kembali', 'Biasa', null, 0],

        // =========================================================================
        // LAMPIRAN II: JADWAL RETENSI ARSIP SUBSTANTIF (7 BIDANG)
        // =========================================================================

        // --- A. KEBIJAKAN (KBJ) ---
        ['SUB-KBJ-01', 'substantif', 'KBJ', null, 2001, 'Rumusan Kebijakan Bidang OPS, KSG, BNG, BNP, SP dan KOM', 'Pengkajian, Penyiapan, Perumusan, Masukan/Dukungan, Penetapan dalam Bentuk NSPK', null, 2, 'setelah_tidak_berlaku', '2 Tahun setelah tidak berlaku', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],

        // --- B. OPERASI PENCARIAN DAN PERTOLONGAN (OPS) ---
        ['SUB-OPS-01', 'substantif', 'OPS', 'OPS.01.01', 2101, 'Perencanaan dan Standardisasi Operasi', 'Perencanaan, Pengembangan dan Evaluasi Operasi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-OPS-02', 'substantif', 'OPS', 'OPS.01.02', 2102, 'Perencanaan dan Standardisasi Operasi', 'Standardisasi Operasi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-OPS-03', 'substantif', 'OPS', 'OPS.02', 2103, 'Penyelenggaraan Operasi Pencarian dan Pertolongan', 'Pengerahan Potensi Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali peristiwa berskala nasional permanen', 1],
        ['SUB-OPS-04', 'substantif', 'OPS', 'OPS.02', 2104, 'Penyelenggaraan Operasi Pencarian dan Pertolongan', 'Pengendalian Operasi Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali peristiwa berskala nasional permanen', 0],
        ['SUB-OPS-05', 'substantif', 'OPS', 'OPS.02', 2105, 'Penyelenggaraan Operasi Pencarian dan Pertolongan', 'Evaluasi Operasi Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali peristiwa berskala nasional permanen', 0],
        ['SUB-OPS-06', 'substantif', 'OPS', 'OPS.03', 2106, 'Dukungan Operasi Pencarian dan Pertolongan', 'Dokumen penggantian biaya operasi', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-OPS-07', 'substantif', 'OPS', 'OPS.03', 2107, 'Dukungan Operasi Pencarian dan Pertolongan', 'Laporan verifikasi biaya operasi', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah UU pertanggungjawaban APBN disahkan dan tindak lanjut hasil pemeriksaan selesai', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-OPS-08', 'substantif', 'OPS', 'OPS.03', 2108, 'Dukungan Operasi Pencarian dan Pertolongan', 'Surat perintah asistensi operasi', 'Surat Perintah', 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-OPS-09', 'substantif', 'OPS', 'OPS.03', 2109, 'Dukungan Operasi Pencarian dan Pertolongan', 'Pelaksanaan Dukungan Operasi', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],

        // --- C. KESIAPSIAGAAN (KSG) ---
        ['SUB-KSG-01', 'substantif', 'KSG', 'KSG.01', 2201, 'Perencanaan dan Standardisasi Siaga dan Latihan', 'Perencanaan, Pengembangan dan Evaluasi Siaga dan Latihan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-KSG-02', 'substantif', 'KSG', 'KSG.01', 2202, 'Perencanaan dan Standardisasi Siaga dan Latihan', 'Standardisasi Siaga dan Latihan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-KSG-03', 'substantif', 'KSG', 'KSG.02.01', 2203, 'Pelaksanaan Kesiapsiagaan dan Latihan', 'Siaga (Laporan Harian, Bulanan, Tahunan, Evaluasi)', null, 1, 'sejak_diciptakan', '1 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-KSG-04', 'substantif', 'KSG', 'KSG.02.02', 2204, 'Pelaksanaan Kesiapsiagaan dan Latihan', 'Latihan Dalam dan Luar Negeri (Lokal, Nasional, Internasional)', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-KSG-05', 'substantif', 'KSG', 'KSG.03', 2205, 'Pelaksanaan Kesiapsiagaan dan Latihan', 'Pengelolaan Fasilitas Siaga dan Latihan', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],

        // --- D. SISTEM KOMUNIKASI (KOM) ---
        ['SUB-KOM-01', 'substantif', 'KOM', 'KOM.01', 2301, 'Perencanaan Pengembangan dan Standardisasi Komunikasi', 'Perencanaan dan Pengembangan Sistem Komunikasi (Analisa Kebutuhan)', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-KOM-02', 'substantif', 'KOM', 'KOM.01', 2302, 'Perencanaan Pengembangan dan Standardisasi Komunikasi', 'Standardisasi dan Evaluasi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-KOM-03', 'substantif', 'KOM', 'KOM.02', 2303, 'Operasi Komunikasi', 'Dukungan Komunikasi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-KOM-04', 'substantif', 'KOM', 'KOM.02', 2304, 'Sertifikasi Pemancar Sinyal Marabahaya', 'Registrasi beacon (ELT/EPIRB/PLB)', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-KOM-05', 'substantif', 'KOM', 'KOM.02', 2305, 'Sertifikasi Pemancar Sinyal Marabahaya', 'Proses Pengujian', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-KOM-06', 'substantif', 'KOM', 'KOM.02', 2306, 'Sertifikasi Pemancar Sinyal Marabahaya', 'Data sertifikat/Surat Keterangan pemancar sinyal marabahaya', null, 1, 'sejak_diciptakan', '1 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['SUB-KOM-07', 'substantif', 'KOM', 'KOM.03', 2307, 'Inventarisasi dan Pemeliharaan Perangkat Komunikasi', 'Inventarisasi peralatan komunikasi', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 1, '1 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-KOM-08', 'substantif', 'KOM', 'KOM.03', 2308, 'Inventarisasi dan Pemeliharaan Perangkat Komunikasi', 'Pemeliharaan peralatan komunikasi', null, 1, 'sejak_diciptakan', '1 Tahun', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],

        // --- E. SARANA PRASARANA (SP) ---
        ['SUB-SP-01', 'substantif', 'SP', 'SP.01', 2401, 'Perencanaan dan Standardisasi Sarana dan Prasarana', 'Perencanaan dan Analisa Kebutuhan (Kajian & Spesifikasi Rencana Peralatan)', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-SP-02', 'substantif', 'SP', 'SP.01', 2402, 'Perencanaan dan Standardisasi Sarana dan Prasarana', 'Standardisasi Spesifikasi Sarana dan Prasarana', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-SP-03', 'substantif', 'SP', 'SP.01', 2403, 'Perencanaan dan Standardisasi Sarana dan Prasarana', 'Inventarisasi Sarana dan Prasarana', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 1, '1 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-SP-04', 'substantif', 'SP', 'SP.02', 2404, 'Dukungan Sarana Prasarana', 'Dukungan perbekalan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-SP-05', 'substantif', 'SP', 'SP.02', 2405, 'Dukungan Sarana Prasarana', 'Dukungan sarana prasarana', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-SP-06', 'substantif', 'SP', 'SP.03', 2406, 'Pemeliharaan Sarana dan Prasarana Darat, Laut, Udara dan Peralatan SAR', 'Manual Book', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-SP-07', 'substantif', 'SP', 'SP.03', 2407, 'Pemeliharaan Sarana dan Prasarana Darat, Laut, Udara dan Peralatan SAR', 'Jadwal Pemeliharaan', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-SP-08', 'substantif', 'SP', 'SP.03', 2408, 'Pemeliharaan Sarana dan Prasarana Darat, Laut, Udara dan Peralatan SAR', 'Laporan Pemeliharaan', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],

        // --- F. BINA TENAGA (BNG) ---
        ['SUB-BNG-01', 'substantif', 'BNG', 'BNG.01', 2501, 'Perencanaan Pendidikan dan Pelatihan Tenaga', 'Kurikulum dan Silabus', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'permanen', 'Biasa', null, 1],
        ['SUB-BNG-02', 'substantif', 'BNG', 'BNG.01', 2502, 'Perencanaan Pendidikan dan Pelatihan Tenaga', 'Penyelenggaraan pendidikan dan pelatihan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-03', 'substantif', 'BNG', 'BNG.01', 2503, 'Perencanaan Pendidikan dan Pelatihan Tenaga', 'Laporan penyelenggaraan diklat', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-04', 'substantif', 'BNG', 'BNG.01', 2504, 'Perencanaan Pendidikan dan Pelatihan Tenaga', 'Evaluasi dan Monitoring', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-05', 'substantif', 'BNG', 'BNG.01', 2505, 'Pengembangan dan Standardisasi Tenaga SAR', 'Perencanaan dan Pengembangan Tenaga Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-06', 'substantif', 'BNG', 'BNG.01', 2506, 'Pengembangan dan Standardisasi Tenaga SAR', 'Standardisasi Tenaga Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-07', 'substantif', 'BNG', 'BNG.02.01', 2507, 'Pengelolaan Tenaga', 'Penyiapan Tenaga (Laporan & Monev pembinaan tenaga)', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-BNG-08', 'substantif', 'BNG', 'BNG.02.01', 2508, 'Pengelolaan Tenaga', 'Database tenaga pencarian dan pertolongan', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 3, '3 Tahun', 'permanen', 'Biasa', null, 0],
        ['SUB-BNG-09', 'substantif', 'BNG', 'BNG.02.01', 2509, 'Pengelolaan Tenaga', 'Pengawakan sarana SAR', null, 1, 'sejak_diciptakan', '1 Tahun', 2, '2 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-10', 'substantif', 'BNG', 'BNG.02.02', 2510, 'Pengelolaan Tenaga', 'Sertifikasi Tenaga', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali copy sertifikat dan data pemegang/register sertifikat, Permanen', 1],
        ['SUB-BNG-11', 'substantif', 'BNG', 'BNG.02.03', 2511, 'Pembinaan Jabatan Fungsional', 'Bimbingan teknis jabatan fungsional', null, 1, 'sejak_diciptakan', '1 Tahun', 4, '4 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-BNG-12', 'substantif', 'BNG', 'BNG.02.03', 2512, 'Pembinaan Jabatan Fungsional', 'Berkas Daftar Usulan Penetapan Angka Kredit (DUPAK)', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah penilaian', 4, '4 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNG-13', 'substantif', 'BNG', 'BNG.02.03', 2513, 'Pembinaan Jabatan Fungsional', 'Penetapan Angka Kredit (PAK)', null, 1, 'setelah_selesai_tindak_lanjut', '1 Tahun setelah penilaian', 2, '2 Tahun', 'berkas_perseorangan', 'Biasa', null, 0],
        ['SUB-BNG-14', 'substantif', 'BNG', 'BNG.02.03', 2514, 'Pembinaan Jabatan Fungsional', 'Database jabatan fungsional', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali master data base jafung, Permanen', 0],

        // --- G. BINA POTENSI (BNP) ---
        ['SUB-BNP-01', 'substantif', 'BNP', 'BNP.01', 2601, 'Perencanaan Pelatihan Potensi SAR', 'Kurikulum dan Silabus', null, 1, 'setelah_diperbarui', '1 Tahun setelah diperbarui', 3, '3 Tahun', 'permanen', 'Biasa', null, 1],
        ['SUB-BNP-02', 'substantif', 'BNP', 'BNP.02.01', 2602, 'Perencanaan Pelatihan Potensi SAR', 'Penyelenggaraan pelatihan potensi pencarian dan pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
        ['SUB-BNP-03', 'substantif', 'BNP', 'BNP.02.01', 2603, 'Perencanaan Pelatihan Potensi SAR', 'Laporan pelatihan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNP-04', 'substantif', 'BNP', 'BNP.02.01', 2604, 'Perencanaan Pelatihan Potensi SAR', 'Evaluasi dan Monitoring', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNP-05', 'substantif', 'BNP', 'BNP.01', 2605, 'Pengembangan dan Standardisasi Potensi SAR', 'Perencanaan dan Pengembangan Tenaga/Potensi Pencarian dan Pertolongan', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNP-06', 'substantif', 'BNP', 'BNP.01', 2606, 'Pengembangan dan Standardisasi Potensi SAR', 'Standardisasi Potensi', null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 0],
        ['SUB-BNP-07', 'substantif', 'BNP', 'BNP.02.02', 2607, 'Pengembangan dan Standardisasi Potensi SAR', 'Sertifikasi Potensi (Uji kompetensi & Database sertifikasi potensi)', null, 2, 'setelah_diperbarui', '2 Tahun setelah diperbarui', 3, '3 Tahun', 'musnah', 'Biasa', 'Musnah kecuali copy sertifikat dan data pemegang/register sertifikat, Permanen', 1],
        ['SUB-BNP-08', 'substantif', 'BNP', 'BNP.03', 2608, 'Pemasyarakatan Pencarian dan Pertolongan (Sosialisasi dan Penyuluhan)', null, null, 2, 'sejak_diciptakan', '2 Tahun', 3, '3 Tahun', 'musnah', 'Biasa', null, 1],
    ];

    // Map any kode_klasifikasi that might not exist in klasifikasi_arsip to NULL safely
    $existingKlas = [];
    foreach ($pdo->query('SELECT kode FROM klasifikasi_arsip')->fetchAll(PDO::FETCH_COLUMN) as $k) {
        $existingKlas[strtoupper(trim((string) $k))] = (string) $k;
    }

    $upsertStmt = $pdo->prepare(<<<'SQL'
INSERT INTO master_jra (
    kode_seri, jenis_jra, grup_primer, kode_klasifikasi, urutan_pedoman,
    nama_seri, sub_seri, kata_kunci_kategori,
    retensi_aktif_tahun, retensi_aktif_pemicu, retensi_aktif_teks,
    retensi_inaktif_tahun, retensi_inaktif_teks,
    nasib_akhir, skkaad_default, keterangan_jra, is_default_for_kode, is_active
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
ON DUPLICATE KEY UPDATE
    jenis_jra = VALUES(jenis_jra),
    grup_primer = VALUES(grup_primer),
    kode_klasifikasi = VALUES(kode_klasifikasi),
    urutan_pedoman = VALUES(urutan_pedoman),
    nama_seri = VALUES(nama_seri),
    sub_seri = VALUES(sub_seri),
    kata_kunci_kategori = VALUES(kata_kunci_kategori),
    retensi_aktif_tahun = VALUES(retensi_aktif_tahun),
    retensi_aktif_pemicu = VALUES(retensi_aktif_pemicu),
    retensi_aktif_teks = VALUES(retensi_aktif_teks),
    retensi_inaktif_tahun = VALUES(retensi_inaktif_tahun),
    retensi_inaktif_teks = VALUES(retensi_inaktif_teks),
    nasib_akhir = VALUES(nasib_akhir),
    skkaad_default = VALUES(skkaad_default),
    keterangan_jra = VALUES(keterangan_jra),
    is_default_for_kode = VALUES(is_default_for_kode)
SQL);

    $pdo->beginTransaction();
    try {
        foreach ($series as $row) {
            $kodeKlas = $row[3];
            if ($kodeKlas !== null) {
                $norm = strtoupper(trim((string) $kodeKlas));
                $kodeKlas = $existingKlas[$norm] ?? null;
            }
            $upsertStmt->execute([
                $row[0],
                $row[1],
                $row[2],
                $kodeKlas,
                $row[4],
                $row[5],
                $row[6],
                $row[7],
                $row[8],
                $row[9],
                $row[10],
                $row[11],
                $row[12],
                $row[13],
                $row[14],
                $row[15],
                $row[16],
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // Optional: Copy official PED-1/2020 PDF into uploads/acuan_keuangan/ if local source exists
    $sourcePdf = '/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183537_755c8fe5.pdf';
    if (is_file($sourcePdf) && is_readable($sourcePdf) && class_exists('DokumenAcuanModel')) {
        $chkAcuan = $pdo->prepare(
            "SELECT file_path FROM keuangan_dokumen_acuan
             WHERE modul = 'master_jra' AND tahun_anggaran = 2020 AND nomor_dokumen = 'PED-1/2020'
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
                DokumenAcuanModel::MODUL_MASTER_JRA,
                2020,
                'Pedoman JRA BNPP Nomor PED-1 Tahun 2020',
                'PED-1/2020',
                $sourcePdf,
                'PED-1_2020_JRA.pdf',
                null
            );
        }
    }

    // Synchronize initial id_jra and 3-stage retention dates on backfilled arsip_berkas rows (where id_jra IS NULL)
    if (class_exists('MasterJraModel')) {
        $eventTriggers = [
            'selama_berlaku',
            'setelah_tidak_berlaku',
            'setelah_selesai_tindak_lanjut',
            'setelah_diperbarui',
            'setelah_berhenti_pensiun',
        ];
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
        $jraModel = new MasterJraModel($pdo);

        $berkasRows = $pdo->query(
            'SELECT b.id_berkas, b.kode_klasifikasi, b.status_berkas, b.tgl_mulai_berkas, b.tgl_tutup_berkas,
                    (SELECT MAX(d.tgl_surat) FROM documents d WHERE d.id_berkas = b.id_berkas) AS max_tgl_surat,
                    (SELECT d.kategori FROM documents d WHERE d.id_berkas = b.id_berkas ORDER BY d.no_item_arsip ASC, d.id_doc ASC LIMIT 1) AS sample_kategori
             FROM arsip_berkas b
             WHERE b.id_jra IS NULL'
        )->fetchAll(PDO::FETCH_ASSOC);

        $updBerkas = $pdo->prepare(
            'UPDATE arsip_berkas
             SET id_jra = ?,
                 retensi_aktif_tahun = ?,
                 retensi_inaktif_tahun = ?,
                 retensi_aktif_pemicu = ?,
                 tgl_akhir_aktif = ?,
                 tgl_akhir_inaktif = ?,
                 nasib_akhir = ?,
                 status_penyusutan = ?
             WHERE id_berkas = ?'
        );
        $updDocs = $pdo->prepare(
            'UPDATE documents
             SET id_jra = ?,
                 tgl_retensi = ?,
                 tgl_retensi_inaktif = ?,
                 nasib_akhir = ?,
                 status_retensi = ?
             WHERE id_berkas = ?'
        );

        $pdo->beginTransaction();
        try {
            foreach ($berkasRows as $b) {
                $idBerkas = (int) $b['id_berkas'];
                $matches = $jraModel->findByKodeAndKategori(
                    (string) ($b['kode_klasifikasi'] ?? ''),
                    (string) ($b['sample_kategori'] ?? '')
                );
                if ($matches === []) {
                    continue;
                }
                $jra = $matches[0];
                $aktifTahun = (int) $jra['retensi_aktif_tahun'];
                $inaktifTahun = (int) $jra['retensi_inaktif_tahun'];
                $pemicu = (string) $jra['retensi_aktif_pemicu'];
                $nasib = (string) $jra['nasib_akhir'];
                $statusBerkas = (string) ($b['status_berkas'] ?? 'terbuka');
                $maxSurat = trim((string) ($b['max_tgl_surat'] ?? ''));
                $tglDasar = preg_match('/^\d{4}-\d{2}-\d{2}$/', $maxSurat) === 1
                    ? $maxSurat
                    : (string) $b['tgl_mulai_berkas'];
                $tglTutup = trim((string) ($b['tgl_tutup_berkas'] ?? ''));

                $tglAkhirAktif = null;
                if (in_array($pemicu, $eventTriggers, true)) {
                    if ($statusBerkas === 'tertutup' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglTutup) === 1) {
                        $dt = new DateTimeImmutable($tglTutup, $tz);
                        $tglAkhirAktif = $aktifTahun > 0
                            ? $dt->modify("+{$aktifTahun} years")->format('Y-m-d')
                            : $dt->format('Y-m-d');
                    }
                } elseif ($pemicu === 'setelah_ta_berakhir') {
                    $baseYear = (int) substr($tglDasar, 0, 4);
                    $tglAkhirAktif = ($baseYear + $aktifTahun) . '-12-31';
                } else {
                    $dt = new DateTimeImmutable($tglDasar, $tz);
                    $tglAkhirAktif = $aktifTahun > 0
                        ? $dt->modify("+{$aktifTahun} years")->format('Y-m-d')
                        : $dt->format('Y-m-d');
                }

                $tglAkhirInaktif = null;
                if ($tglAkhirAktif !== null) {
                    $dtAktif = new DateTimeImmutable($tglAkhirAktif, $tz);
                    $tglAkhirInaktif = $inaktifTahun > 0
                        ? $dtAktif->modify("+{$inaktifTahun} years")->format('Y-m-d')
                        : $dtAktif->format('Y-m-d');
                }

                $isInaktif = ($tglAkhirAktif !== null && $tglAkhirAktif < $today);
                $statusPenyusutan = $isInaktif ? 'inaktif' : 'aktif';
                $statusRetensi = $isInaktif ? 'inaktif' : 'aktif';

                $updBerkas->execute([
                    (int) $jra['id_jra'],
                    $aktifTahun,
                    $inaktifTahun,
                    $pemicu,
                    $tglAkhirAktif,
                    $tglAkhirInaktif,
                    $nasib,
                    $statusPenyusutan,
                    $idBerkas,
                ]);
                $updDocs->execute([
                    (int) $jra['id_jra'],
                    $tglAkhirAktif,
                    $tglAkhirInaktif,
                    $nasib,
                    $statusRetensi,
                    $idBerkas,
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
};

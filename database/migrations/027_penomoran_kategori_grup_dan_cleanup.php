<?php
declare(strict_types=1);

/**
 * 027: Kategori penomoran arsip vs pengadaan (kolom grup), rename SK -> Surat Keputusan,
 * tambah Surat Pengantar/Berita Acara/Surat Keterangan, nonaktifkan jenis lama,
 * dan rekonsiliasi sequence penomoran mati (cuti_sequences/penomoran_sequences). Idempoten.
 */
return static function (PDO $pdo): void {
    $hasColumn = (function (string $table, string $col) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $col]);
        return (int) $stmt->fetchColumn() > 0;
    });

    if (!$hasColumn('master_jenis_naskah', 'grup')) {
        $pdo->exec("ALTER TABLE master_jenis_naskah ADD COLUMN grup VARCHAR(20) NOT NULL DEFAULT 'arsip' AFTER is_active");
    }

    $find = $pdo->prepare('SELECT id_jenis FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1');

    // Rename SK -> Surat Keputusan (jika belum ada target)
    $find->execute(['Surat Keputusan']);
    $hasNew = (bool) $find->fetchColumn();
    $find->execute(['SK']);
    $oldSkId = (int) ($find->fetchColumn() ?: 0);
    if ($oldSkId > 0 && !$hasNew) {
        $pdo->prepare("UPDATE master_jenis_naskah SET nama_jenis = 'Surat Keputusan' WHERE id_jenis = ?")->execute([$oldSkId]);
        // Pindahkan sequence SK -> Surat Keputusan tanpa duplikasi unik.
        $chk = $pdo->prepare("SELECT 1 FROM penomoran_sequences WHERE tahun = ? AND kategori = 'Surat Keputusan' LIMIT 1");
        foreach ($pdo->query("SELECT tahun, last_urut FROM penomoran_sequences WHERE kategori = 'SK'")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $chk->execute([(int) $row['tahun']]);
            $exists = (bool) $chk->fetchColumn();
            if ($exists) {
                $pdo->prepare("UPDATE penomoran_sequences SET last_urut = GREATEST(last_urut, ?) WHERE tahun = ? AND kategori = 'Surat Keputusan'")
                    ->execute([(int) $row['last_urut'], (int) $row['tahun']]);
                $pdo->prepare("DELETE FROM penomoran_sequences WHERE tahun = ? AND kategori = 'SK'")->execute([(int) $row['tahun']]);
            } else {
                $pdo->prepare("UPDATE penomoran_sequences SET kategori = 'Surat Keputusan' WHERE tahun = ? AND kategori = 'SK'")->execute([(int) $row['tahun']]);
            }
        }
        $pdo->exec("UPDATE penomoran_surat SET kategori = 'Surat Keputusan' WHERE kategori = 'SK'");
    }

    // Tambah 3 jenis administrasi yang belum ada
    $standardPattern = '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';
    $adds = [
        ['Surat Pengantar', 'SP', $standardPattern, 0, 1],
        ['Berita Acara', 'BAA', $standardPattern, 0, 0],
        ['Surat Keterangan', 'SKET', $standardPattern, 0, 0],
    ];
    $ins = $pdo->prepare(
        "INSERT INTO master_jenis_naskah (nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active, grup)
         VALUES (?, ?, ?, ?, ?, 1, 'arsip')"
    );
    foreach ($adds as [$nama, $kode, $pola, $butuhSifat, $butuhTujuan]) {
        $find->execute([$nama]);
        if (!$find->fetchColumn()) {
            $ins->execute([$nama, $kode, $pola, $butuhSifat, $butuhTujuan]);
        }
    }
    // Pastikan jenis yang sudah ada punya nama/grup benar
    $pdo->prepare("UPDATE master_jenis_naskah SET nama_jenis = 'Surat Keputusan', grup = 'arsip' WHERE LOWER(TRIM(nama_jenis)) = 'surat keputusan'")->execute();

    $arsipNames = ['Surat Keluar', 'Surat Keputusan', 'Surat Perintah', 'Surat Pernyataan', 'Surat Pengantar', 'Berita Acara', 'Surat Keterangan', 'Nota Dinas', 'Pengumuman'];
    $pengadaanNames = ['Berita Acara Pengadaan', 'Surat Pesanan', 'SPPBJ', 'SPK', 'Surat Perjanjian', 'SPMK', 'BAPP', 'BAST', 'Kuitansi Pengadaan', 'BAP'];
    $in = implode(',', array_fill(0, count($arsipNames), '?'));
    $pdo->prepare("UPDATE master_jenis_naskah SET grup = 'arsip', is_active = 1 WHERE nama_jenis IN ($in)")->execute($arsipNames);
    $in2 = implode(',', array_fill(0, count($pengadaanNames), '?'));
    $pdo->prepare("UPDATE master_jenis_naskah SET grup = 'pengadaan', is_active = 1 WHERE nama_jenis IN ($in2)")->execute($pengadaanNames);
    $pdo->exec("UPDATE master_jenis_naskah SET grup = 'nonaktif', is_active = 0 WHERE nama_jenis IN ('Undangan', 'Surat Edaran', 'Surat Masuk')");

    // Rekonsiliasi sequence mati: hanya pertahankan sequence yang punya data nomor_urut nyata.
    try {
        $rows = $pdo->query('SELECT tahun FROM cuti_sequences')->fetchAll(PDO::FETCH_COLUMN);
        $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(nomor_urut), 0) FROM cuti_permohonan WHERE YEAR(tgl_mulai) = ? AND nomor_urut IS NOT NULL');
        $hasData = $pdo->prepare('SELECT COUNT(*) FROM cuti_permohonan WHERE YEAR(tgl_mulai) = ? AND nomor_urut IS NOT NULL');
        foreach ($rows as $tahun) {
            $tahun = (int) $tahun;
            $hasData->execute([$tahun]);
            if ((int) $hasData->fetchColumn() === 0) {
                $pdo->prepare('DELETE FROM cuti_sequences WHERE tahun = ?')->execute([$tahun]);
                continue;
            }
            $maxStmt->execute([$tahun]);
            $pdo->prepare('UPDATE cuti_sequences SET last_urut = ? WHERE tahun = ?')
                ->execute([(int) $maxStmt->fetchColumn(), $tahun]);
        }
    } catch (Throwable) {
    }

    try {
        $rows = $pdo->query('SELECT tahun, kategori FROM penomoran_sequences')->fetchAll(PDO::FETCH_ASSOC);
        $hasData = $pdo->prepare(
            'SELECT COUNT(*) FROM penomoran_surat WHERE YEAR(tanggal) = ? AND kategori = ? AND nomor_urut IS NOT NULL'
        );
        $maxStmt = $pdo->prepare(
            'SELECT COALESCE(MAX(nomor_urut), 0) FROM penomoran_surat WHERE YEAR(tanggal) = ? AND kategori = ? AND nomor_urut IS NOT NULL'
        );
        foreach ($rows as $row) {
            $tahun = (int) $row['tahun'];
            $kategori = (string) $row['kategori'];
            $hasData->execute([$tahun, $kategori]);
            if ((int) $hasData->fetchColumn() === 0) {
                $pdo->prepare('DELETE FROM penomoran_sequences WHERE tahun = ? AND kategori = ?')->execute([$tahun, $kategori]);
                continue;
            }
            $maxStmt->execute([$tahun, $kategori]);
            $pdo->prepare('UPDATE penomoran_sequences SET last_urut = ? WHERE tahun = ? AND kategori = ?')
                ->execute([(int) $maxStmt->fetchColumn(), $tahun, $kategori]);
        }
    } catch (Throwable) {
    }
};

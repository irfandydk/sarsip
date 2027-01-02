<?php
declare(strict_types=1);

/**
 * 038: Perbaikan data hasil evaluasi audit:
 *  - Sinkronkan status_terpakai = 'sudah' untuk nomor surat yang sudah dirujuk surat_dinas
 *    (akibat bug lama perbandingan/update angka 0/1 pada kolom ENUM('belum','sudah')).
 *  - Ganti model default Gemini yang tidak valid ('gemini-helium') ke 'gemini-3.8-flash'.
 * Idempoten.
 */
return static function (PDO $pdo): void {
    // 1. Sinkronkan status_terpakai penomoran_surat yang sudah dipakai surat_dinas
    try {
        $pdo->exec(
            "UPDATE penomoran_surat p
             INNER JOIN surat_dinas sd ON sd.id_penomoran = p.id_penomoran
             SET p.status_terpakai = 'sudah'
             WHERE p.status_terpakai = 'belum'"
        );
    } catch (PDOException $e) {
        $sqlState = (string) $e->getCode();
        if ($sqlState !== '42S02' && $sqlState !== '42S22') {
            throw $e;
        }
    }

    // 2. Perbarui gemini_model bawaan dan data tersimpan yang masih memakai 'gemini-helium' atau kosong
    $colCheck = $pdo->query("SHOW COLUMNS FROM app_settings LIKE 'gemini_model'")->fetch();
    if (is_array($colCheck)) {
        $pdo->exec(
            "UPDATE app_settings
             SET gemini_model = 'gemini-3.8-flash'
             WHERE gemini_model = 'gemini-helium' OR gemini_model = '' OR gemini_model IS NULL"
        );
        $pdo->exec(
            "ALTER TABLE app_settings
             MODIFY COLUMN `gemini_model` VARCHAR(60) NOT NULL DEFAULT 'gemini-3.8-flash'"
        );
    }
};

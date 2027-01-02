<?php
declare(strict_types=1);

final class RetentionService
{
    private const DURATION_MODIFIERS = [
        '1 Tahun' => '+1 year',
        '2 Tahun' => '+2 years',
        '3 Tahun' => '+3 years',
        '5 Tahun' => '+5 years',
        '10 Tahun' => '+10 years',
    ];

    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
    }

    /**
     * Standard retention duration choices for UI selects.
     *
     * @return string[]
     */
    public static function options(): array
    {
        return [
            '1 Tahun',
            '2 Tahun',
            '3 Tahun',
            '5 Tahun',
            '10 Tahun',
            'Permanen',
        ];
    }

    /**
     * Current calendar date (YYYY-MM-DD) in APP_TIMEZONE (Asia/Makassar / WITA).
     */
    public static function todayWita(): string
    {
        if (!class_exists('DateHelper')) {
            require_once dirname(__DIR__) . '/helpers/DateHelper.php';
        }
        return DateHelper::todayWita();
    }

    /**
     * Validate a strict YYYY-MM-DD date string.
     */
    public static function isValidDate(string $value): bool
    {
        $trimmed = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $dt === false
            || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
        ) {
            return false;
        }
        return $dt->format('Y-m-d') === $trimmed;
    }

    /**
     * Resolve a retention option ('1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun',
     * 'Permanen', or custom 'YYYY-MM-DD') into a nullable YYYY-MM-DD date.
     */
    public static function computeRetentionDate(string $opsi, ?string $baseDate = null): ?string
    {
        $clean = trim($opsi);
        if ($clean === '') {
            throw new InvalidArgumentException('Pilihan masa retensi wajib diisi.');
        }

        if (strcasecmp($clean, 'Permanen') === 0) {
            return null;
        }

        foreach (self::DURATION_MODIFIERS as $label => $modifier) {
            if (strcasecmp($clean, $label) === 0) {
                $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                $anchor = ($baseDate !== null && self::isValidDate($baseDate))
                    ? new DateTimeImmutable($baseDate, $tz)
                    : new DateTimeImmutable(self::todayWita(), $tz);
                return $anchor->modify($modifier)->format('Y-m-d');
            }
        }

        if (self::isValidDate($clean)) {
            return $clean;
        }

        throw new InvalidArgumentException(
            'Opsi masa retensi tidak valid. Pilih 1/2/3/5/10 Tahun, Permanen, atau tanggal YYYY-MM-DD.'
        );
    }

    /**
     * Determine 'aktif' or 'inaktif' against current WITA date.
     */
    public static function statusForDate(?string $tglRetensi): string
    {
        if ($tglRetensi === null || trim($tglRetensi) === '' || $tglRetensi === '0000-00-00') {
            return 'aktif';
        }
        return $tglRetensi < self::todayWita() ? 'inaktif' : 'aktif';
    }

    /**
     * Move expired active berkas (with non-null tgl_akhir_aktif < todayWita()) to 'inaktif'
     * and sync their child items. Open event-triggered berkas (tgl_akhir_aktif IS NULL) are
     * NEVER transitioned automatically. Unfiled legacy documents (id_berkas IS NULL) keep
     * using tgl_retensi < todayWita().
     */
    public function syncExpired(): int
    {
        $today = self::todayWita();

        // Fast lock-free read-only pre-check: avoid opening a write tx / FOR UPDATE on normal GET requests
        $hasExpiredBerkas = $this->db->prepare(
            "SELECT 1
             FROM arsip_berkas
             WHERE status_penyusutan = 'aktif'
               AND tgl_akhir_aktif IS NOT NULL
               AND tgl_akhir_aktif < ?
             LIMIT 1"
        );
        $hasExpiredBerkas->execute([$today]);
        $hasExpiredLoose = $this->db->prepare(
            "SELECT 1
             FROM documents
             WHERE id_berkas IS NULL
               AND status_retensi = 'aktif'
               AND tgl_retensi IS NOT NULL
               AND tgl_retensi < ?
             LIMIT 1"
        );
        $hasExpiredLoose->execute([$today]);
        if ($hasExpiredBerkas->fetchColumn() === false && $hasExpiredLoose->fetchColumn() === false) {
            return 0;
        }

        $startedHere = !$this->db->inTransaction();
        if ($startedHere) {
            $this->db->beginTransaction();
        }

        try {
            $selBerkas = $this->db->prepare(
                "SELECT id_berkas
                 FROM arsip_berkas
                 WHERE status_penyusutan = 'aktif'
                   AND tgl_akhir_aktif IS NOT NULL
                   AND tgl_akhir_aktif < ?
                 FOR UPDATE"
            );
            $selBerkas->execute([$today]);
            $expiredIds = array_map('intval', $selBerkas->fetchAll(PDO::FETCH_COLUMN));

            $movedBerkas = 0;
            if ($expiredIds !== []) {
                $in = implode(',', array_fill(0, count($expiredIds), '?'));
                $updBerkas = $this->db->prepare(
                    "UPDATE arsip_berkas
                     SET status_penyusutan = 'inaktif'
                     WHERE id_berkas IN ({$in})"
                );
                $updBerkas->execute($expiredIds);
                $movedBerkas = $updBerkas->rowCount();

                $syncDocs = $this->db->prepare(
                    "UPDATE documents d
                     INNER JOIN arsip_berkas b ON b.id_berkas = d.id_berkas
                     SET d.status_retensi = 'inaktif',
                         d.tgl_retensi = b.tgl_akhir_aktif,
                         d.tgl_retensi_inaktif = b.tgl_akhir_inaktif,
                         d.nasib_akhir = b.nasib_akhir
                     WHERE d.id_berkas IN ({$in})"
                );
                $syncDocs->execute($expiredIds);
            }

            // Unfiled legacy documents only (never touch items linked to an open/active berkas)
            $stmtLoose = $this->db->prepare(
                "UPDATE documents
                 SET status_retensi = 'inaktif'
                 WHERE id_berkas IS NULL
                   AND status_retensi = 'aktif'
                   AND tgl_retensi IS NOT NULL
                   AND tgl_retensi < ?"
            );
            $stmtLoose->execute([$today]);
            $movedLoose = $stmtLoose->rowCount();

            if ($startedHere && $this->db->inTransaction()) {
                $this->db->commit();
            }

            return $movedBerkas + $movedLoose;
        } catch (Throwable $e) {
            if ($startedHere && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Re-evaluate / extend a document's retention relative to today (WITA) or set Permanen / custom YYYY-MM-DD.
     * When the document belongs to an arsip_berkas, propagates the change to the parent berkas
     * and synchronizes all sibling items.
     */
    public function extendRetention(int $idDoc, string $opsi): bool
    {
        if ($idDoc <= 0) {
            return false;
        }

        $today = self::todayWita();
        $newDate = self::computeRetentionDate($opsi, $today);
        $newStatus = ($newDate === null || $newDate >= $today) ? 'aktif' : 'inaktif';
        $isPermanen = ($newDate === null && strcasecmp(trim($opsi), 'Permanen') === 0);

        $startedHere = !$this->db->inTransaction();
        if ($startedHere) {
            $this->db->beginTransaction();
        }

        try {
            $check = $this->db->prepare('SELECT id_doc, id_berkas FROM documents WHERE id_doc = ? LIMIT 1 FOR UPDATE');
            $check->execute([$idDoc]);
            $doc = $check->fetch(PDO::FETCH_ASSOC);
            if (!is_array($doc)) {
                if ($startedHere && $this->db->inTransaction()) {
                    $this->db->commit();
                }
                return false;
            }

            $idBerkas = $doc['id_berkas'] !== null ? (int) $doc['id_berkas'] : 0;
            if ($idBerkas > 0) {
                $bStmt = $this->db->prepare(
                    'SELECT id_berkas, retensi_inaktif_tahun, nasib_akhir, status_penyusutan, id_pemindahan
                     FROM arsip_berkas
                     WHERE id_berkas = ?
                     LIMIT 1
                     FOR UPDATE'
                );
                $bStmt->execute([$idBerkas]);
                $berkas = $bStmt->fetch(PDO::FETCH_ASSOC);

                if (is_array($berkas)) {
                    $currentPenyusutan = strtolower(trim((string) ($berkas['status_penyusutan'] ?? 'aktif')));
                    if ($currentPenyusutan === 'musnah') {
                        throw new InvalidArgumentException(
                            "Masa retensi tidak dapat diubah karena berkas induk sudah berstatus 'musnah' (final)."
                        );
                    }
                    if ($currentPenyusutan === 'dipindahkan') {
                        throw new InvalidArgumentException(
                            'Masa retensi tidak dapat diubah karena berkas induk sudah dipindahkan (BA disahkan).'
                        );
                    }
                    $idPemindahan = !empty($berkas['id_pemindahan']) ? (int) $berkas['id_pemindahan'] : 0;
                    if ($idPemindahan > 0) {
                        $baStmt = $this->db->prepare('SELECT status FROM arsip_pemindahan WHERE id_pemindahan = ? LIMIT 1 FOR UPDATE');
                        $baStmt->execute([$idPemindahan]);
                        $baStatus = $baStmt->fetchColumn();
                        if ($baStatus !== false && strtolower(trim((string) $baStatus)) === 'disahkan') {
                            throw new InvalidArgumentException(
                                'Masa retensi tidak dapat diubah karena berkas terikat pada Berita Acara Pemindahan yang disahkan.'
                            );
                        }
                    }

                    $newInaktif = null;
                    if ($newDate !== null) {
                        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                        $inaktifYears = max(0, (int) ($berkas['retensi_inaktif_tahun'] ?? 0));
                        $dt = new DateTimeImmutable($newDate, $tz);
                        $newInaktif = $inaktifYears > 0
                            ? $dt->modify("+{$inaktifYears} years")->format('Y-m-d')
                            : $dt->format('Y-m-d');
                    }

                    $newNasib = $isPermanen ? 'permanen' : (string) ($berkas['nasib_akhir'] ?? 'musnah');
                    if ($isPermanen) {
                        $newPenyusutan = 'permanen';
                        $updBerkas = $this->db->prepare(
                            "UPDATE arsip_berkas
                             SET status_berkas = 'tertutup',
                                 tgl_tutup_berkas = COALESCE(tgl_tutup_berkas, ?),
                                 tgl_akhir_aktif = NULL,
                                 tgl_akhir_inaktif = NULL,
                                 nasib_akhir = 'permanen',
                                 status_penyusutan = 'permanen'
                             WHERE id_berkas = ?"
                        );
                        $updBerkas->execute([self::todayWita(), $idBerkas]);
                    } else {
                        $newPenyusutan = in_array($currentPenyusutan, ['aktif', 'inaktif'], true)
                            ? $newStatus
                            : $currentPenyusutan;
                        $updBerkas = $this->db->prepare(
                            'UPDATE arsip_berkas
                             SET tgl_akhir_aktif = ?, tgl_akhir_inaktif = ?, nasib_akhir = ?, status_penyusutan = ?
                             WHERE id_berkas = ?'
                        );
                        $updBerkas->execute([$newDate, $newInaktif, $newNasib, $newPenyusutan, $idBerkas]);
                    }

                    $updSiblings = $this->db->prepare(
                        'UPDATE documents
                         SET tgl_retensi = ?, tgl_retensi_inaktif = ?, nasib_akhir = ?, status_retensi = ?
                         WHERE id_berkas = ?'
                    );
                    $updSiblings->execute([$newDate, $newInaktif, $newNasib, $newStatus, $idBerkas]);

                    if ($startedHere && $this->db->inTransaction()) {
                        $this->db->commit();
                    }
                    return true;
                }
            }

            if ($isPermanen) {
                $stmt = $this->db->prepare(
                    "UPDATE documents
                     SET tgl_retensi = NULL, tgl_retensi_inaktif = NULL, nasib_akhir = 'permanen', status_retensi = 'aktif'
                     WHERE id_doc = ?"
                );
                $ok = $stmt->execute([$idDoc]);
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE documents
                     SET tgl_retensi = ?, status_retensi = ?,
                         nasib_akhir = CASE WHEN nasib_akhir = 'permanen' THEN 'musnah' ELSE nasib_akhir END
                     WHERE id_doc = ?"
                );
                $ok = $stmt->execute([$newDate, $newStatus, $idDoc]);
            }

            if ($startedHere && $this->db->inTransaction()) {
                $this->db->commit();
            }
            return $ok;
        } catch (Throwable $e) {
            if ($startedHere && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Resolve display status badge metadata for either an arsip_berkas row or a documents row
     * (optionally joined with berkas_* columns), distinguishing 'menunggu_tutup' from 'permanen'.
     *
     * @param array<string, mixed> $row
     * @return array{code: 'menunggu_tutup'|'aktif'|'inaktif'|'permanen'|'musnah', label: string, tone: string}
     */
    public static function displayStatusMeta(array $row): array
    {
        $statusPenyusutan = strtolower(trim((string) (
            array_key_exists('status_penyusutan', $row)
                ? ($row['status_penyusutan'] ?? '')
                : ($row['berkas_status_penyusutan'] ?? '')
        )));
        if ($statusPenyusutan === 'musnah') {
            return ['code' => 'musnah', 'label' => 'Musnah', 'tone' => 'slate'];
        }

        $idBerkas = isset($row['id_berkas']) && $row['id_berkas'] !== null && (int) $row['id_berkas'] > 0
            ? (int) $row['id_berkas']
            : null;
        $statusBerkas = strtolower(trim((string) (
            array_key_exists('status_berkas', $row)
                ? ($row['status_berkas'] ?? '')
                : ($row['berkas_status'] ?? '')
        )));
        $nasib = strtolower(trim((string) (
            (array_key_exists('nasib_akhir', $row) && $row['nasib_akhir'] !== null && trim((string) $row['nasib_akhir']) !== '')
                ? $row['nasib_akhir']
                : ($row['berkas_nasib_akhir'] ?? '')
        )));
        $statusRetensi = strtolower(trim((string) ($row['status_retensi'] ?? '')));

        if (array_key_exists('tgl_akhir_aktif', $row)) {
            $rawDate = $row['tgl_akhir_aktif'];
        } elseif ($idBerkas !== null && array_key_exists('berkas_tgl_akhir_aktif', $row)) {
            $rawDate = $row['berkas_tgl_akhir_aktif'];
        } else {
            $rawDate = $row['tgl_retensi'] ?? null;
        }
        $cleanDate = $rawDate !== null ? trim((string) $rawDate) : '';
        $tglAktif = ($cleanDate === '' || $cleanDate === '0000-00-00') ? null : $cleanDate;

        // Open event-triggered berkas (or its child items) must display 'menunggu_tutup', never 'permanen'
        if ($tglAktif === null && $statusBerkas === 'terbuka') {
            return ['code' => 'menunggu_tutup', 'label' => 'Menunggu tutup berkas', 'tone' => 'amber'];
        }

        if (
            $statusPenyusutan === 'permanen'
            || ($nasib === 'permanen' && $tglAktif === null)
            || ($idBerkas === null && $tglAktif === null && ($nasib === '' || $nasib === 'permanen'))
        ) {
            return ['code' => 'permanen', 'label' => 'Permanen', 'tone' => 'indigo'];
        }

        if (
            in_array($statusPenyusutan, ['inaktif', 'usul_pindah', 'dipindahkan', 'usul_musnah'], true)
            || ($statusPenyusutan === '' && $statusRetensi === 'inaktif')
            || ($tglAktif !== null && $tglAktif < self::todayWita())
        ) {
            return ['code' => 'inaktif', 'label' => 'Inaktif', 'tone' => 'slate'];
        }

        return ['code' => 'aktif', 'label' => 'Aktif', 'tone' => 'emerald'];
    }
}

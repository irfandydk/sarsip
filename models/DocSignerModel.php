<?php
declare(strict_types=1);

final class DocSignerModel extends Model
{
    /**
     * Replace pending signers for a document while preserving already-signed rows.
     *
     * @param array<int, mixed> $pejabatIds
     */
    public function syncPending(int $idDoc, array $pejabatIds): void
    {
        if ($idDoc <= 0) {
            throw new InvalidArgumentException('ID dokumen tidak valid untuk sinkronisasi penandatangan.');
        }

        $cleanIds = [];
        foreach ($pejabatIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0) {
                $cleanIds[$id] = $id;
            }
        }
        $cleanIds = array_values($cleanIds);

        $this->transaction(static function (PDO $db) use ($idDoc, $cleanIds): void {
            $delStmt = $db->prepare("DELETE FROM doc_signers WHERE id_doc = ? AND status = 'pending'");
            $delStmt->execute([$idDoc]);

            if ($cleanIds === []) {
                return;
            }

            $signedStmt = $db->prepare("SELECT id_pejabat FROM doc_signers WHERE id_doc = ? AND status = 'signed'");
            $signedStmt->execute([$idDoc]);
            $signedSet = [];
            foreach ($signedStmt->fetchAll(PDO::FETCH_COLUMN) as $signedId) {
                $signedSet[(int) $signedId] = true;
            }

            // Only attach IDs that actually exist in pejabat
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $validStmt = $db->prepare("SELECT id_pejabat FROM pejabat WHERE id_pejabat IN ({$placeholders})");
            $validStmt->execute($cleanIds);
            $validSet = [];
            foreach ($validStmt->fetchAll(PDO::FETCH_COLUMN) as $validId) {
                $validSet[(int) $validId] = true;
            }

            $insStmt = $db->prepare(
                "INSERT INTO doc_signers (id_doc, id_pejabat, status) VALUES (?, ?, 'pending')"
            );
            foreach ($cleanIds as $pejabatId) {
                if (!isset($validSet[$pejabatId]) || isset($signedSet[$pejabatId])) {
                    continue;
                }
                $insStmt->execute([$idDoc, $pejabatId]);
            }
        });
    }

    /**
     * List all signer entries assigned to a specific document.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listByDoc(int $idDoc): array
    {
        if ($idDoc <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            "SELECT ds.id_sign, ds.id_doc, ds.id_pejabat, ds.status, ds.qr_token,
                    ds.posisi_x, ds.posisi_y, ds.halaman, ds.signed_at,
                    COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_lengkap,
                    COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip,
                    COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan,
                    p.is_active
             FROM doc_signers ds
             LEFT JOIN pejabat p ON p.id_pejabat = ds.id_pejabat
             LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
             WHERE ds.id_doc = ?
             ORDER BY ds.id_sign ASC"
        );
        $stmt->execute([$idDoc]);
        return $stmt->fetchAll();
    }

    /**
     * List the full signing queue across documents (pending first).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAllQueue(int $tahun = 0): array
    {
        $sql = "SELECT ds.id_sign, ds.id_doc, ds.id_pejabat, ds.status, ds.qr_token,
                    ds.posisi_x, ds.posisi_y, ds.halaman, ds.signed_at,
                    d.nomor_surat, d.judul, d.kategori, d.tgl_surat, d.file_path,
                    d.file_hash, d.signed_file_hash,
                    COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_pejabat,
                    COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip_pejabat,
                    COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan_pejabat
             FROM doc_signers ds
             INNER JOIN documents d ON d.id_doc = ds.id_doc
             LEFT JOIN pejabat p ON p.id_pejabat = ds.id_pejabat
             LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai";
        $params = [];
        if ($tahun >= 2000 && $tahun <= 2100) {
            $sql .= ' WHERE d.tgl_surat >= ? AND d.tgl_surat < ?';
            $params[] = sprintf('%04d-01-01', $tahun);
            $params[] = sprintf('%04d-01-01', $tahun + 1);
        }
        $sql .= " ORDER BY CASE WHEN ds.status = 'pending' THEN 0 ELSE 1 END, d.created_at DESC, ds.id_sign DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Reset all signed signer entries for a document back to pending (e.g. after PDF replacement).
     * Returns the list of previously-signed pejabat IDs so callers can preserve them on merge.
     *
     * @return int[]
     */
    public function resetSignedToPending(int $idDoc): array
    {
        if ($idDoc <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("SELECT DISTINCT id_pejabat FROM doc_signers WHERE id_doc = ? AND status = 'signed'");
        $stmt->execute([$idDoc]);
        $signedIds = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $rawId) {
            $pid = (int) $rawId;
            if ($pid > 0) {
                $signedIds[] = $pid;
            }
        }

        $resetStmt = $this->db->prepare(
            "UPDATE doc_signers
             SET status = 'pending',
                 qr_token = NULL,
                 posisi_x = 0,
                 posisi_y = 0,
                 halaman = 1,
                 signed_at = NULL
             WHERE id_doc = ?"
        );
        $resetStmt->execute([$idDoc]);

        return $signedIds;
    }

    public function deleteByDoc(int $idDoc): void
    {
        if ($idDoc <= 0) {
            return;
        }
        $stmt = $this->db->prepare('DELETE FROM doc_signers WHERE id_doc = ?');
        $stmt->execute([$idDoc]);
    }
}

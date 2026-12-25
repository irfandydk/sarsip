<?php
declare(strict_types=1);

$uploadMb = round(((int) ($stats['upload_bytes'] ?? 0)) / (1024 * 1024), 2);
?>
<div class="mx-auto max-w-5xl space-y-6">
    <!-- Overview KPIs -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Tabel Data Asli (BASE TABLE)</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['base_tables'] ?? 0) ?></div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Diekspor sebagai CREATE TABLE + INSERT</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">SQL Views</div>
            <div class="mt-1 font-mono text-2xl font-bold text-orange-600 tabular-nums dark:text-orange-400"><?= (int) ($stats['views'] ?? 0) ?></div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Diekspor terpisah (CREATE OR REPLACE VIEW)</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Berkas Arsip Uploads</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['upload_files'] ?? 0) ?></div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Total ukuran <?= number_format($uploadMb, 2, ',', '.') ?> MB</div>
        </div>
    </div>

    <!-- Backup Actions -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <section class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div>
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-bold text-slate-900 dark:text-white">Backup Database (.SQL)</h2>
                <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                    Menghasilkan dump SQL aman untuk seluruh tabel nyata dan memisahkan definisi <span class="font-mono">VIEW</span> tanpa pernah menulis <span class="font-mono">INSERT INTO view_*</span>.
                </p>
            </div>
            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=backup_db')) ?>" method="POST" class="mt-6">
                <?= CsrfHelper::field() ?>
                <button type="submit" class="btn-role w-full">
                    Unduh Backup Database (.SQL)
                </button>
            </form>
        </section>

        <section class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div>
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-bold text-slate-900 dark:text-white">Backup Berkas Uploads (.ZIP)</h2>
                <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                    Mengemas seluruh lampiran di direktori <span class="font-mono">uploads/</span> (dokumen asli, bertanda tangan QR, bukti cuti, foto profil, dan berkas SPPD) ke satu arsip ZIP.
                </p>
            </div>
            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=backup_file')) ?>" method="POST" class="mt-6">
                <?= CsrfHelper::field() ?>
                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                    Unduh Backup Berkas (.ZIP)
                </button>
            </form>
        </section>
    </div>

    <!-- Restore Database Form -->
    <section class="rounded-2xl border border-red-200 bg-white p-6 shadow-card dark:border-red-500/30 dark:bg-slate-900">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Restore Database dari File .SQL</h2>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                    Tindakan ini akan menimpa tabel yang tercantum di dalam file cadangan. Unduh backup terbaru terlebih dahulu sebelum melakukan restore. Maksimal 50 MB, hanya ekstensi <span class="font-mono">.sql</span> tervalidasi.
                </p>
            </div>
        </div>

        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=backup_restore_run')) ?>"
              method="POST"
              enctype="multipart/form-data"
              data-confirm="Restore database akan menimpa data tabel sesuai isi file .sql yang dipilih. Pastikan Anda sudah menyimpan cadangan terbaru. Lanjutkan?"
              data-confirm-title="Konfirmasi Restore Database"
              data-confirm-ok="Ya, Jalankan Restore"
              data-confirm-danger="1"
              class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <?= CsrfHelper::field() ?>
            <input type="file" name="file_sql" accept=".sql" required
                   class="block flex-1 cursor-pointer rounded-lg border border-slate-300 bg-slate-50 text-xs text-slate-700 file:mr-3 file:border-0 file:bg-red-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-red-800 hover:file:bg-red-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:file:bg-red-500/20 dark:file:text-red-300">
            <button type="submit"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg bg-red-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-red-700">
                Restore Database
            </button>
        </form>
    </section>
</div>

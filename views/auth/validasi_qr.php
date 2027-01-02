<?php
declare(strict_types=1);

$isValid = !empty($isValid);
$doc = is_array($doc ?? null) ? $doc : [];
$signers = is_array($signers ?? null) ? $signers : [];
$previewUrl = (string) ($previewUrl ?? '');
$downloadUrl = (string) ($downloadUrl ?? '');
$isClassified = !empty($isClassified);
$isPrivate = !empty($isPrivate);
$isRevoked = !empty($isRevoked);
$skkaadLabel = trim((string) ($doc['skkaad'] ?? 'Biasa'));
$settings = is_array($settings ?? null) ? $settings : [];
$appName = trim((string) ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT));
$unitKerja = trim((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'));
?>

<div class="min-h-screen px-4 py-10 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-3xl space-y-6">

        <?php if (!$isValid): ?>
            <!-- Invalid / Not Found State (HTTP 404) -->
            <div class="mx-auto max-w-lg rounded-2xl border border-rose-200 bg-white p-8 text-center shadow-card dark:border-rose-500/30 dark:bg-slate-900">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.28A2 2 0 004.93 19h14.14a2 2 0 001.74-2.86l-7.1-12.28a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div class="mb-2 inline-flex items-center rounded-full bg-rose-50 px-3 py-0.5 font-mono text-xs font-bold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                    HTTP 404
                </div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white"><?= $isPrivate ? 'Dokumen Bersifat Privat / Terbatas' : ($isRevoked ? 'Dokumen Tidak Ditemukan — TTD QR Dibatalkan' : 'Dokumen Tidak Ditemukan') ?></h1>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    <?php if ($isPrivate): ?>
                        Dokumen ini bertanda <strong>Privat / Terbatas</strong> sehingga tidak dapat diverifikasi melalui QR publik. Silakan masuk dengan akun berwenang untuk mengaksesnya.
                    <?php elseif ($isRevoked): ?>
                        Tanda tangan QR untuk dokumen ini sudah <strong>tidak aktif atau telah dibatalkan</strong> oleh administrator. Kode QR lama tidak lagi berlaku.
                    <?php else: ?>
                        Kode QR atau tautan verifikasi tidak valid, rusak, atau dokumen tidak terdaftar pada sistem <?= SecurityHelper::e($appName) ?>.
                    <?php endif; ?>
                </p>
                <div class="mt-6 flex justify-center">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=landing')) ?>"
                       class="inline-flex items-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Valid Document Verification Header -->
            <div class="rounded-2xl border border-emerald-200 bg-white p-6 text-center shadow-card dark:border-emerald-500/30 dark:bg-slate-900">
                <div class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                    <svg class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Terverifikasi Resmi
                </span>
                <h1 class="mt-3 text-2xl font-bold text-slate-900 dark:text-white">Dokumen Valid</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    Dokumen ini tercatat dan diverifikasi secara elektronik oleh <?= SecurityHelper::e($appName) ?>.
                </p>
            </div>

            <!-- Metadata Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <h2 class="border-b border-slate-200 pb-3 text-base font-bold text-slate-900 dark:border-slate-800 dark:text-white">
                    Detail Dokumen
                </h2>
                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Nomor Surat</dt>
                        <dd class="mt-0.5 font-mono text-sm font-bold text-slate-900 dark:text-white">
                            <?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '-')) ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Tanggal Surat</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">
                            <?= SecurityHelper::e(DateHelper::formatIndo((string) ($doc['tgl_surat'] ?? ''))) ?>
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Judul / Perihal</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">
                            <?php if ($isClassified): ?>
                                <span class="italic text-rose-700 dark:text-rose-300">[Terbatas &mdash; Dokumen Rahasia]</span>
                            <?php else: ?>
                                <?= SecurityHelper::e((string) ($doc['judul'] ?? '-')) ?>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Kategori</dt>
                        <dd class="mt-1">
                            <span class="inline-flex rounded-full border border-orange-200 bg-orange-50 px-2.5 py-0.5 text-xs font-semibold text-orange-700 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300">
                                <?= SecurityHelper::e((string) ($doc['kategori'] ?? '-')) ?>
                            </span>
                        </dd>
                    </div>
                    <?php if ($isClassified): ?>
                        <div>
                            <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Klasifikasi Keamanan</dt>
                            <dd class="mt-1">
                                <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                    <?= SecurityHelper::e($skkaadLabel) ?>
                                </span>
                            </dd>
                        </div>
                    <?php else: ?>
                        <div>
                            <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Diunggah Oleh</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100">
                                <?= SecurityHelper::e((string) ($doc['owner_name'] ?? 'Administrator')) ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($doc['signed_file_hash']) || !empty($doc['file_hash'])): ?>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">Sidik Jari Digital (SHA-256)</dt>
                            <dd class="mt-0.5 break-all rounded-lg bg-slate-50 px-3 py-2 font-mono text-[11px] text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <?= SecurityHelper::e((string) (!empty($doc['signed_file_hash']) ? $doc['signed_file_hash'] : $doc['file_hash'])) ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>

            <!-- Signer History Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <h2 class="border-b border-slate-200 pb-3 text-base font-bold text-slate-900 dark:border-slate-800 dark:text-white">
                    Riwayat Penandatanganan Digital
                </h2>

                <?php if ($signers !== []): ?>
                    <ul class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($signers as $rs): ?>
                            <li class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white">
                                        <?= SecurityHelper::e((string) ($rs['nama_lengkap'] ?? '-')) ?>
                                    </div>
                                    <?php if (!empty($rs['nip'])): ?>
                                        <div class="font-mono text-xs text-slate-500 dark:text-slate-400">
                                            NIP. <?= SecurityHelper::e((string) $rs['nip']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="text-xs text-slate-600 dark:text-slate-300">
                                        <?= SecurityHelper::e((string) ($rs['jabatan'] ?? '-')) ?>
                                    </div>
                                    <?php if (!empty($rs['signed_at'])): ?>
                                        <div class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                            Ditandatangani: <?= SecurityHelper::e(date('d M Y, H:i', strtotime((string) $rs['signed_at']) ?: time())) ?> WITA
                                            <?php if (!empty($rs['halaman'])): ?>
                                                &middot; Halaman <?= (int) $rs['halaman'] ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-center text-xs font-medium text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        Belum ada tanda tangan digital yang dibubuhkan pada dokumen ini.
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($isClassified): ?>
                <!-- Classified Document Notice (no public PDF preview or download links) -->
                <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-6 shadow-card dark:border-rose-500/30 dark:bg-rose-500/10">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-rose-900 dark:text-rose-200">
                                Dokumen Bersifat Rahasia (<?= SecurityHelper::e($skkaadLabel) ?>)
                            </h2>
                            <p class="mt-1 text-xs leading-relaxed text-rose-800 dark:text-rose-300">
                                Keaslian tanda tangan elektronik dan metadata terbatas dokumen ini terverifikasi resmi. Sesuai kebijakan klasifikasi keamanan dan akses arsip (SKKAAD), pratinjau serta unduhan berkas PDF tidak ditampilkan secara publik dan hanya dapat diakses oleh petugas berwenang setelah masuk ke sistem.
                            </p>
                        </div>
                    </div>
                </div>
            <?php elseif ($previewUrl === ''): ?>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                    <h2 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">Tanda Tangan QR Terverifikasi</h2>
                    <p class="mt-1 text-xs leading-relaxed text-emerald-800 dark:text-emerald-300">
                        Keaslian Surat Dinas dan metadata penandatangan di atas terverifikasi resmi pada sistem <?= SecurityHelper::e($appName) ?>. Berkas PDF pratinjau tidak dipublikasikan pada halaman ini.
                    </p>
                </div>
            <?php else: ?>
                <!-- Embedded PDF Preview via FileViewController -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen Resmi</h2>
                        <div class="flex items-center gap-2">
                            <?php if ($downloadUrl !== ''): ?>
                                <a href="<?= SecurityHelper::e($downloadUrl) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                    Unduh PDF
                                </a>
                            <?php endif; ?>
                            <a href="<?= SecurityHelper::e($previewUrl) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-orange-700">
                                Buka Penuh
                            </a>
                        </div>
                    </div>
                    <div class="h-[520px] w-full bg-slate-100 dark:bg-slate-950">
                        <iframe src="<?= SecurityHelper::e($previewUrl) ?>"
                                title="Pratinjau Dokumen Terverifikasi"
                                class="h-full w-full border-0"></iframe>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <p class="text-center text-xs text-slate-500 dark:text-slate-400">
            &copy; <?= date('Y') ?> <?= SecurityHelper::e($appName) ?> &mdash; <?= SecurityHelper::e($unitKerja) ?>.
        </p>
    </div>
</div>

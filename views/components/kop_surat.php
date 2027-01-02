<?php
declare(strict_types=1);

/**
 * Pure HTML/CSS Official Basarnas KOP Surat Resmi component.
 * Matches uploaded official KOP_SURAT.docx (word/header3.xml + word/styles.xml)
 * with zero raster image banner and zero table background fill.
 *
 * Accepts optional $kopData (falls back to $meta or $settings).
 */
$kopSource = is_array($kopData ?? null)
    ? $kopData
    : (is_array($meta ?? null)
        ? $meta
        : (is_array($settings ?? null) ? $settings : []));

$kopVal = static function (string $key, string $default) use ($kopSource): string {
    $v = trim((string) ($kopSource[$key] ?? ''));
    return $v !== '' ? $v : $default;
};

$kopJudul1 = $kopVal('kop_judul_baris_1', 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN');
$kopJudul2 = $kopVal('kop_judul_baris_2', 'KANTOR PENCARIAN DAN PERTOLONGAN');
$kopJudul3 = $kopVal('kop_judul_baris_3', 'KENDARI');
$kopAlamat1 = $kopVal('kop_alamat_baris_1', 'Jl. Kapten Pierre Tendean No. 91');
$kopAlamat2 = $kopVal('kop_alamat_baris_2', 'Kec. Baruga Kota Kendari 93116');
$kopWebsite = $kopVal('website_instansi', 'http://www.basarnas.go.id');
$kopEmail = $kopVal('email_instansi', 'kendari@basarnas.go.id');
$kopTelp = $kopVal('telepon_instansi', '(0401) 3196557');
$kopFax = $kopVal('fax_instansi', '(0401) 3196558');
$kopEmergency = $kopVal('emergency_telp', '115');
$kopEmergencyFax = $kopVal('emergency_fax', '-');

$kopLogoQuery = '?action=file_view&scope=asset&type=logo';
if (!empty($kopCacheBust)) {
    $kopLogoQuery .= '&v=' . rawurlencode((string) $kopCacheBust);
}
$kopLogoUrl = AppUrlHelper::url($kopLogoQuery);
?>
<header class="kop-surat-official bg-transparent text-black" style="color:#000000;background:transparent;margin-bottom:4pt;">
    <table class="no-zebra kop-table" style="width:100%;border-collapse:collapse;border:none;background:transparent;margin:0;padding:0;table-layout:fixed;">
        <colgroup>
            <col style="width:16%;">
            <col style="width:47%;">
            <col style="width:37%;">
        </colgroup>
        <tbody>
            <tr>
                <td rowspan="2" style="border:none;padding:0 4px 0 0;vertical-align:middle;text-align:center;background:transparent;">
                    <img src="<?= SecurityHelper::e($kopLogoUrl) ?>"
                         alt="Logo Basarnas"
                         style="width:72pt;height:72pt;max-width:100%;object-fit:contain;display:block;margin:0 auto;"
                         onerror="this.style.display='none';">
                    <div style="font-family:'Helvetica Rounded','Arial Rounded MT Bold','Helvetica Neue',Arial,sans-serif;font-size:11pt;font-weight:700;color:#C00000;letter-spacing:0.2px;line-height:1.1;margin-top:2px;text-align:center;">
                        BASARNAS
                    </div>
                </td>
                <td colspan="2" style="border:none;padding:2px 0 4px 0;vertical-align:bottom;text-align:center;font-family:Arial,Helvetica,sans-serif;font-weight:700;color:#000000;line-height:1.15;background:transparent;">
                    <div style="font-size:11pt;font-weight:700;"><?= SecurityHelper::e($kopJudul1) ?></div>
                    <div style="font-size:14pt;font-weight:700;"><?= SecurityHelper::e($kopJudul2) ?></div>
                    <div style="font-size:14pt;font-weight:700;"><?= SecurityHelper::e($kopJudul3) ?></div>
                </td>
            </tr>
            <tr>
                <td style="border:none;padding:2px 6px 0 12px;vertical-align:top;text-align:left;font-family:Helvetica,Arial,sans-serif;font-size:8pt;font-weight:400;color:#000000;line-height:1.25;background:transparent;">
                    <div><?= SecurityHelper::e($kopAlamat1) ?></div>
                    <div><?= SecurityHelper::e($kopAlamat2) ?></div>
                    <div><?= SecurityHelper::e($kopWebsite) ?></div>
                    <div>e-mail: <?= SecurityHelper::e($kopEmail) ?></div>
                </td>
                <td style="border:none;padding:2px 0 0 8px;vertical-align:top;text-align:left;font-family:Helvetica,Arial,sans-serif;font-size:8pt;font-weight:400;color:#000000;line-height:1.25;background:transparent;">
                    <table class="no-zebra" style="border-collapse:collapse;border:none;background:transparent;font-family:Helvetica,Arial,sans-serif;font-size:8pt;font-weight:400;color:#000000;line-height:1.25;margin:0;padding:0;table-layout:fixed;width:100%;">
                        <colgroup>
                            <col style="width:92px;">
                            <col style="width:10px;">
                            <col>
                        </colgroup>
                        <tbody>
                            <tr>
                                <td style="border:none;padding:0 2px 0 0;white-space:nowrap;vertical-align:top;">Telp</td>
                                <td style="border:none;padding:0 2px 0 0;vertical-align:top;">:</td>
                                <td style="border:none;padding:0;vertical-align:top;"><?= SecurityHelper::e($kopTelp) ?></td>
                            </tr>
                            <tr>
                                <td style="border:none;padding:0 2px 0 0;white-space:nowrap;vertical-align:top;">Fax</td>
                                <td style="border:none;padding:0 2px 0 0;vertical-align:top;">:</td>
                                <td style="border:none;padding:0;vertical-align:top;"><?= SecurityHelper::e($kopFax) ?></td>
                            </tr>
                            <tr>
                                <td style="border:none;padding:0 2px 0 0;white-space:nowrap;vertical-align:top;">Emergency</td>
                                <td style="border:none;padding:0 2px 0 0;vertical-align:top;">:</td>
                                <td style="border:none;padding:0;vertical-align:top;"><?= SecurityHelper::e($kopEmergency) ?></td>
                            </tr>
                            <tr>
                                <td style="border:none;padding:0 2px 0 0;white-space:nowrap;vertical-align:top;">Emergency Fax</td>
                                <td style="border:none;padding:0 2px 0 0;vertical-align:top;">:</td>
                                <td style="border:none;padding:0;vertical-align:top;"><?= SecurityHelper::e($kopEmergencyFax) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
    <div style="margin-top:4px;border-top:1.5px solid #000000;border-bottom:1.5px solid #000000;height:2px;"></div>
</header>

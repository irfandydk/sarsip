<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
require_once $sarsipRoot . '/services/doc_template/AiProviderService.php';
if (!class_exists('PermissionService')) {
    require_once $sarsipRoot . '/services/PermissionService.php';
}

final class SistemController extends Controller
{
    public const TABS = ['user', 'instansi', 'arsip', 'ai', 'backup'];

    public function index(?string $forcedTab = null): void
    {
        AuthHelper::requireCan('sistem', 'view');

        $rawTab = strtolower(trim((string) ($forcedTab ?? $_GET['tab'] ?? 'user')));
        $activeTab = in_array($rawTab, self::TABS, true) ? $rawTab : 'user';

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $viewData = [
            'pageTitle' => 'Sistem — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pengaturan Sistem',
            'breadcrumb' => 'Sistem / Manajemen User, Instansi, Arsip, AI & Backup',
            'settings' => $settings,
            'activeTab' => $activeTab,
            'currentUserId' => AuthHelper::id(),
        ];

        if ($activeTab === 'user') {
            $viewData['users'] = (new UserModel($pdo))->all();
        } elseif ($activeTab === 'instansi') {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            $hasLogo = false;
            foreach (['logo', 'logo_path'] as $col) {
                $cand = trim((string) ($settings[$col] ?? ''));
                if ($cand !== '' && basename($cand) === $cand && is_file($root . '/assets/' . $cand)) {
                    $hasLogo = true;
                    break;
                }
            }
            $viewData['hasLogo'] = $hasLogo;
        } elseif ($activeTab === 'arsip') {
            $signatoryMap = [];
            $sigIds = array_values(array_unique(array_filter([
                $settings['arsip_ttd_menyetujui_pegawai_id'] ?? null,
                $settings['arsip_ttd_petugas_pegawai_id'] ?? null,
                $settings['arsip_ttd_mengetahui_pegawai_id'] ?? null,
            ], static fn (mixed $v): bool => $v !== null && (int) $v > 0)));
            if ($sigIds !== []) {
                $in = implode(',', array_fill(0, count($sigIds), '?'));
                $pStmt = $pdo->prepare(
                    "SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, unit_kerja
                     FROM pegawai WHERE id_pegawai IN ({$in})"
                );
                $pStmt->execute(array_map('intval', $sigIds));
                foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                    $signatoryMap[(int) $pRow['id_pegawai']] = $pRow;
                }
            }
            $viewData['signatoryMap'] = $signatoryMap;
        } elseif ($activeTab === 'ai') {
            $viewData['aiActiveProvider'] = AiProviderService::resolveActiveProvider($settings);
            $viewData['aiProviders'] = AiProviderService::PROVIDERS;
            $viewData['geminiKeySource'] = AiProviderService::apiKeySource('gemini', $settings);
            $viewData['geminiKeyHint'] = AiProviderService::apiKeyHint('gemini', $settings);
            $viewData['geminiModels'] = AiProviderService::GEMINI_MODELS;
            $viewData['geminiModelCurrent'] = AiProviderService::resolveModel('gemini', $settings);
            $viewData['deepseekKeySource'] = AiProviderService::apiKeySource('deepseek', $settings);
            $viewData['deepseekKeyHint'] = AiProviderService::apiKeyHint('deepseek', $settings);
            $viewData['deepseekModels'] = AiProviderService::DEEPSEEK_MODELS;
            $viewData['deepseekModelCurrent'] = AiProviderService::resolveModel('deepseek', $settings);
            $viewData['aiUsingFallbackSecret'] = SecretBox::isUsingFallbackKey();
        } elseif ($activeTab === 'backup') {
            $viewData['stats'] = (new BackupService($pdo))->getBackupStats();
        }

        $this->render('admin/sistem', $viewData, 'app');
    }

    /**
     * JSON API untuk menguji koneksi Gemini atau DeepSeek langsung dari tab Sistem -> AI.
     */
    public function testAiConnection(): void
    {
        AuthHelper::requireCan('sistem', 'edit', true);
        CsrfHelper::requireValid(true);

        $rawBody = file_get_contents('php://input');
        $body = is_string($rawBody) && trim($rawBody) !== '' ? json_decode($rawBody, true) : null;
        if (!is_array($body)) {
            $body = $_POST;
        }

        $provider = strtolower(trim((string) ($body['provider'] ?? '')));
        if (!AiProviderService::isValidProvider($provider)) {
            $this->json([
                'ok' => false,
                'message' => 'Provider AI tidak valid. Pilih Google Gemini atau DeepSeek.',
            ], 400);
            return;
        }

        $overrideKey = trim((string) ($body['api_key'] ?? ''));
        $overrideModel = trim((string) ($body['model'] ?? ''));
        $settings = (new AppSettingModel(Database::pdo()))->get();

        $result = AiProviderService::testConnection($provider, $settings, $overrideKey, $overrideModel);
        $this->json($result, $result['ok'] ? 200 : 422);
    }

    /**
     * POST action untuk menyimpan tahun aktif global ke session lalu redirect aman ke halaman asal.
     */
    public function setActiveYear(): void
    {
        AuthHelper::requireLogin();
        CsrfHelper::requireValid();

        $rawYear = strtolower(trim((string) ($_POST['active_year'] ?? '')));
        if ($rawYear === '0' || $rawYear === 'all' || $rawYear === 'semua') {
            YearContextHelper::setActiveYear(0);
        } elseif (ctype_digit($rawYear)) {
            YearContextHelper::setActiveYear((int) $rawYear);
        } else {
            YearContextHelper::setActiveYear(YearContextHelper::currentYearWita());
        }

        $returnUrl = YearContextHelper::sanitizeReturnUrl(
            (string) ($_POST['return_url'] ?? ''),
            AppUrlHelper::url('?page=dashboard')
        );
        if (str_starts_with($returnUrl, '?')) {
            $returnUrl = AppUrlHelper::url($returnUrl);
        }
        $this->redirect($returnUrl);
    }
}

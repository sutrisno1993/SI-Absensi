<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class LmsSync extends BaseConfig
{
    /**
     * Sakelar utama integrasi API LMS (default FALSE agar aman untuk production).
     * Aktifkan di .env dengan: lms.enabled = true
     */
    public bool $enabled = false;

    /**
     * Identitas cabang untuk isolasi ketat (JAKARTA atau BEKASI).
     */
    public string $branch = 'JAKARTA';

    /**
     * Base URL LMS Laravel tujuan (tanpa trailing slash), contoh: https://lms-jakarta.smk11maret.id
     */
    public string $baseUrl = '';

    /**
     * Bearer Token API (harus sama dengan SITAB_API_KEY / app_settings.sitab_api_key di LMS cabang tsb).
     */
    public string $apiToken = '';

    /**
     * Timeout koneksi HTTP ke LMS dalam detik (default 5 detik agar SI-Absensi tetap responsif).
     */
    public int $timeout = 5;

    public function __construct()
    {
        parent::__construct();

        $enabledEnv = env('lms.enabled', false);
        $this->enabled = filter_var($enabledEnv, FILTER_VALIDATE_BOOLEAN);
        $this->branch  = strtoupper(trim((string) env('lms.branch', $this->branch)));
        $this->baseUrl = rtrim(trim((string) env('lms.baseUrl', $this->baseUrl)), '/');
        $this->apiToken = trim((string) env('lms.apiToken', $this->apiToken));
        $this->timeout = max(2, (int) env('lms.timeout', $this->timeout));
    }

    public function isConfigured(): bool
    {
        return $this->enabled && $this->baseUrl !== '' && $this->apiToken !== '';
    }
}

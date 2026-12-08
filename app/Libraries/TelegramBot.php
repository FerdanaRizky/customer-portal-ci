<?php

namespace App\Libraries;

use Throwable;

class TelegramBot
{
    private ConfigStore $config;
    private const API_BASE = 'https://api.telegram.org/bot';

    /** Only operational events are announced. Authentication codes and secrets are never included. */
    private const EVENT_LABELS = [
        'admin.login_success' => 'Admin berhasil login',
        'admin.logout' => 'Admin logout',
        'admin.account_created' => 'Akun admin baru dibuat',
        'admin.account_updated' => 'Data akun admin diperbarui',
        'settings.updated' => 'Pengaturan aplikasi diperbarui',
        'acs.vendor_profile_saved' => 'Vendor Profile disimpan',
        'acs.vendor_profile_deleted' => 'Vendor Profile dihapus',
        'acs.vendor_wifi_security_saved' => 'WiFi Security Config disimpan',
        'acs.vendor_wifi_security_deleted' => 'WiFi Security Config dihapus',
        'acs.device_deleted' => 'Perangkat dihapus dari GenieACS',
        'acs.device_detail_reboot_requested' => 'Perintah restart perangkat diminta',
        'acs.device_ssid_updated' => 'SSID perangkat diperbarui',
        'whatsapp.device_deleted' => 'Device WhatsApp dihapus',
        'whatsapp.pairing_cancelled' => 'Pairing WhatsApp dibatalkan',
        'whatsapp.device_restored' => 'Device WhatsApp dipulihkan',
        'whatsapp.device_selected' => 'Device WhatsApp aktif diubah',
        'whatsapp.device_created' => 'Device WhatsApp baru dibuat',
        'network_map.genieacs_synced' => 'Sinkronisasi Network Map dengan GenieACS selesai',
        'network_map.node_saved' => 'Node Network Map disimpan',
        'network_map.node_deleted' => 'Node Network Map dihapus',
        'network_map.imported' => 'Data Network Map diimpor',
        'customer.login_success' => 'Pelanggan berhasil login',
        'customer.login_link_success' => 'Pelanggan berhasil login melalui tautan',
        'customer.logout' => 'Pelanggan logout',
        'customer.wifi_parameter_update_requested' => 'Pelanggan meminta perubahan WiFi',
        'customer.device_reboot_requested' => 'Pelanggan meminta restart perangkat',
    ];

    public function __construct()
    {
        $this->config = new ConfigStore();
    }

    /** @return array<int,string> */
    public function chatIds(): array
    {
        $raw = (string) $this->config->get('telegram_authorized_chat_ids', '');
        $ids = preg_split('/[,;\s]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_unique(array_filter(array_map('trim', $ids))));
    }

    public function isConfigured(): bool
    {
        return $this->config->hasSecret('telegram_bot_token')
            && count($this->chatIds()) > 0;
    }

    public function isEnabled(): bool
    {
        return filter_var($this->config->get('telegram_bot_enabled', 'false'), FILTER_VALIDATE_BOOLEAN);
    }

    private function token(): string
    {
        return trim((string) $this->config->getSecret('telegram_bot_token', ''));
    }

    /** @return array<string,mixed> */
    private function request(string $method, array $payload = []): array
    {
        $token = $this->token();
        if ($token === '') {
            throw new \RuntimeException('Bot Token belum disimpan.');
        }

        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Ekstensi PHP cURL belum aktif pada PHP website.');
        }

        $url = self::API_BASE . $token . '/' . $method;
        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Tidak dapat memulai koneksi ke Telegram API.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            // Server IPv6 route is unavailable; force Telegram API traffic over working IPv4.
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ];

        if ($payload) {
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                curl_close($ch);
                throw new \RuntimeException('Gagal menyiapkan data permintaan Telegram.');
            }
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $json;
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }

        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $curlError = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('Koneksi Telegram gagal: ' . ($curlError ?: 'cURL error'));
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new \RuntimeException('Telegram API HTTP ' . $statusCode . ': ' . mb_substr((string) $body, 0, 300));
        }

        $decoded = json_decode((string) $body, true);

        if (!is_array($decoded) || empty($decoded['ok'])) {
            $description = is_array($decoded) ? (string) ($decoded['description'] ?? '') : '';
            throw new \RuntimeException($description !== '' ? $description : 'Telegram Bot API tidak memberikan respons yang valid.');
        }

        return $decoded;
    }

    /**
     * Pemeriksaan koneksi Telegram yang hanya membaca status API.
     * Tidak memasang/mengubah webhook dan tidak mengirim pesan.
     *
     * @return array{status:string,message:string}
     */
    public function healthCheck(): array
    {
        if (!$this->isConfigured()) {
            return [
                'status' => 'warning',
                'message' => 'Bot Token atau Authorized Chat ID belum dikonfigurasi.',
            ];
        }

        try {
            $me = $this->request('getMe');
            $bot = $me['result'] ?? [];
            if (empty($bot['is_bot'])) {
                return ['status' => 'down', 'message' => 'Telegram tidak mengembalikan akun bot yang valid.'];
            }

            $webhookResponse = $this->request('getWebhookInfo');
            $webhook = $webhookResponse['result'] ?? [];
            $webhookUrl = trim((string) ($webhook['url'] ?? ''));
            $lastError = trim((string) ($webhook['last_error_message'] ?? ''));
            $lastErrorDate = (int) ($webhook['last_error_date'] ?? 0);
            $pending = (int) ($webhook['pending_update_count'] ?? 0);
            $store = new ConfigStore();
            $lastSuccessfulDelivery = (int) $store->get('telegram_webhook_last_success_at', '0');
            // Telegram keeps last_error_message as historical diagnostic data.
            // Treat it as recovered only when this application has processed a
            // later webhook update successfully.
            $hasActiveWebhookError = $lastError !== ''
                && !($lastErrorDate > 0 && $lastSuccessfulDelivery > $lastErrorDate);

            $details = [];
            if ($lastError !== '') {
                // The Telegram API supplies diagnostic text. Remove control characters
                // and cap its length before returning it to the admin browser.
                $safeError = preg_replace('/[\\x00-\\x1F\\x7F]+/u', ' ', $lastError) ?? '';
                $safeError = trim(preg_replace('/\\s+/', ' ', $safeError) ?? $safeError);
                if (strlen($safeError) > 240) {
                    $safeError = substr($safeError, 0, 237) . '...';
                }
                $details[] = ($hasActiveWebhookError ? 'Error webhook terakhir: ' : 'Catatan error webhook sebelumnya: ') . $safeError;
                if ($lastErrorDate > 0) {
                    $details[] = 'Waktu error: ' . date('d-m-Y H:i:s', $lastErrorDate);
                }
                if (!$hasActiveWebhookError && $lastSuccessfulDelivery > $lastErrorDate) {
                    $details[] = 'Webhook berhasil diproses kembali: ' . date('d-m-Y H:i:s', $lastSuccessfulDelivery);
                }
            }

            $details[] = 'Pending updates: ' . $pending;

            if (!$this->isEnabled()) {
                return [
                    'status' => 'warning',
                    'message' => 'Token Telegram valid, tetapi Telegram Bot belum diaktifkan. ' . implode(' · ', $details),
                ];
            }

            if ($webhookUrl === '') {
                return [
                    'status' => 'warning',
                    'message' => 'Token valid, tetapi webhook Telegram belum terpasang. Buka Konfigurasi dan jalankan Test Token. ' . implode(' · ', $details),
                ];
            }

            $store = new ConfigStore();
            $baseUrl = rtrim((string) ($store->get('app_url', '') ?: config('App')->baseURL), '/');
            $expectedWebhookUrl = $baseUrl . '/api/telegram/webhook';
            if ($baseUrl !== '' && !hash_equals($expectedWebhookUrl, $webhookUrl)) {
                $details[] = 'URL webhook Telegram berbeda dari URL aplikasi saat ini.';
            }

            if ($hasActiveWebhookError) {
                return [
                    'status' => 'warning',
                    'message' => 'Telegram API terhubung, tetapi ada kegagalan pengiriman webhook yang belum diikuti pemrosesan update yang berhasil. ' . implode(' · ', $details) . ' Periksa endpoint webhook, HTTPS/SSL, dan log aplikasi.',
                ];
            }

            if ($baseUrl !== '' && !hash_equals($expectedWebhookUrl, $webhookUrl)) {
                return [
                    'status' => 'warning',
                    'message' => 'Telegram API terhubung, tetapi URL webhook tidak sesuai dengan URL aplikasi. ' . implode(' · ', $details),
                ];
            }

            return [
                'status' => 'healthy',
                'message' => 'Telegram Bot @' . (string) ($bot['username'] ?? 'bot') . ' terhubung dan webhook tersedia. ' . implode(' · ', $details),
            ];
        } catch (Throwable $e) {
            log_message('error', 'Telegram health check failed: {error}', ['error' => $e->getMessage()]);
            $safeError = preg_replace('/[\\x00-\\x1F\\x7F]+/u', ' ', $e->getMessage()) ?? '';
            $safeError = trim(preg_replace('/\\s+/', ' ', $safeError) ?? $safeError);
            if (strlen($safeError) > 180) {
                $safeError = substr($safeError, 0, 177) . '...';
            }
            return [
                'status' => 'down',
                'message' => 'Pemeriksaan Telegram gagal: ' . ($safeError !== '' ? $safeError : 'Telegram API tidak dapat diakses.'),
            ];
        }
    }

    /** Validate token, synchronize the webhook secret, and verify Telegram's stored webhook URL. */
    public function test(): array
    {
        $me = $this->request('getMe');
        $bot = $me['result'] ?? [];
        $ids = $this->chatIds();
        if (!$ids) {
            throw new \RuntimeException('Authorized Chat IDs belum diisi.');
        }

        $token = $this->token();
        $store = new ConfigStore();
        $baseUrl = rtrim((string) ($store->get('app_url', '') ?: config('App')->baseURL), '/');
        if (!preg_match('~^https://[^/]+(?:/.*)?$~i', $baseUrl)) {
            throw new \RuntimeException('URL aplikasi HTTPS belum dikonfigurasi. Isi App URL pada Pengaturan sebelum mengaktifkan Telegram Bot.');
        }

        $secret = hash('sha256', $token . (string) config('Encryption')->key);
        $webhookUrl = $baseUrl . '/api/telegram/webhook';
        $payload = [
            'url' => $webhookUrl,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => false,
        ];

        // Always synchronize the secret too: getWebhookInfo does not expose the stored secret.
        $setResult = null;
        $lastSetError = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $setResult = $this->request('setWebhook', $payload);
                $lastSetError = null;
                break;
            } catch (\RuntimeException $e) {
                $lastSetError = $e;
                if (!str_contains($e->getMessage(), 'terminated by other setWebhook') || $attempt === 3) {
                    throw $e;
                }
                usleep(700000);
            }
        }

        if ($setResult === null && $lastSetError !== null) {
            throw new \RuntimeException('Telegram belum dapat memasang webhook setelah 3 percobaan: ' . $lastSetError->getMessage(), 0, $lastSetError);
        }

        // Telegram must report the exact URL back. Do not show success on an empty or stale URL.
        $webhookInfo = [];
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $infoResponse = $this->request('getWebhookInfo');
            $webhookInfo = $infoResponse['result'] ?? [];
            $actualUrl = (string) ($webhookInfo['url'] ?? '');
            if ($actualUrl !== '' && hash_equals($webhookUrl, $actualUrl)) {
                break;
            }
            if ($attempt < 3) {
                usleep(500000);
            }
        }

        $actualUrl = (string) ($webhookInfo['url'] ?? '');
        if ($actualUrl === '' || !hash_equals($webhookUrl, $actualUrl)) {
            $detail = $actualUrl === '' ? 'Telegram mengembalikan URL webhook kosong.' : 'URL webhook Telegram berbeda dari URL aplikasi: ' . $actualUrl;
            $lastError = trim((string) ($webhookInfo['last_error_message'] ?? ''));
            if ($lastError !== '') {
                $detail .= ' Pesan error Telegram: ' . $lastError;
            }
            throw new \RuntimeException('Webhook belum terpasang dengan benar. ' . $detail);
        }

        return [
            'botUsername' => (string) ($bot['username'] ?? ''),
            'webhookUrl' => $webhookUrl,
            'authorizedChats' => count($ids),
            'webhookInfo' => [
                'url' => $actualUrl,
                'pendingUpdateCount' => (int) ($webhookInfo['pending_update_count'] ?? 0),
                'lastErrorDate' => (int) ($webhookInfo['last_error_date'] ?? 0),
                'lastErrorMessage' => (string) ($webhookInfo['last_error_message'] ?? ''),
                'maxConnections' => (int) ($webhookInfo['max_connections'] ?? 0),
                'ipAddress' => (string) ($webhookInfo['ip_address'] ?? ''),
                'allowedUpdates' => $webhookInfo['allowed_updates'] ?? [],
            ],
        ];
    }

    /** Best-effort notification; failures are logged but never interrupt the primary application action. */
    public function notify(string $event, ?string $actor = null): void
    {
        if (!$this->isEnabled() || !isset(self::EVENT_LABELS[$event])) {
            return;
        }

        $ids = $this->chatIds();
        if (!$ids || !$this->config->hasSecret('telegram_bot_token')) {
            return;
        }

        $label = self::EVENT_LABELS[$event];
        // Do not disclose customer phone numbers in operational group notifications.
        $actorText = str_starts_with($event, 'customer.') ? 'Pelanggan' : trim((string) $actor);
        $message = "🔔 Pesona Wifi\n{$label}";
        if ($actorText !== '') {
            $message .= "\nAktor: " . mb_substr($actorText, 0, 100);
        }
        $message .= "\nWaktu: " . date('d-m-Y H:i:s');

        foreach ($ids as $chatId) {
            try {
                $this->request('sendMessage', ['chat_id' => $chatId, 'text' => $message]);
            } catch (Throwable $e) {
                log_message('error', 'Telegram notification failed for event {event}: {error}', [
                    'event' => $event,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}

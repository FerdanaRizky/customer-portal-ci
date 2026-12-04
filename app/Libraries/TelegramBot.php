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
        'acs.vendor_mapping_saved' => 'Vendor Parameter Mapping disimpan',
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

    /** Validate token and register the HTTPS webhook for interactive Telegram updates. */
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
        $current = $this->request('getWebhookInfo');
        $currentUrl = (string) ($current['result']['url'] ?? '');

        if (!hash_equals($webhookUrl, $currentUrl)) {
            $payload = [
                'url' => $webhookUrl,
                'secret_token' => $secret,
                'allowed_updates' => ['message', 'callback_query'],
                'drop_pending_updates' => false,
            ];
            try {
                $this->request('setWebhook', $payload);
            } catch (\RuntimeException $e) {
                if (!str_contains($e->getMessage(), 'terminated by other setWebhook')) {
                    throw $e;
                }
                // Another request may be registering this bot at the same time.
                usleep(500000);
                $latest = $this->request('getWebhookInfo');
                if (!hash_equals($webhookUrl, (string) ($latest['result']['url'] ?? ''))) {
                    $this->request('setWebhook', $payload);
                }
            }
        }

        $webhookInfo = $this->request('getWebhookInfo')['result'] ?? [];
        return [
            'botUsername' => (string) ($bot['username'] ?? ''),
            'webhookUrl' => $webhookUrl,
            'authorizedChats' => count($ids),
            'webhookInfo' => [
                'url' => (string) ($webhookInfo['url'] ?? ''),
                'pendingUpdateCount' => (int) ($webhookInfo['pending_update_count'] ?? 0),
                'lastErrorDate' => (int) ($webhookInfo['last_error_date'] ?? 0),
                'lastErrorMessage' => (string) ($webhookInfo['last_error_message'] ?? ''),
                'maxConnections' => (int) ($webhookInfo['max_connections'] ?? 0),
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

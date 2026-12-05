<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ConfigStore;
use App\Libraries\GenieAcsClient;

final class TelegramWebhookController extends BaseController
{
    private function botRequest(string $method, array $payload = []): array
    {
        $store = new ConfigStore();
        $token = trim((string) $store->getSecret('telegram_bot_token', ''));
        if ($token === '') {
            throw new \RuntimeException('Telegram Bot Token belum dikonfigurasi.');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Ekstensi PHP cURL belum aktif pada PHP website.');
        }

        $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Tidak dapat memulai koneksi ke Telegram API.');
        }

        $headers = ['Accept: application/json'];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($payload !== []) {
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
        $data = json_decode((string) $body, true);
        if (!is_array($data) || empty($data['ok'])) {
            $description = is_array($data) ? (string) ($data['description'] ?? 'Telegram API request gagal.') : 'Respons Telegram tidak valid.';
            throw new \RuntimeException('Telegram API HTTP ' . $statusCode . ': ' . $description);
        }
        return $data;
    }

    private function allowedChatIds(): array
    {
        $raw = (new ConfigStore())->get('telegram_authorized_chat_ids', '');
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $raw) ?: []))));
    }

    public function webhook()
    {
        $store = new ConfigStore();
        $enabled = filter_var($store->get('telegram_bot_enabled', 'false'), FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            log_message('warning', 'Telegram webhook rejected: bot disabled.');
            return $this->response->setStatusCode(403)->setBody('disabled');
        }
        $token = (string) $store->getSecret('telegram_bot_token', '');
        $secret = hash('sha256', $token . (string) config('Encryption')->key);
        $provided = (string) $this->request->getHeaderLine('X-Telegram-Bot-Api-Secret-Token');
        if ($token === '' || $provided === '' || !hash_equals($secret, $provided)) {
            log_message('warning', 'Telegram webhook rejected: secret validation failed (tokenConfigured={configured}, headerPresent={headerPresent}).', [
                'configured' => $token !== '' ? 'yes' : 'no',
                'headerPresent' => $provided !== '' ? 'yes' : 'no',
            ]);
            return $this->response->setStatusCode(403)->setBody('forbidden');
        }

        $update = $this->request->getJSON(true);
        if (!is_array($update)) {
            log_message('warning', 'Telegram webhook rejected: invalid JSON payload.');
            return $this->response->setStatusCode(400)->setBody('bad request');
        }
        log_message('info', 'Telegram webhook received update_id={updateId}, type={type}.', [
            'updateId' => (string) ($update['update_id'] ?? 'unknown'),
            'type' => isset($update['message']) ? 'message' : (isset($update['callback_query']) ? 'callback_query' : 'other'),
        ]);

        try {
            $this->handleUpdate($update);
        } catch (\Throwable $e) {
            log_message('error', 'Telegram webhook processing failed (update_id={updateId}): {error}', [
                'updateId' => (string) ($update['update_id'] ?? 'unknown'),
                'error' => $e->getMessage(),
            ]);
            // Telegram can retry a failed update instead of silently dropping it.
            return $this->response->setStatusCode(500)->setBody('processing failed');
        }
        return $this->response->setStatusCode(200)->setBody('ok');
    }

    private function handleUpdate(array $update): void
    {
        $message = $update['message'] ?? null;
        $callback = $update['callback_query'] ?? null;
        $chatId = (string) ($message['chat']['id'] ?? $callback['message']['chat']['id'] ?? '');
        if ($chatId === '' || !in_array($chatId, $this->allowedChatIds(), true)) {
            if ($chatId !== '') $this->send($chatId, '⛔ Chat ID ini tidak diizinkan.');
            return;
        }

        if ($callback) {
            $this->botRequest('answerCallbackQuery', ['callback_query_id' => $callback['id']]);
            $this->handleAction($chatId, (string) ($callback['data'] ?? ''));
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '') return;
        $state = $this->getState($chatId);
        if (str_starts_with($text, '/start') || $text === '« Menu Utama') {
            $this->setState($chatId, null);
            $this->send($chatId, "🤖 <b>GenieACS Portal Bot</b>\n\nSelamat datang. Kelola perangkat ONT melalui menu di bawah ini.", $this->mainKeyboard());
            return;
        }
        if ($text === '/help') {
            $this->send($chatId, "Perintah tersedia:\n/start — Menu utama\n/help — Bantuan\n\nGunakan tombol menu untuk mencari dan mengelola ONT.");
            return;
        }
        if ($text === '📱 ONT Device') {
            $this->setState($chatId, null);
            $this->send($chatId, "📱 <b>ONT Device Management</b>\n\nPilih daftar perangkat yang ingin ditampilkan.", [
                'keyboard' => [[['text' => '📱 All ONT']], [['text' => '🔎 Filter By ODP']], [['text' => '🔴 ONT Offline']], [['text' => '« Back']]],
                'resize_keyboard' => true
            ]);
            return;
        }
        if ($text === '🔎 Search ONT') {
            $this->setState($chatId, 'search');
            $this->send($chatId, "🔎 <b>Search ONT</b>\n\nKirim PPPoE atau Serial Number untuk mencari perangkat. Minimal 3 karakter.", [
                'keyboard' => [[['text' => '« Menu Utama']]],
                'resize_keyboard' => true
            ]);
            return;
        }
        if ($text === '📱 All ONT' || $text === '🔴 ONT Offline') {
            $this->listDevices($chatId, $text === '🔴 ONT Offline');
            return;
        }
        if ($text === '🔎 Filter By ODP') {
            $this->listOdps($chatId);
            return;
        }
        if ($text === '« Back') {
            $this->send($chatId, 'Pilih menu:', $this->mainKeyboard());
            return;
        }
        if (($state['mode'] ?? '') === 'search') {
            if (mb_strlen($text) < 3) {
                $this->send($chatId, 'Minimal 3 karakter. Silakan kirim PPPoE atau Serial Number.');
                return;
            }
            $this->searchDevices($chatId, mb_substr($text, 0, 100));
            return;
        }
        if (($state['mode'] ?? '') === 'wifi_input') {
            $field = (string) ($state['field'] ?? '');
            $valid = $field === 'ssid_name'
                ? (trim($text) !== '' && mb_strlen($text) <= 32)
                : ($field === 'ssid_password' && mb_strlen($text) >= 8 && mb_strlen($text) <= 63);
            if (!$valid) {
                $this->send($chatId, $field === 'ssid_name' ? 'Nama SSID harus 1-32 karakter. Kirim ulang:' : 'Password WiFi harus 8-63 karakter. Kirim ulang:');
                return;
            }
            $this->setState($chatId, 'wifi_confirm', [
                'deviceId' => (string) ($state['deviceId'] ?? ''),
                'family' => (string) ($state['family'] ?? ''),
                'index' => (string) ($state['index'] ?? ''),
                'field' => $field,
                'pendingValue' => $text,
            ]);
            $preview = $field === 'ssid_password' ? '•••••••• (disembunyikan)' : esc($text);
            $this->send($chatId, "⚠️ <b>Konfirmasi perubahan WiFi</b>\nField: " . ($field === 'ssid_name' ? 'Nama SSID' : 'Password WiFi') . "\nNilai: " . $preview . "\n\nKirim perubahan ke GenieACS?", [
                'inline_keyboard' => [[
                    ['text' => '✅ Ya, Terapkan', 'callback_data' => $this->callbackData('wificonfirm')],
                    ['text' => 'Batal', 'callback_data' => $this->callbackData('cancel')]
                ]]
            ]);
            return;
        }
        if (($state['mode'] ?? '') === 'tag_add' || ($state['mode'] ?? '') === 'tag_remove') {
            $deviceId = (string) ($state['deviceId'] ?? '');
            $action = $state['mode'] === 'tag_add' ? 'POST' : 'DELETE';
            $tag = trim($text);
            if ($deviceId === '' || !preg_match('/^[A-Za-z0-9_.-]+(?::[A-Za-z0-9_. -]+)?$/', $tag)) {
                $this->send($chatId, 'Format tag tidak valid. Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.');
                return;
            }
            $acs = new GenieAcsClient();
            $acs->request($action, 'devices/' . rawurlencode($deviceId) . '/tags/' . rawurlencode($tag));
            $this->setState($chatId, null);
            $this->send($chatId, '✅ Tag berhasil ' . ($action === 'POST' ? 'ditambahkan.' : 'dihapus.'));
            $this->deviceDetail($chatId, $deviceId);
            return;
        }
        $this->send($chatId, 'Gunakan tombol menu atau ketik /start untuk membuka menu utama.', $this->mainKeyboard());
    }

    private function mainKeyboard(): array
    {
        return ['keyboard' => [[['text' => '📱 ONT Device']], [['text' => '🔎 Search ONT']]], 'resize_keyboard' => true];
    }

    private function send(string $chatId, string $text, ?array $keyboard = null): void
    {
        $payload = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        if ($keyboard !== null) $payload['reply_markup'] = $keyboard;
        $this->botRequest('sendMessage', $payload);
    }

    private function getState(string $chatId): array
    {
        $raw = (new ConfigStore())->get('telegram_state_' . $chatId, '');
        $state = json_decode((string) $raw, true);
        return is_array($state) ? $state : [];
    }

    private function setState(string $chatId, ?string $mode, array $extra = []): void
    {
        (new ConfigStore())->set('telegram_state_' . $chatId, $mode === null ? null : json_encode(['mode' => $mode, ...$extra]));
    }

    private function value(array $source, string $path, $default = '-')
    {
        $v = $source;
        foreach (explode('.', $path) as $part) {
            if (!is_array($v) || !array_key_exists($part, $v)) return $default;
            $v = $v[$part];
        }
        if (is_array($v) && array_key_exists('_value', $v)) $v = $v['_value'];
        return is_scalar($v) ? $v : $default;
    }

    private function fetchDevices(int $limit = 100): array
    {
        $acs = new GenieAcsClient();
        return $acs->request('GET', 'devices/?projection=_id,_deviceId,_tags,_lastInform,InternetGatewayDevice.DeviceInfo,InternetGatewayDevice.LANDevice.1.WLANConfiguration,VirtualParameters&limit=' . max(1, min(500, $limit)));
    }

    private function listDevices(string $chatId, bool $offline = false, ?string $odp = null, int $page = 1): void
    {
        $devices = $this->fetchDevices();
        $threshold = (float) ((new ConfigStore())->get('ont_refresh_intervals', '') ? ((json_decode((new ConfigStore())->get('ont_refresh_intervals', ''), true)['onlineThreshold'] ?? 10)) : 10);
        $lines = [];
        foreach ($devices as $device) {
            if (!is_array($device) || empty($device['_id'])) continue;
            $last = strtotime((string) ($device['_lastInform'] ?? '')) ?: 0;
            $isOffline = $last === 0 || (time() - $last) > max(60, $threshold * 60);
            if ($offline && !$isOffline) continue;
            if ($odp !== null) {
                $mapped = db_connect()->table('network_map_nodes')->where('node_type', 'ont')->where('genieacs_device_id', (string) $device['_id'])->get()->getRowArray();
                if (!$mapped || (int) ($mapped['parent_id'] ?? 0) !== (int) $odp) continue;
            }
            $id = (string) $device['_id'];
            $sn = (string) ($device['_deviceId']['_SerialNumber'] ?? $this->value($device, 'InternetGatewayDevice.DeviceInfo.SerialNumber', '-'));
            $model = (string) $this->value($device, 'InternetGatewayDevice.DeviceInfo.ProductClass', '-');
            $lines[] = ['text' => ($isOffline ? '🔴 ' : '🟢 ') . mb_substr($sn, 0, 30) . ' · ' . mb_substr($model, 0, 18), 'callback_action' => 'device:' . base64_encode($id)];
        }
        if (!$lines) {
            $this->send($chatId, $offline ? 'Tidak ada ONT offline.' : 'Belum ada perangkat ONT.');
            return;
        }
        $perPage = 10;
        $total = count($lines);
        $pages = (int) ceil($total / $perPage);
        $page = max(1, min($pages, $page));
        $visibleLines = array_slice($lines, ($page - 1) * $perPage, $perPage);
        $buttons = array_map(fn (array $line): array => [[
            'text' => $line['text'],
            'callback_data' => $this->callbackData($line['callback_action']),
        ]], $visibleLines);
        $nav = [];
        if ($page > 1) $nav[] = ['text' => '‹ Sebelumnya', 'callback_data' => $this->callbackData('page:' . ($offline ? 'offline' : 'all') . ':' . ($page - 1))];
        if ($page < $pages) $nav[] = ['text' => 'Berikutnya ›', 'callback_data' => $this->callbackData('page:' . ($offline ? 'offline' : 'all') . ':' . ($page + 1))];
        if ($nav) $buttons[] = $nav;
        $this->send($chatId, ($offline ? '🔴 <b>ONT Offline</b>' : '📱 <b>Daftar ONT</b>') . "\nTotal: " . $total . "\nHalaman " . $page . ' dari ' . $pages . "\nPilih perangkat untuk melihat detail:", [
            'inline_keyboard' => $buttons
        ]);
    }

    private function searchDevices(string $chatId, string $term): void
    {
        $devices = $this->fetchDevices();
        $matches = [];
        $store = new ConfigStore();
        $vp = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true) ?: [];
        $pppoePath = (string) ($vp['pppoe'] ?? 'VirtualParameters.pppoeUsername2');
        foreach ($devices as $device) {
            if (!is_array($device) || empty($device['_id'])) continue;
            $sn = (string) ($device['_deviceId']['_SerialNumber'] ?? $this->value($device, 'InternetGatewayDevice.DeviceInfo.SerialNumber', ''));
            $pppoe = (string) $this->value($device, $pppoePath, '');
            if (stripos($sn, $term) !== false || stripos($pppoe, $term) !== false) {
                $matches[] = ['text' => mb_substr($sn . ' · ' . $pppoe, 0, 60), 'callback_data' => $this->callbackData('device:' . base64_encode((string) $device['_id']))];
            }
            if (count($matches) >= 30) break;
        }
        if (!$matches) {
            $this->send($chatId, 'Tidak ditemukan ONT yang cocok dengan <code>' . esc($term) . '</code>.');
            return;
        }
        $this->send($chatId, '🔎 <b>Hasil pencarian ONT</b>\nDitemukan ' . count($matches) . ' perangkat. Pilih perangkat:', ['inline_keyboard' => array_chunk($matches, 1)]);
    }

    private function listOdps(string $chatId): void
    {
        $rows = db_connect()->table('network_map_nodes')->select('id,name')->where('node_type', 'odp')->orderBy('name', 'ASC')->get()->getResultArray();
        if (!$rows) {
            $this->send($chatId, 'Belum ada data ODP pada Network Map.');
            return;
        }
        $buttons = [];
        foreach ($rows as $row) $buttons[] = [['text' => '📦 ' . mb_substr((string) $row['name'], 0, 50), 'callback_data' => $this->callbackData('odp:' . (int) $row['id'])]];
        $this->send($chatId, '🔎 <b>Pilih ODP untuk filter ONT</b>', ['inline_keyboard' => $buttons]);
    }


    /**
     * Telegram limits callback_data to 64 bytes. Store the real action server-side
     * and send only a short opaque reference to Telegram.
     */
    private function callbackData(string $action): string
    {
        $token = bin2hex(random_bytes(9));
        (new ConfigStore())->set(
            'telegram_callback_' . $token,
            json_encode(['action' => $action, 'expires' => time() + 86400], JSON_UNESCAPED_SLASHES)
        );

        return 'cb:' . $token;
    }

    private function resolveCallback(string $callbackData): ?string
    {
        if (!preg_match('/^cb:([a-f0-9]{18})$/', $callbackData, $matches)) {
            return $callbackData;
        }

        $store = new ConfigStore();
        $key = 'telegram_callback_' . $matches[1];
        $raw = $store->get($key, '');
        $entry = json_decode((string) $raw, true);

        if (!is_array($entry) || !is_string($entry['action'] ?? null)
            || (int) ($entry['expires'] ?? 0) < time()) {
            return null;
        }

        return $entry['action'];
    }

    private function handleAction(string $chatId, string $action): void
    {
        $resolvedAction = $this->resolveCallback($action);
        if ($resolvedAction === null) {
            $this->send($chatId, 'Tombol sudah kedaluwarsa. Silakan buka /start kembali.');
            return;
        }
        $action = $resolvedAction;
        if (str_starts_with($action, 'wififield:')) {
            $parts = explode(':', $action);
            $id = base64_decode($parts[1] ?? '', true);
            $family = (string) ($parts[2] ?? '');
            $index = (string) ($parts[3] ?? '');
            $field = (string) ($parts[4] ?? '');
            if ($id === false || !in_array($family, ['wlan', 'wifi'], true) || !preg_match('/^\\d{1,4}$/', $index)
                || !in_array($field, ['ssid_name', 'ssid_password'], true)) {
                $this->send($chatId, 'Pilihan WiFi tidak valid.'); return;
            }
            $this->setState($chatId, 'wifi_input', ['deviceId' => $id, 'family' => $family, 'index' => $index, 'field' => $field]);
            $this->send($chatId, $field === 'ssid_name' ? 'Kirim nama SSID baru (1-32 karakter):' : 'Kirim password WiFi baru (8-63 karakter). Input tidak akan ditampilkan kembali:');
            return;
        }
        if ($action === 'wifimenu:' || str_starts_with($action, 'wifimenu:')) {
            $id = base64_decode(substr($action, 9), true);
            if ($id !== false && $id !== '') $this->deviceDetail($chatId, $id);
            return;
        }
        if ($action === 'wificonfirm') {
            $pending = $this->getState($chatId);
            if (($pending['mode'] ?? '') !== 'wifi_confirm' || empty($pending['deviceId']) || !isset($pending['pendingValue'])) {
                $this->send($chatId, 'Konfirmasi tidak valid atau sudah kedaluwarsa.'); return;
            }
            try {
                $taskId = (new \App\Libraries\AcsWifiWriteService())->update(
                    (string) $pending['deviceId'], (string) $pending['family'], (string) $pending['index'],
                    (string) $pending['field'], (string) $pending['pendingValue']
                );
                $deviceId = (string) $pending['deviceId'];
                $this->setState($chatId, null);
                $this->send($chatId, '✅ Perintah perubahan WiFi diterima GenieACS.' . ($taskId !== '' ? "\nTask ID: <code>" . esc($taskId) . '</code>' : '') . "\nPerangkat akan menerapkannya saat terhubung ke ACS.");
                $this->deviceDetail($chatId, $deviceId);
            } catch (\Throwable $e) {
                log_message('error', 'Telegram WiFi update failed: {error}', ['error' => $e->getMessage()]);
                $this->send($chatId, '❌ Gagal mengirim perubahan WiFi: ' . esc($e->getMessage()));
            }
            return;
        }
        if (str_starts_with($action, 'page:')) {
            $parts = explode(':', $action);
            $this->listDevices($chatId, ($parts[1] ?? '') === 'offline', null, (int) ($parts[2] ?? 1));
            return;
        }
        if (str_starts_with($action, 'device:')) {
            $id = base64_decode(substr($action, 7), true);
            if ($id !== false && $id !== '') $this->deviceDetail($chatId, $id);
            return;
        }
        if (str_starts_with($action, 'odp:')) {
            $id = (int) substr($action, 4);
            $odp = db_connect()->table('network_map_nodes')->where('id', $id)->where('node_type', 'odp')->get()->getRowArray();
            if (!$odp) { $this->send($chatId, 'ODP tidak ditemukan.'); return; }
            $nodes = db_connect()->table('network_map_nodes')->where('node_type', 'ont')->where('parent_id', $id)->orderBy('name', 'ASC')->get()->getResultArray();
            $buttons = [];
            foreach ($nodes as $node) {
                $deviceId = trim((string) ($node['genieacs_device_id'] ?? ''));
                if ($deviceId === '') continue;
                $buttons[] = [['text' => '📱 ' . mb_substr((string) ($node['name'] ?: $deviceId), 0, 45), 'callback_data' => $this->callbackData('device:' . base64_encode($deviceId))]];
            }
            $this->send($chatId, '📦 <b>' . esc((string) $odp['name']) . '</b>\nPerangkat ONT terhubung: ' . count($buttons) . '\nPilih perangkat:', $buttons ? ['inline_keyboard' => $buttons] : null);
            return;
        }
        if (str_starts_with($action, 'taskstatus:')) {
            $parts = explode(':', substr($action, 11), 2);
            $deviceId = isset($parts[0]) ? base64_decode($parts[0], true) : false;
            $taskId = isset($parts[1]) ? base64_decode($parts[1], true) : false;
            if ($deviceId === false || $taskId === false || trim($deviceId) === '' || trim($taskId) === '') {
                $this->send($chatId, '❌ Data pemeriksaan task tidak valid. Silakan lakukan SUMMON ulang.');
                return;
            }

            // Read GenieACS state independently from Telegram delivery.
            try {
                $taskState = (new GenieAcsClient())->refreshTaskStatus($deviceId, $taskId);
            } catch (\Throwable $e) {
                log_message('error', 'GenieACS task status lookup failed for {device}, task {task}: {error}', [
                    'device' => $deviceId,
                    'task' => $taskId,
                    'error' => $e->getMessage(),
                ]);
                try {
                    $this->send($chatId, '❌ Tidak dapat membaca status task dari GenieACS: ' . esc($e->getMessage()));
                } catch (\Throwable $notifyError) {
                    log_message('error', 'Telegram task status error notification failed: {error}', ['error' => $notifyError->getMessage()]);
                }
                return;
            }

            $status = (string) ($taskState['status'] ?? 'unknown');
            if ($status === 'pending') {
                $message = '⏳ Task SUMMON masih menunggu atau diproses oleh GenieACS.';
                $keyboard = [
                    'inline_keyboard' => [[[
                        'text' => '🔄 Periksa Status Lagi',
                        'callback_data' => $this->callbackData('taskstatus:' . base64_encode($deviceId) . ':' . base64_encode($taskId))
                    ]]]
                ];
            } elseif ($status === 'fault') {
                $message = '❌ <b>SUMMON gagal</b>' .
                    "\nKode: <code>" . esc((string) ($taskState['code'] ?? 'unknown')) . '</code>' .
                    "\nPesan: " . esc((string) ($taskState['message'] ?? 'Task gagal pada sesi TR-069.')) .
                    "\nPercobaan: " . (int) ($taskState['retries'] ?? 0);
                $keyboard = null;
            } elseif ($status === 'done') {
                $message = '✅ Task SUMMON selesai diproses GenieACS. Periksa Last Inform serta parameter perangkat untuk memastikan data terbaru sudah masuk.';
                $keyboard = null;
            } else {
                $message = 'ℹ️ Status task tidak dikenali: ' . esc($status);
                $keyboard = null;
            }

            try {
                $this->send($chatId, $message, $keyboard);
            } catch (\Throwable $e) {
                // Status GenieACS sudah didapat; jangan salah label sebagai kegagalan GenieACS.
                log_message('error', 'Telegram task status notification failed for task {task}, GenieACS status {status}: {error}', [
                    'task' => $taskId,
                    'status' => $status,
                    'error' => $e->getMessage(),
                ]);
            }
            return;
        }

        if (str_starts_with($action, 'summon_wifi:') || str_starts_with($action, 'summon:')) {
            $isWifi = str_starts_with($action, 'summon_wifi:');
            $encodedId = substr($action, $isWifi ? 12 : 7);
            $id = base64_decode($encodedId, true);
            if ($id === false || trim($id) === '') {
                $this->send($chatId, '❌ Perintah refresh gagal: identitas perangkat tidak valid. Buka ulang detail ONT lalu coba lagi.');
                return;
            }

            $objectName = $isWifi ? 'InternetGatewayDevice.LANDevice.1' : '';
            $lockKey = 'telegram_refresh_lock_' . hash('sha256', $id . '|' . $objectName);
            $db = db_connect();
            $lockToken = bin2hex(random_bytes(12));
            $lockValue = json_encode([
                'token' => $lockToken,
                'expires' => time() + 30,
            ], JSON_UNESCAPED_SLASHES);
            $lockAcquired = false;

            // Atomically claim the per-device request slot using the unique
            // setting_key index. This works across concurrent PHP workers.
            $existingLock = $db->table('settings')
                ->select('setting_value')
                ->where('setting_key', $lockKey)
                ->get()
                ->getRowArray();

            if ($existingLock) {
                $oldLock = json_decode((string) ($existingLock['setting_value'] ?? ''), true);
                if (is_array($oldLock) && (int) ($oldLock['expires'] ?? 0) > time()) {
                    $this->send($chatId, '⏳ Permintaan refresh untuk ONT ini sedang diproses. Tunggu sebentar sebelum mencoba lagi.');
                    return;
                }

                $updated = $db->table('settings')
                    ->where('setting_key', $lockKey)
                    ->where('setting_value', (string) ($existingLock['setting_value'] ?? ''))
                    ->update([
                        'setting_value' => $lockValue,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                $lockAcquired = $updated && $db->affectedRows() > 0;
            } else {
                try {
                    $db->table('settings')->insert([
                        'setting_key' => $lockKey,
                        'setting_value' => $lockValue,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $lockAcquired = true;
                } catch (\\Throwable $lockError) {
                    // A concurrent request may have inserted the unique key.
                    $this->send($chatId, '⏳ Permintaan refresh untuk ONT ini sedang diproses. Tunggu sebentar sebelum mencoba lagi.');
                    return;
                }
            }

            if (!$lockAcquired) {
                $this->send($chatId, '⏳ Permintaan refresh untuk ONT ini sedang diproses. Tunggu sebentar sebelum mencoba lagi.');
                return;
            }

            try {
                $acs = new GenieAcsClient();
                $existingTask = $acs->findPendingRefreshTask($id, $objectName);
                if ($existingTask !== null) {
                    $taskId = (string) $existingTask['_id'];
                    $message = '⏳ Permintaan refresh untuk ONT ini sudah ada di antrean GenieACS.' .
                        ($taskId !== '' ? "\\nTask ID: <code>" . esc($taskId) . '</code>' : '');
                    $keyboard = $taskId !== '' ? [
                        'inline_keyboard' => [[[
                            'text' => '🔎 Periksa Status SUMMON',
                            'callback_data' => $this->callbackData('taskstatus:' . base64_encode($id) . ':' . base64_encode($taskId))
                        ]]]
                    ] : null;
                    $this->send($chatId, $message, $keyboard);
                    return;
                }

                $result = $acs->refreshObject($id, $objectName, true);
            } catch (\\Throwable $e) {
                log_message('error', 'GenieACS {action} request failed for device {device}: {error}', [
                    'action' => $isWifi ? 'Summon WiFi' : 'Summon',
                    'device' => $id,
                    'error' => $e->getMessage(),
                ]);
                $this->send($chatId, '❌ GenieACS gagal menerima permintaan ' . ($isWifi ? 'refresh WiFi' : 'SUMMON') . ': ' . esc($e->getMessage()));
                return;
            } finally {
                if ($lockAcquired) {
                    $db->table('settings')
                        ->where('setting_key', $lockKey)
                        ->where('setting_value', $lockValue)
                        ->delete();
                }
            }
            $taskId = trim((string) ($result['taskId'] ?? ''));
            $label = $isWifi ? 'refresh WiFi' : 'SUMMON seluruh parameter';
            $message = '✅ Permintaan ' . $label . ' berhasil dimasukkan ke antrean GenieACS.';
            if ($taskId !== '') {
                $message .= "\nTask ID: <code>" . esc($taskId) . '</code>';
            }
            $message .= "\nGenieACS diminta menghubungi ONT melalui Connection Request agar refresh dapat segera dijalankan. Jika ONT tidak dapat dijangkau, task tetap menunggu Inform berikutnya.";
            $keyboard = $taskId !== '' ? [
                'inline_keyboard' => [[[
                    'text' => '🔎 Periksa Status SUMMON',
                    'callback_data' => $this->callbackData('taskstatus:' . base64_encode($id) . ':' . base64_encode($taskId))
                ]]]
            ] : null;

            try {
                $this->send($chatId, $message, $keyboard);
            } catch (\Throwable $e) {
                log_message('error', 'Telegram SUMMON notification failed after GenieACS accepted task {task}: {error}', [
                    'task' => $taskId !== '' ? $taskId : '(task id unavailable)',
                    'error' => $e->getMessage(),
                ]);
            }
            return;
        }
        if (str_starts_with($action, 'reboot:')) {
            $id = base64_decode(substr($action, 7), true);
            if ($id) $this->send($chatId, '⚠️ <b>Konfirmasi Reboot</b>\nPerangkat akan restart dan terputus sementara.', ['inline_keyboard' => [[['text' => 'Ya, Reboot', 'callback_data' => $this->callbackData('reboot_yes:' . base64_encode($id))], ['text' => 'Batal', 'callback_data' => $this->callbackData('cancel')]]]]);
            return;
        }
        if (str_starts_with($action, 'reboot_yes:')) {
            $id = base64_decode(substr($action, 11), true);
            if ($id) {
                (new GenieAcsClient())->command($id, 'reboot');
                $this->send($chatId, '✅ Perintah reboot dikirim ke GenieACS.');
            }
            return;
        }
        if (str_starts_with($action, 'tagadd:') || str_starts_with($action, 'tagremove:')) {
            $add = str_starts_with($action, 'tagadd:');
            $id = base64_decode(substr($action, $add ? 7 : 10), true);
            if ($id) {
                $this->setState($chatId, $add ? 'tag_add' : 'tag_remove', ['deviceId' => $id]);
                $this->send($chatId, $add ? 'Kirim nama tag yang akan ditambahkan:' : 'Kirim nama tag yang akan dihapus:');
            }
            return;
        }
        if ($action === 'cancel') { $this->setState($chatId, null); $this->send($chatId, 'Aksi dibatalkan.'); }
    }

    private function deviceDetail(string $chatId, string $deviceId): void
    {
        $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
        $rows = (new GenieAcsClient())->request('GET', 'devices/?query=' . $query . '&projection=_id,_deviceId,_tags,_lastInform,InternetGatewayDevice.DeviceInfo,InternetGatewayDevice.LANDevice,Device.DeviceInfo,Device.WiFi,VirtualParameters&limit=1');
        $d = $rows[0] ?? null;
        if (!$d) { $this->send($chatId, 'Perangkat tidak ditemukan di GenieACS.'); return; }
        $sn = (string) ($d['_deviceId']['_SerialNumber'] ?? $this->value($d, 'InternetGatewayDevice.DeviceInfo.SerialNumber'));
        $model = (string) $this->value($d, 'InternetGatewayDevice.DeviceInfo.ProductClass', $this->value($d, 'Device.DeviceInfo.ProductClass'));
        $vendor = (string) $this->value($d, 'InternetGatewayDevice.DeviceInfo.Manufacturer', $this->value($d, 'Device.DeviceInfo.Manufacturer'));
        $last = (string) ($d['_lastInform'] ?? '-');
        $store = new ConfigStore();
        $vp = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true) ?: [];
        $pppoePath = (string) ($vp['pppoe'] ?? 'VirtualParameters.pppoeUsername2');
        $rxPath = (string) ($vp['rxPower'] ?? 'VirtualParameters.RXPower');
        $tempPath = (string) ($vp['temperature'] ?? 'VirtualParameters.gettemp');
        $pppoe = (string) $this->value($d, $pppoePath, '-');
        $rx = (string) $this->value($d, $rxPath, '-');
        $temp = (string) $this->value($d, $tempPath, '-');
        $odpNode = db_connect()->table('network_map_nodes n')->select('p.name AS odp_name')
            ->join('network_map_nodes p', 'p.id = n.parent_id', 'left')
            ->where('n.node_type', 'ont')->where('n.genieacs_device_id', $deviceId)->get()->getRowArray();
        $odpName = (string) ($odpNode['odp_name'] ?? '-');
        $tags = implode(', ', $d['_tags'] ?? []);
        $ssidButtons = [];
        $ssidLines = [];
        $legacy = $d['InternetGatewayDevice']['LANDevice'] ?? [];
        foreach ($legacy as $lanData) {
            foreach (($lanData['WLANConfiguration'] ?? []) as $ssidIndex => $ssidData) {
                if (!is_array($ssidData) || !is_numeric($ssidIndex)) continue;
                $name = (string) $this->value($ssidData, 'SSID', '');
                if ($name === '') continue;
                $enabled = filter_var($this->value($ssidData, 'Enable', false), FILTER_VALIDATE_BOOLEAN);
                $ssidLines[] = ($enabled ? '🟢 ' : '🔴 ') . 'SSID ' . (int) $ssidIndex . ': ' . esc($name);
                $b = base64_encode($deviceId);
                $ssidButtons[] = [[
                    'text' => '✏️ ' . mb_substr($name, 0, 24) . ' (SSID ' . $ssidIndex . ')',
                    'callback_data' => $this->callbackData('wififield:' . $b . ':wlan:' . $ssidIndex . ':ssid_name')
                ]];
                $ssidButtons[] = [[
                    'text' => '🔐 Password SSID ' . $ssidIndex,
                    'callback_data' => $this->callbackData('wififield:' . $b . ':wlan:' . $ssidIndex . ':ssid_password')
                ]];
            }
        }
        foreach (($d['Device']['WiFi']['SSID'] ?? []) as $ssidIndex => $ssidData) {
            if (!is_array($ssidData) || !is_numeric($ssidIndex)) continue;
            $name = (string) $this->value($ssidData, 'SSID', '');
            if ($name === '') continue;
            $enabled = filter_var($this->value($ssidData, 'Enable', false), FILTER_VALIDATE_BOOLEAN);
            $ssidLines[] = ($enabled ? '🟢 ' : '🔴 ') . 'SSID ' . (int) $ssidIndex . ' (TR-181): ' . esc($name);
            $b = base64_encode($deviceId);
            $ssidButtons[] = [[
                'text' => '✏️ ' . mb_substr($name, 0, 24) . ' (TR-181 ' . $ssidIndex . ')',
                'callback_data' => $this->callbackData('wififield:' . $b . ':wifi:' . $ssidIndex . ':ssid_name')
            ]];
            $ssidButtons[] = [[
                'text' => '🔐 Password TR-181 ' . $ssidIndex,
                'callback_data' => $this->callbackData('wififield:' . $b . ':wifi:' . $ssidIndex . ':ssid_password')
            ]];
        }
        $ssidText = $ssidLines ? "\n\n📶 <b>WiFi / SSID</b>\n" . implode("\n", $ssidLines) : "\n\n📶 Data SSID belum tersedia. Lakukan Summon WiFi terlebih dahulu.";
        $text = "📱 <b>Device Detail</b>\n\nSerial: <code>" . esc($sn) . "</code>\nProduct Class: " . esc($model) . "\nVendor: " . esc($vendor) . "\nODP: " . esc($odpName) . "\nRX Power: " . esc($rx) . " dBm\nTemperature: " . esc($temp) . "\nPPPoE: <code>" . esc($pppoe) . "</code>\nLast Inform: " . esc($last) . "\nTags: " . esc($tags ?: '-') . $ssidText;
        $b = base64_encode($deviceId);
        $keyboard = [
            [['text' => '🔄 SUMMON', 'callback_data' => $this->callbackData('summon:' . $b)]],
            [['text' => '📶 Summon WiFi', 'callback_data' => $this->callbackData('summon_wifi:' . $b)]],
            [['text' => '🏷 Add Tag', 'callback_data' => $this->callbackData('tagadd:' . $b)], ['text' => '➖ Remove Tag', 'callback_data' => $this->callbackData('tagremove:' . $b)]],
            [['text' => '🔁 REBOOT', 'callback_data' => $this->callbackData('reboot:' . $b)]]
        ];
        $this->send($chatId, $text, ['inline_keyboard' => $keyboard]);
        if ($ssidButtons) $this->send($chatId, '✏️ <b>Edit WiFi</b> — pilih SSID dan field yang ingin diubah:', ['inline_keyboard' => $ssidButtons]);
    }
}

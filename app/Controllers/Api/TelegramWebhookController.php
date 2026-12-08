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
            // Server IPv6 route is unavailable; force Telegram API traffic over working IPv4.
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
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
        // Record the latest update that was processed without an exception.
        // This lets Monitoring distinguish an old Telegram delivery error from
        // a webhook that has since recovered.
        try {
            $store->set('telegram_webhook_last_success_at', (string) time());
        } catch (\\Throwable $e) {
            log_message('warning', 'Unable to record Telegram webhook success timestamp: {error}', [
                'error' => $e->getMessage(),
            ]);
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
            $callbackMessageId = (int) ($callback['message']['message_id'] ?? 0);
            if ($callbackMessageId > 0) {
                $currentState = $this->getState($chatId);
                $this->setState($chatId, $currentState['mode'] ?? null, [
                    ...$currentState,
                    'nav_message_id' => $callbackMessageId,
                ]);
            }
            $this->handleAction($chatId, (string) ($callback['data'] ?? ''), $callbackMessageId);
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '') return;
        $state = $this->getState($chatId);

        // A persistent reply-keyboard tap is a new user message. Start a fresh
        // navigation message below that tap instead of editing the older menu
        // message above it. Inline-button navigation continues editing in place.
        $replyKeyboardActions = [
            '📱 ONT Device',
            '🔎 Search ONT',
            '📱 All Device',
            '📱 All ONT',
            '🔎 Filter By ODP',
            '🔴 ONT Offline',
            '⬅️ Back to Menu',
            '« Menu Utama',
        ];
        if (in_array($text, $replyKeyboardActions, true) || str_starts_with($text, '/start')) {
            unset($state['nav_message_id']);
            (new ConfigStore())->set('telegram_state_' . $chatId, json_encode($state));
        }

        if (str_starts_with($text, '/start') || $text === '« Menu Utama') {
            $this->setState($chatId, null);
            $this->send($chatId, "🤖 <b>GenieACS Panel Bot</b>\n\nWelcome! Manage your network devices with ease.\n\n📋 <b>Main Features:</b>\n\n📱 <b>ONT Device Management</b>\n• Browse all ONT devices\n• Filter by ODP location\n• Check offline devices\n• View device details and configurations\n\n🔎 <b>Search &amp; Find</b>\n• Search by ONT / customer name\n• Search by PPPoE username\n• Search by Serial Number\n• Quick device lookup\n\nSelect a menu option below to get started:", $this->mainKeyboard());
            return;
        }
        if ($text === '/help') {
            $this->send($chatId, "Perintah tersedia:\n/start — Menu utama\n/help — Bantuan\n\nGunakan tombol menu untuk mencari dan mengelola ONT.");
            return;
        }
        if ($text === '📱 ONT Device') {
            $this->setState($chatId, null);
            $this->send($chatId, "📱 <b>ONT Device Management</b>\n\nManage and monitor your ONT devices:\n\nSelect an option below:", [
                'keyboard' => [
                    [['text' => '📱 All Device']],
                    [['text' => '🔎 Filter By ODP']],
                    [['text' => '🔴 ONT Offline']],
                    [['text' => '⬅️ Back to Menu']],
                ],
                'resize_keyboard' => true,
                'is_persistent' => true,
            ]);
            return;
        }
        if ($text === '🔎 Search ONT') {
            $this->setState($chatId, 'search');
            $this->send($chatId, "🔎 <b>Search ONT</b>\n\nSend ONT/customer name, PPPoE username, or Serial Number (minimum 3 characters).", [
                'inline_keyboard' => [[['text' => '⬅️ Back to Menu', 'callback_data' => $this->callbackData('home')]]]
            ]);
            return;
        }
        if ($text === '📱 All Device' || $text === '📱 All ONT' || $text === '🔴 ONT Offline') {
            $this->listDevices($chatId, $text === '🔴 ONT Offline');
            return;
        }
        if ($text === '🔎 Filter By ODP') {
            $this->listOdps($chatId);
            return;
        }
        if ($text === '⬅️ Back to Menu' || $text === '« Back') {
            $this->setState($chatId, null);
            $this->send($chatId, 'Select a menu option:', $this->mainKeyboard());
            return;
        }
        if (($state['mode'] ?? '') === 'search') {
            if (mb_strlen($text) < 3) {
                $this->send($chatId, 'Please enter at least 3 characters. Search by ONT / customer name, PPPoE username, or Serial Number.');
                return;
            }

            // Search results must appear as a new message directly below the
            // user's search term, not overwrite an older menu message above it.
            unset($state['nav_message_id']);
            (new ConfigStore())->set('telegram_state_' . $chatId, json_encode($state));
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
            $method = $state['mode'] === 'tag_add' ? 'POST' : 'DELETE';
            $tag = trim($text);
            if ($deviceId === '' || !preg_match('/^[A-Za-z0-9_.-]+(?::[A-Za-z0-9_. -]+)?$/', $tag)) {
                $this->send($chatId, 'Format tag tidak valid. Gunakan huruf, angka, titik, garis bawah, atau tanda hubung.');
                return;
            }
            $acs = new GenieAcsClient();
            $acs->request($method, 'devices/' . rawurlencode($deviceId) . '/tags/' . rawurlencode($tag));
            $this->setState($chatId, null);
            $this->send($chatId, '✅ Tag berhasil ' . ($method === 'POST' ? 'ditambahkan.' : 'dihapus.'));
            $this->deviceDetail($chatId, $deviceId);
            return;
        }
        if (($state['mode'] ?? '') === 'tag_edit_old') {
            $oldTag = trim($text);
            $deviceId = (string) ($state['deviceId'] ?? '');
            if ($deviceId === '' || !preg_match('/^[A-Za-z0-9_.-]+(?::[A-Za-z0-9_. -]+)?$/', $oldTag)) {
                $this->send($chatId, 'Format tag tidak valid. Kirim ulang nama tag yang ingin diedit.');
                return;
            }
            $this->setState($chatId, 'tag_edit_new', ['deviceId' => $deviceId, 'oldTag' => $oldTag]);
            $this->send($chatId, 'Kirim nama tag yang baru:');
            return;
        }
        if (($state['mode'] ?? '') === 'tag_edit_new') {
            $deviceId = (string) ($state['deviceId'] ?? '');
            $oldTag = (string) ($state['oldTag'] ?? '');
            $newTag = trim($text);
            if ($deviceId === '' || $oldTag === '' || !preg_match('/^[A-Za-z0-9_.-]+(?::[A-Za-z0-9_. -]+)?$/', $newTag)) {
                $this->send($chatId, 'Format tag baru tidak valid. Kirim ulang nama tag.');
                return;
            }
            $acs = new GenieAcsClient();
            $acs->request('POST', 'devices/' . rawurlencode($deviceId) . '/tags/' . rawurlencode($newTag));
            $acs->request('DELETE', 'devices/' . rawurlencode($deviceId) . '/tags/' . rawurlencode($oldTag));
            $this->setState($chatId, null);
            $this->send($chatId, '✅ Tag berhasil diperbarui.');
            $this->deviceDetail($chatId, $deviceId);
            return;
        }
        $this->send($chatId, 'Gunakan tombol menu atau ketik /start untuk membuka menu utama.', $this->mainKeyboard());
    }

    private function mainKeyboard(): array
    {
        // Keep the persistent Telegram reply keyboard at the bottom of the chat.
        // Navigation inside the bot itself uses inline buttons and edits one message.
        return [
            'keyboard' => [
                [['text' => '📱 ONT Device']],
                [['text' => '🔎 Search ONT']],
            ],
            'resize_keyboard' => true,
            'is_persistent' => true,
        ];
    }

    private function send(string $chatId, string $text, ?array $keyboard = null): void
    {
        $state = $this->getState($chatId);
        $messageId = (int) ($state['nav_message_id'] ?? 0);
        $payload = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        if ($keyboard !== null) $payload['reply_markup'] = $keyboard;

        if ($messageId > 0) {
            try {
                $editPayload = $payload;
                $editPayload['message_id'] = $messageId;
                unset($editPayload['disable_web_page_preview']);
                $this->botRequest('editMessageText', $editPayload);
                return;
            } catch (\Throwable $e) {
                // If Telegram cannot edit this message (for example, it is too old),
                // fall back to a new navigation message and remember its ID.
                log_message('debug', 'Telegram navigation edit fallback: {error}', ['error' => $e->getMessage()]);
            }
        }

        $result = $this->botRequest('sendMessage', $payload);
        $newMessageId = (int) ($result['result']['message_id'] ?? 0);
        if ($newMessageId > 0) {
            $state['nav_message_id'] = $newMessageId;
            (new ConfigStore())->set('telegram_state_' . $chatId, json_encode($state));
        }
    }

    private function deleteMessage(string $chatId, int $messageId): void
    {
        if ($messageId <= 0) return;
        try {
            $this->botRequest('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId]);
        } catch (\Throwable $e) {
            log_message('warning', 'Telegram message cleanup failed: {error}', ['error' => $e->getMessage()]);
        }
    }

    private function getState(string $chatId): array
    {
        $raw = (new ConfigStore())->get('telegram_state_' . $chatId, '');
        $state = json_decode((string) $raw, true);
        return is_array($state) ? $state : [];
    }

    private function setState(string $chatId, ?string $mode, array $extra = []): void
    {
        $current = $this->getState($chatId);
        $navigation = isset($current['nav_message_id']) ? ['nav_message_id' => (int) $current['nav_message_id']] : [];
        $next = ['mode' => $mode, ...$navigation, ...$extra];
        (new ConfigStore())->set('telegram_state_' . $chatId, json_encode($next));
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
        $thresholdConfig = json_decode((string) (new ConfigStore())->get('ont_refresh_intervals', ''), true) ?: [];
        $threshold = (float) ($thresholdConfig['onlineThreshold'] ?? 10);
        $vp = json_decode((string) (new ConfigStore())->get('genieacs_virtual_parameters', ''), true) ?: [];
        $pppoePath = (string) ($vp['pppoe'] ?? 'VirtualParameters.pppoeUsername2');

        // Load ONT names from Network Map once, so list rendering does not
        // issue one database query per device.
        $mappedRows = db_connect()->table('network_map_nodes')
            ->select('genieacs_device_id, name, parent_id')
            ->where('node_type', 'ont')
            ->get()->getResultArray();
        $mappedByDevice = [];
        foreach ($mappedRows as $mappedRow) {
            $mappedId = trim((string) ($mappedRow['genieacs_device_id'] ?? ''));
            if ($mappedId !== '') $mappedByDevice[$mappedId] = $mappedRow;
        }

        $lines = [];
        foreach ($devices as $device) {
            if (!is_array($device) || empty($device['_id'])) continue;
            $id = (string) $device['_id'];
            $last = strtotime((string) ($device['_lastInform'] ?? '')) ?: 0;
            $isOffline = $last === 0 || (time() - $last) > max(60, $threshold * 60);
            if ($offline && !$isOffline) continue;

            $mapped = $mappedByDevice[$id] ?? null;
            if ($odp !== null && (!$mapped || (int) ($mapped['parent_id'] ?? 0) !== (int) $odp)) continue;

            $name = trim((string) ($mapped['name'] ?? ''));
            $pppoe = trim((string) $this->value($device, $pppoePath, ''));
            $sn = (string) ($device['_deviceId']['_SerialNumber'] ?? $this->value($device, 'InternetGatewayDevice.DeviceInfo.SerialNumber', '-'));
            $model = (string) $this->value($device, 'InternetGatewayDevice.DeviceInfo.ProductClass', '-');
            // Prefer the assigned Network Map/customer name. If it is not set,
            // show PPPoE username instead of exposing the device serial as label.
            $displayName = $name !== '' ? $name : ($pppoe !== '' && $pppoe !== '-' ? $pppoe : ($sn !== '' ? $sn : $id));
            $lines[] = [
                'text' => ($isOffline ? '🔴 ' : '🟢 ') . '📱 ' . mb_substr($displayName, 0, 35) . ($model !== '-' ? ' · ' . mb_substr($model, 0, 14) : ''),
                'callback_action' => 'device:' . base64_encode($id),
            ];
        }

        if (!$lines) {
            $this->send($chatId, $offline ? '🔴 <b>OFFLINE ONT DEVICES</b>\n\n📊 Total Offline: 0 devices\n📄 Page 1 of 1\n\nNo offline ONT devices found.' : '📱 <b>ALL ONT DEVICES</b>\n\nNo ONT devices found.');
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
        if ($page > 1) $nav[] = ['text' => '‹ Previous', 'callback_data' => $this->callbackData('page:' . ($offline ? 'offline' : 'all') . ':' . ($page - 1))];
        if ($page < $pages) $nav[] = ['text' => 'Next ›', 'callback_data' => $this->callbackData('page:' . ($offline ? 'offline' : 'all') . ':' . ($page + 1))];
        if ($nav) $buttons[] = $nav;
        $buttons[] = [['text' => '⬅️ Back to Menu', 'callback_data' => $this->callbackData('home')]];

        $title = $offline ? '🔴 <b>OFFLINE ONT DEVICES</b>' : '📱 <b>ALL ONT DEVICES</b>';
        $message = $title . "\n\n📊 " . ($offline ? 'Total Offline: ' : 'Total: ') . $total . " devices\n📄 Page " . $page . " of " . $pages . "\n\n🟢 Online  🔴 Offline\n\nSelect an ONT to view device details:";
        $this->send($chatId, $message, ['inline_keyboard' => $buttons]);
    }

    private function searchDevices(string $chatId, string $term): void
    {
        $devices = $this->fetchDevices();
        $matches = [];
        $store = new ConfigStore();
        $vp = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true) ?: [];
        $pppoePath = (string) ($vp['pppoe'] ?? 'VirtualParameters.pppoeUsername2');

        $mappedRows = db_connect()->table('network_map_nodes')
            ->select('genieacs_device_id, name')
            ->where('node_type', 'ont')
            ->get()->getResultArray();
        $namesByDevice = [];
        foreach ($mappedRows as $mappedRow) {
            $mappedId = trim((string) ($mappedRow['genieacs_device_id'] ?? ''));
            if ($mappedId !== '') $namesByDevice[$mappedId] = trim((string) ($mappedRow['name'] ?? ''));
        }

        foreach ($devices as $device) {
            if (!is_array($device) || empty($device['_id'])) continue;
            $id = (string) $device['_id'];
            $sn = (string) ($device['_deviceId']['_SerialNumber'] ?? $this->value($device, 'InternetGatewayDevice.DeviceInfo.SerialNumber', ''));
            $pppoe = (string) $this->value($device, $pppoePath, '');
            $name = (string) ($namesByDevice[$id] ?? '');
            if (stripos($name, $term) !== false || stripos($sn, $term) !== false || stripos($pppoe, $term) !== false) {
                $model = (string) $this->value($device, 'InternetGatewayDevice.DeviceInfo.ProductClass', '');
                $label = $name !== '' ? $name : ($pppoe !== '' && $pppoe !== '-' ? $pppoe : ($sn !== '' ? $sn : $id));
                $matches[] = [
                    'text' => mb_substr($label . ($model !== '' ? ' · ' . $model : ''), 0, 60),
                    'callback_data' => $this->callbackData('device:' . base64_encode($id)),
                ];
            }
            if (count($matches) >= 30) break;
        }
        if (!$matches) {
            $this->send($chatId, 'No ONT found matching <code>' . esc($term) . '</code>.');
            return;
        }
        $this->send($chatId, '🔎 <b>ONT SEARCH RESULTS</b>\n\nFound ' . count($matches) . ' device(s). Select an ONT:', ['inline_keyboard' => array_chunk($matches, 1)]);
    }

    private function listOdps(string $chatId): void
    {
        $rows = db_connect()->table('network_map_nodes')->select('id,name')->where('node_type', 'odp')->orderBy('name', 'ASC')->get()->getResultArray();
        if (!$rows) {
            $this->send($chatId, 'Belum ada data ODP pada Network Map.');
            return;
        }
        $buttons = [];
        foreach ($rows as $row) {
            $buttons[] = [
                'text' => '📦 ' . mb_substr((string) $row['name'], 0, 45),
                'callback_data' => $this->callbackData('odp:' . (int) $row['id']),
            ];
        }
        $keyboard = [];
        foreach (array_chunk($buttons, 2) as $pair) $keyboard[] = $pair;
        $keyboard[] = [['text' => '⬅️ Back to Menu', 'callback_data' => $this->callbackData('home')]];
        $this->send(
            $chatId,
            "🔎 <b>Select ODP to filter devices</b>\n\nODP (Optical Distribution Point) is where multiple ONT devices are connected.\n\nChoose an ODP below to view all devices connected to it:\n\n📊 <b>Total ODPs available: " . count($rows) . "</b>",
            ['inline_keyboard' => $keyboard]
        );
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

    private function handleAction(string $chatId, string $action, int $callbackMessageId = 0): void
    {
        $resolvedAction = $this->resolveCallback($action);
        if ($resolvedAction === null) {
            $this->send($chatId, 'Tombol sudah kedaluwarsa. Silakan buka /start kembali.');
            return;
        }
        $action = $resolvedAction;
        if ($action === 'home') {
            $this->setState($chatId, null);
            $this->send($chatId, "🤖 <b>GenieACS Panel Bot</b>\\n\\nSelect a menu option:", $this->mainKeyboard());
            return;
        }
        if (str_starts_with($action, 'all:') || str_starts_with($action, 'offline:')) {
            $offline = str_starts_with($action, 'offline:');
            $page = (int) substr($action, strpos($action, ':') + 1);
            $this->listDevices($chatId, $offline, null, max(1, $page));
            return;
        }
        if ($action === 'odplist') {
            $this->listOdps($chatId);
            return;
        }
        if ($action === 'searchmenu') {
            $this->setState($chatId, 'search');
            $this->send($chatId, "🔎 <b>Search ONT</b>\\nSend ONT/customer name, PPPoE username, or Serial Number (minimum 3 characters).", [
                'inline_keyboard' => [[['text' => '⬅️ Back to Menu', 'callback_data' => $this->callbackData('home')]]]
            ]);
            return;
        }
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
        if (str_starts_with($action, 'wifipass:')) {
            $parts = explode(':', $action);
            $id = base64_decode($parts[1] ?? '', true);
            $family = (string) ($parts[2] ?? '');
            $index = (string) ($parts[3] ?? '');
            if ($id === false || !in_array($family, ['wlan', 'wifi'], true) || !preg_match('/^\d{1,4}$/', $index)) {
                $this->send($chatId, 'Pilihan WiFi tidak valid.');
                return;
            }

            $query = rawurlencode(json_encode(['_id' => $id], JSON_THROW_ON_ERROR));
            $rows = (new GenieAcsClient())->request(
                'GET',
                'devices/?query=' . $query . '&projection=_id,InternetGatewayDevice.LANDevice,Device.WiFi&limit=1'
            );
            $device = $rows[0] ?? [];
            $ssid = $family === 'wlan'
                ? ($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration'][$index] ?? null)
                : ($device['Device']['WiFi']['SSID'][$index] ?? null);
            $password = '-';
            if (is_array($ssid)) {
                $paths = $family === 'wlan'
                    ? ['KeyPassphrase', 'PreSharedKey.1.PreSharedKey', 'PreSharedKey.1.KeyPassphrase']
                    : ['Security.KeyPassphrase', 'PreSharedKey.1.PreSharedKey', 'PreSharedKey.1.KeyPassphrase'];
                foreach ($paths as $path) {
                    $candidate = (string) $this->value($ssid, $path, '');
                    if ($candidate !== '') { $password = $candidate; break; }
                }
            }
            if ($password === '-') {
                $this->send($chatId, '⚠️ Password tidak tersedia dari parameter GenieACS untuk SSID ini.');
                return;
            }
            $this->send($chatId, "🔐 <b>Password WiFi</b>\n<code>" . esc($password) . "</code>\n\nPesan ini berisi password asli. Hapus pesan setelah selesai melihatnya.");
            return;
        }
        if (str_starts_with($action, 'wifimenu:')) {
            $id = base64_decode(substr($action, 9), true);
            if ($id !== false && $id !== '') $this->showWifiMenu($chatId, $id);
            return;
        }
        if ($action === 'wificonfirm') {
            $this->deleteMessage($chatId, $callbackMessageId);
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
        if ($action === 'odp_list') {
            $this->listOdps($chatId);
            return;
        }
        if (str_starts_with($action, 'odp:')) {
            $id = (int) substr($action, 4);
            $odp = db_connect()->table('network_map_nodes')->where('id', $id)->where('node_type', 'odp')->get()->getRowArray();
            if (!$odp) { $this->send($chatId, 'ODP tidak ditemukan.'); return; }
            $nodes = db_connect()->table('network_map_nodes')->where('node_type', 'ont')->where('parent_id', $id)->orderBy('name', 'ASC')->get()->getResultArray();
            $deviceRows = $this->fetchDevices();
            $devicesById = [];
            foreach ($deviceRows as $deviceRow) {
                if (is_array($deviceRow) && !empty($deviceRow['_id'])) $devicesById[(string) $deviceRow['_id']] = $deviceRow;
            }
            $vp = json_decode((string) (new ConfigStore())->get('genieacs_virtual_parameters', ''), true) ?: [];
            $pppoePath = (string) ($vp['pppoe'] ?? 'VirtualParameters.pppoeUsername2');
            $thresholdConfig = json_decode((string) (new ConfigStore())->get('ont_refresh_intervals', ''), true) ?: [];
            $onlineThreshold = max(60, (float) ($thresholdConfig['onlineThreshold'] ?? 10) * 60);
            $deviceCount = 0;
            $buttons = [];
            foreach ($nodes as $node) {
                $deviceId = trim((string) ($node['genieacs_device_id'] ?? ''));
                if ($deviceId === '') continue;
                $deviceCount++;
                $deviceRow = $devicesById[$deviceId] ?? [];
                $nodeName = trim((string) ($node['name'] ?? ''));
                if ($nodeName === '') {
                    $nodeName = trim((string) $this->value($deviceRow, $pppoePath, ''));
                }
                if ($nodeName === '') $nodeName = $deviceId;
                $lastInform = strtotime((string) ($deviceRow['_lastInform'] ?? '')) ?: 0;
                $isOffline = $lastInform === 0 || (time() - $lastInform) > $onlineThreshold;
                $statusIcon = $isOffline ? '🔴' : '🟢';
                $buttons[] = [['text' => $statusIcon . ' 📱 ' . mb_substr($nodeName, 0, 40), 'callback_data' => $this->callbackData('device:' . base64_encode($deviceId))]];
            }
            $buttons[] = [['text' => '⬅️ Back to ODP List', 'callback_data' => $this->callbackData('odp_list')]];
            $this->send($chatId, '📦 <b>' . esc((string) $odp['name']) . '</b>\n\nONT devices connected: ' . $deviceCount . '\n\n🟢 Online  🔴 Offline\n\nChoose a device to view details:', ['inline_keyboard' => $buttons]);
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
        if (str_starts_with($action, 'tagmenu:')) {
            $id = base64_decode(substr($action, 8), true);
            if ($id !== false && $id !== '') {
                try {
                    // GenieACS exposes device tags through the device document's
                    // _tags field; /devices/{id}/tags is not a GET endpoint.
                    $query = rawurlencode(json_encode(['_id' => $id], JSON_THROW_ON_ERROR));
                    $rows = (new GenieAcsClient())->request(
                        'GET',
                        'devices/?query=' . $query . '&projection=_id,_tags&limit=1'
                    );
                    $device = $rows[0] ?? [];
                    $tagNames = array_values(array_filter(array_map('strval', $device['_tags'] ?? [])));
                    $this->send($chatId, "🏷 <b>Device Tags Management</b>\n\nDevice ID: <code>" . esc($id) . "</code>\nCurrent Tags: " . esc($tagNames ? implode(', ', $tagNames) : '-') . "\n\nSelect an action:", [
                        'inline_keyboard' => [
                            [['text' => '✏️ Edit Tag', 'callback_data' => $this->callbackData('tagedit:' . base64_encode($id))]],
                            [['text' => '➕ Add Tag', 'callback_data' => $this->callbackData('tagadd:' . base64_encode($id))], ['text' => '➖ Remove Tag', 'callback_data' => $this->callbackData('tagremove:' . base64_encode($id))]],
                            [['text' => '⬅️ Back to Device', 'callback_data' => $this->callbackData('device:' . base64_encode($id))]],
                        ]
                    ]);
                } catch (\Throwable $e) {
                    log_message('error', 'Telegram tag menu failed: {error}', ['error' => $e->getMessage()]);
                    $this->send($chatId, '❌ Gagal memuat daftar tag perangkat. Silakan coba lagi.');
                }
            }
            return;
        }
        if (str_starts_with($action, 'tagedit:') || str_starts_with($action, 'tagadd:') || str_starts_with($action, 'tagremove:')) {
            $edit = str_starts_with($action, 'tagedit:');
            $add = str_starts_with($action, 'tagadd:');
            $prefix = $edit ? 'tagedit:' : ($add ? 'tagadd:' : 'tagremove:');
            $id = base64_decode(substr($action, strlen($prefix)), true);
            if ($id) {
                $this->setState($chatId, $edit ? 'tag_edit_old' : ($add ? 'tag_add' : 'tag_remove'), ['deviceId' => $id]);
                $this->send($chatId, $edit ? 'Kirim nama tag lama yang ingin diedit:' : ($add ? 'Kirim nama tag yang akan ditambahkan:' : 'Kirim nama tag yang akan dihapus:'));
            }
            return;
        }
        if ($action === 'cancel') { $this->deleteMessage($chatId, $callbackMessageId); $this->setState($chatId, null); $this->send($chatId, 'Aksi dibatalkan.'); }
    }

    private function deviceDetail(string $chatId, string $deviceId, bool $showWifiMenu = false): void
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
        $odpNode = db_connect()->table('network_map_nodes n')->select('n.*, p.name AS odp_name')
            ->join('network_map_nodes p', 'p.id = n.parent_id', 'left')
            ->where('n.node_type', 'ont')->where('n.genieacs_device_id', $deviceId)->get()->getRowArray();
        $odpName = (string) ($odpNode['odp_name'] ?? '-');
        $location = trim((string) (
            $odpNode['location'] ?? $odpNode['address'] ?? $odpNode['description'] ?? ''
        ));
        $latitude = $odpNode['latitude'] ?? $odpNode['lat'] ?? null;
        $longitude = $odpNode['longitude'] ?? $odpNode['lng'] ?? $odpNode['lon'] ?? null;
        $mapUrl = '';
        if (is_numeric($latitude) && is_numeric($longitude)) {
            $mapUrl = 'https://www.google.com/maps?q=' . rawurlencode((string) $latitude . ',' . (string) $longitude);
            if ($location === '') {
                $location = (string) $latitude . ', ' . (string) $longitude;
            }
        }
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
        $ssidText = $ssidLines ? "\n\n📶 <b>WiFi / SSID</b>\n" . implode("\n", $ssidLines) : "\n\n📶 Data SSID belum tersedia.";
        $locationText = '';
        if ($location !== '') {
            $locationText = "\n📍 Location: " . esc($location);
            if ($mapUrl !== '') {
                $locationText .= " — <a href=\"" . esc($mapUrl) . "\">Open Map</a>";
            }
        } elseif ($mapUrl !== '') {
            $locationText = "\n📍 <a href=\"" . esc($mapUrl) . "\">Open Map</a>";
        }
        $text = "📱 <b>Device Detail</b>\n\nSerial: <code>" . esc($sn) . "</code>\nProduct Class: " . esc($model) . "\nVendor: " . esc($vendor) . "\nODP: " . esc($odpName) . $locationText . "\nRX Power: " . esc($rx) . " dBm\nTemperature: " . esc($temp) . "\nPPPoE: <code>" . esc($pppoe) . "</code>\nLast Inform: " . esc($last) . "\nTags: " . esc($tags ?: '-') . $ssidText;
        $b = base64_encode($deviceId);
        $keyboard = [
            [
                ['text' => '🏷 Tags', 'callback_data' => $this->callbackData('tagmenu:' . $b)],
                ['text' => '📶 Edit WiFi', 'callback_data' => $this->callbackData('wifimenu:' . $b)],
            ],
            [
                ['text' => '🔁 REBOOT', 'callback_data' => $this->callbackData('reboot:' . $b)],
                ['text' => '⬅️ Back to All Device', 'callback_data' => $this->callbackData('all:1')],
            ],
            [['text' => '🏠 Main Menu', 'callback_data' => $this->callbackData('home')]],
        ];
        $this->send($chatId, $text, ['inline_keyboard' => $keyboard]);

    }

    /**
     * Send only the WiFi edit menu. Do not resend Device Detail when the
     * user taps Edit WiFi; this keeps the Telegram conversation concise.
     */
    private function showWifiMenu(string $chatId, string $deviceId): void
    {
        $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
        $rows = (new GenieAcsClient())->request(
            'GET',
            'devices/?query=' . $query . '&projection=_id,InternetGatewayDevice.LANDevice,Device.WiFi&limit=1'
        );
        $device = $rows[0] ?? null;
        if (!$device) {
            $this->send($chatId, '❌ Device not found in GenieACS.');
            return;
        }

        $infoLines = [];
        $actionButtons = [];
        $buttons = [];
        $deviceKey = base64_encode($deviceId);

        // Count associated clients reported by GenieACS for this SSID.
        $countClients = static function (array $ssidData): int {
            $associated = $ssidData['AssociatedDevice'] ?? [];
            if (!is_array($associated)) return 0;
            $count = 0;
            foreach ($associated as $client) {
                if (!is_array($client)) continue;
                $mac = trim((string) ($client['AssociatedDeviceMACAddress']['_value'] ?? $client['AssociatedDeviceMACAddress'] ?? ''));
                if ($mac !== '') $count++;
            }
            return $count;
        };

        $legacy = $device['InternetGatewayDevice']['LANDevice'] ?? [];
        foreach ($legacy as $lanData) {
            foreach (($lanData['WLANConfiguration'] ?? []) as $index => $ssidData) {
                if (!is_array($ssidData) || !is_numeric($index)) continue;
                $enabled = filter_var($this->value($ssidData, 'Enable', false), FILTER_VALIDATE_BOOLEAN);
                if (!$enabled) continue;

                $name = trim((string) $this->value($ssidData, 'SSID', ''));
                if ($name === '') continue;

                $clientCount = $countClients($ssidData);
                $infoLines[] = "🟢 <b>SSID " . (int) $index . "</b>\nName: " . esc($name) . "\nPassword: <code>****</code>\n📱 Connected Devices: " . $clientCount;
                $actionButtons[] = [
                    'text' => '✏️ Edit Name — ' . mb_substr($name, 0, 16) . ' (SSID ' . $index . ')',
                    'callback_data' => $this->callbackData('wififield:' . $deviceKey . ':wlan:' . $index . ':ssid_name')
                ];
                $actionButtons[] = [
                    'text' => '🔐 Edit Password — SSID ' . $index,
                    'callback_data' => $this->callbackData('wififield:' . $deviceKey . ':wlan:' . $index . ':ssid_password')
                ];
                $actionButtons[] = [
                    'text' => '👁 Show Password — SSID ' . $index,
                    'callback_data' => $this->callbackData('wifipass:' . $deviceKey . ':wlan:' . $index)
                ];
            }
        }

        foreach (($device['Device']['WiFi']['SSID'] ?? []) as $index => $ssidData) {
            if (!is_array($ssidData) || !is_numeric($index)) continue;
            $enabled = filter_var($this->value($ssidData, 'Enable', false), FILTER_VALIDATE_BOOLEAN);
            if (!$enabled) continue;

            $name = trim((string) $this->value($ssidData, 'SSID', ''));
            if ($name === '') continue;

            $clientCount = null;
            $accessPoints = $device['Device']['WiFi']['AccessPoint'] ?? [];
            foreach ($accessPoints as $accessPoint) {
                if (!is_array($accessPoint)) continue;
                $ssidReference = (string) $this->value($accessPoint, 'SSIDReference', '');
                if ($ssidReference !== '' && str_ends_with($ssidReference, '.SSID.' . $index)) {
                    $clientCount = $countClients($accessPoint);
                    break;
                }
            }
            $connectedText = $clientCount === null ? 'Not reported by device' : (string) $clientCount;
            $infoLines[] = "🟢 <b>TR-181 SSID " . (int) $index . "</b>\nName: " . esc($name) . "\nPassword: <code>****</code>\n📱 Connected Devices: " . $connectedText;
            $actionButtons[] = [
                'text' => '✏️ Edit Name — ' . mb_substr($name, 0, 16) . ' (TR-181 ' . $index . ')',
                'callback_data' => $this->callbackData('wififield:' . $deviceKey . ':wifi:' . $index . ':ssid_name')
            ];
            $actionButtons[] = [
                'text' => '🔐 Edit Password — TR-181 ' . $index,
                'callback_data' => $this->callbackData('wififield:' . $deviceKey . ':wifi:' . $index . ':ssid_password')
            ];
            $actionButtons[] = [
                'text' => '👁 Show Password — TR-181 ' . $index,
                'callback_data' => $this->callbackData('wifipass:' . $deviceKey . ':wifi:' . $index)
            ];
        }

        if (!$actionButtons) {
            $this->send($chatId, '📶 No active WiFi SSID is available for this device.');
            return;
        }

        $buttons = array_chunk($actionButtons, 2);
        $buttons[] = [[
            'text' => '⬅️ Back to Device',
            'callback_data' => $this->callbackData('device:' . $deviceKey)
        ]];

        $message = "📶 <b>WiFi / SSID Information</b>\n\n"
            . implode("\n\n", $infoLines)
            . "\n\n✏️ <b>Edit WiFi</b>\nSelect the SSID field you want to change:";

        // Keep the SSID information and all edit actions in one Telegram message.
        // Only enabled SSIDs are included above; disabled SSIDs are omitted.
        $this->send($chatId, $message, ['inline_keyboard' => $buttons]);
    }
}

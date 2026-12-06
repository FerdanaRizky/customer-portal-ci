<?php

namespace App\Libraries;

class GenieAcsClient
{
    private string $baseUrl;
    private ?string $username;
    private ?string $password;

    public function __construct(?string $baseUrl = null)
    {
        $store = new ConfigStore();

        $envUrl = (string) env('GENIEACS_URL', '');
        $envUsername = (string) env('GENIEACS_USERNAME', '');
        $envPassword = (string) env('GENIEACS_PASSWORD', '');

        $this->baseUrl = rtrim(
            $baseUrl ?: ($store->get('genieacs_url') ?: $envUrl),
            '/'
        );

        $this->username = $store->getSecret(
            'genieacs_username',
            $envUsername !== '' ? $envUsername : null
        );

        $this->password = $store->getSecret(
            'genieacs_password',
            $envPassword !== '' ? $envPassword : null
        );
    }

    public function request(
        string $method,
        string $path,
        array $payload = [],
        ?int &$httpStatus = null
    ): array {
        if ($this->baseUrl === '') {
            throw new \RuntimeException('URL GenieACS belum dikonfigurasi.');
        }

        $base = parse_url($this->baseUrl);
        if (
            !is_array($base) ||
            !in_array(strtolower((string) ($base['scheme'] ?? '')), ['http', 'https'], true) ||
            empty($base['host']) ||
            isset($base['user']) ||
            isset($base['pass'])
        ) {
            throw new \RuntimeException('URL GenieACS tidak valid. Gunakan alamat HTTP atau HTTPS yang benar.');
        }

        $method = strtoupper($method);
        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new \InvalidArgumentException('Metode request GenieACS tidak didukung.');
        }

        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $ch = curl_init($url);

        if ($ch === false) {
            throw new \RuntimeException('Tidak dapat memulai koneksi ke GenieACS.');
        }

        $headers = ['Accept: application/json'];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ];

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }

        if ($this->username !== null && $this->username !== '') {
            $options[CURLOPT_USERPWD] = $this->username . ':' . ($this->password ?? '');
            $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
        }

        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $httpStatus = $status;
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException(
                'Koneksi ke GenieACS gagal (cURL ' . $curlErrno . '): ' .
                ($curlError !== '' ? $curlError : 'kesalahan jaringan atau timeout.')
            );
        }

        if ($status < 200 || $status >= 300) {
            // Jangan masukkan response body ke exception/log karena dapat
            // berisi detail internal atau data perangkat.
            throw new \RuntimeException(
                'GenieACS mengembalikan HTTP ' . $status . '.'
            );
        }

        if ($body === '') {
            return [];
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException(
                'GenieACS mengembalikan respons JSON yang tidak valid.',
                0,
                $e
            );
        }

        if (!is_array($decoded)) {
            throw new \RuntimeException(
                'Format respons GenieACS tidak sesuai.'
            );
        }

        return $decoded;
    }

    /**
     * Meminta GenieACS memperbarui parameter pada objek perangkat.
     * Gunakan objectName kosong untuk refresh seluruh InternetGatewayDevice.
     */
    public function refreshObject(
        string $deviceId,
        string $objectName,
        bool $connectionRequest = true
    ): array {
        $path = 'devices/' . rawurlencode($deviceId) .
            '/tasks?timeout=3000';

        if ($connectionRequest) {
            $path .= '&connection_request';
        }

        $httpStatus = 0;

        $task = $this->request('POST', $path, [
            'name' => 'refreshObject',
            'objectName' => $objectName,
        ], $httpStatus);

        return [
            'task' => $task,
            'httpStatus' => $httpStatus,
            'taskId' => (string) ($task['_id'] ?? ''),
        ];
    }

    /**
     * Kirim task refreshObject ke beberapa ONT secara paralel dengan batas
     * concurrency agar NBI GenieACS tidak menerima lonjakan tanpa kendali.
     */
    public function refreshObjectsBulk(
        array $deviceIds,
        string $objectName = '',
        bool $connectionRequest = true,
        int $concurrency = 5
    ): array {
        if ($this->baseUrl === '') {
            throw new \\RuntimeException('URL GenieACS belum dikonfigurasi.');
        }

        $base = parse_url($this->baseUrl);
        if (
            !is_array($base) ||
            !in_array(strtolower((string) ($base['scheme'] ?? '')), ['http', 'https'], true) ||
            empty($base['host']) ||
            isset($base['user']) ||
            isset($base['pass'])
        ) {
            throw new \\RuntimeException('URL GenieACS tidak valid. Gunakan alamat HTTP atau HTTPS yang benar.');
        }

        if ($objectName !== '' && !preg_match('/^[A-Za-z0-9_.-]+$/', $objectName)) {
            throw new \\InvalidArgumentException('Nama objek refresh tidak valid.');
        }

        $deviceIds = array_values(array_unique(array_map('strval', $deviceIds)));
        $concurrency = max(1, min(10, $concurrency));
        $results = [];

        foreach (array_chunk($deviceIds, $concurrency) as $chunk) {
            $multi = curl_multi_init();
            $handles = [];

            foreach ($chunk as $deviceId) {
                $path = 'devices/' . rawurlencode($deviceId) . '/tasks?timeout=3000';
                if ($connectionRequest) {
                    $path .= '&connection_request';
                }

                $url = $this->baseUrl . '/' . $path;
                $handle = curl_init($url);
                if ($handle === false) {
                    $results[$deviceId] = [
                        'deviceId' => $deviceId,
                        'success' => false,
                        'message' => 'Tidak dapat memulai koneksi ke GenieACS.',
                    ];
                    continue;
                }

                $options = [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode([
                        'name' => 'refreshObject',
                        'objectName' => $objectName,
                    ], JSON_THROW_ON_ERROR),
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_NOSIGNAL => true,
                    CURLOPT_HTTPHEADER => [
                        'Accept: application/json',
                        'Content-Type: application/json',
                    ],
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_FOLLOWLOCATION => false,
                ];

                if ($this->username !== null && $this->username !== '') {
                    $options[CURLOPT_USERPWD] = $this->username . ':' . ($this->password ?? '');
                    $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
                }

                curl_setopt_array($handle, $options);
                curl_multi_add_handle($multi, $handle);
                $handles[$deviceId] = $handle;
            }

            $running = null;
            do {
                $multiStatus = curl_multi_exec($multi, $running);
                if ($running > 0 && $multiStatus === CURLM_OK) {
                    $selected = curl_multi_select($multi, 1.0);
                    if ($selected === -1) {
                        usleep(100000);
                    }
                }
            } while ($running > 0 && $multiStatus === CURLM_OK);

            foreach ($handles as $deviceId => $handle) {
                $body = curl_multi_getcontent($handle);
                $httpStatus = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
                $curlError = curl_error($handle);
                $curlErrno = curl_errno($handle);

                if ($body === false || $curlErrno !== 0) {
                    $results[$deviceId] = [
                        'deviceId' => $deviceId,
                        'success' => false,
                        'message' => 'Koneksi ke GenieACS gagal (cURL ' . $curlErrno . '): ' .
                            ($curlError !== '' ? $curlError : 'kesalahan jaringan atau timeout.'),
                    ];
                } elseif ($httpStatus < 200 || $httpStatus >= 300) {
                    $results[$deviceId] = [
                        'deviceId' => $deviceId,
                        'success' => false,
                        'httpStatus' => $httpStatus,
                        'message' => 'GenieACS mengembalikan HTTP ' . $httpStatus . '.',
                    ];
                } else {
                    $task = [];
                    if ($body !== '') {
                        $decoded = json_decode($body, true);
                        if (is_array($decoded)) {
                            $task = $decoded;
                        }
                    }
                    $results[$deviceId] = [
                        'deviceId' => $deviceId,
                        'success' => true,
                        'taskId' => (string) ($task['_id'] ?? ''),
                        'httpStatus' => $httpStatus,
                        'message' => 'Task Summon berhasil dikirim.',
                    ];
                }

                curl_multi_remove_handle($multi, $handle);
                curl_close($handle);
            }

            curl_multi_close($multi);
        }

        return array_values($results);
    }

    public function findDeviceByPhone(string $phone): ?array
    {
        $tag = 'customer:' . $phone;
        $filter = rawurlencode(json_encode(['_tags' => [$tag]]));

        $result = $this->request(
            'GET',
            'devices/?query=' . $filter .
            '&projection=_id,_deviceId,_tags,_lastInform,InternetGatewayDevice'
        );

        $matches = array_values(array_filter(
            $result,
            static fn ($device) =>
                is_array($device) &&
                !empty($device['_id']) &&
                in_array($tag, $device['_tags'] ?? [], true)
        ));

        if (count($matches) > 1) {
            throw new \RuntimeException(
                'Nomor WhatsApp memiliki lebih dari satu pemetaan perangkat di GenieACS.'
            );
        }

        return $matches[0] ?? null;
    }

    /**
     * Faults are terminal and take precedence over a task document that may
     * still remain in the GenieACS tasks collection after the failure.
     */
    public function refreshTaskStatus(string $deviceId, string $taskId): array
    {
        $faultId = $deviceId . ':task_' . $taskId;
        $faultQuery = rawurlencode(json_encode([
            '_id' => $faultId,
        ], JSON_THROW_ON_ERROR));

        $faults = $this->request(
            'GET',
            'faults/?query=' . $faultQuery .
            '&projection=_id,code,message,retries,timestamp'
        );

        if (!empty($faults)) {
            $fault = $faults[0];
            return [
                'status' => 'fault',
                'code' => (string) ($fault['code'] ?? 'unknown'),
                'message' => (string) ($fault['message'] ?? 'Task gagal pada sesi TR-069.'),
                'retries' => (int) ($fault['retries'] ?? 0),
                'timestamp' => (string) ($fault['timestamp'] ?? ''),
            ];
        }

        $taskQuery = rawurlencode(json_encode([
            '_id' => $taskId,
            'device' => $deviceId,
        ], JSON_THROW_ON_ERROR));

        $tasks = $this->request(
            'GET',
            'tasks/?query=' . $taskQuery . '&projection=_id,device'
        );

        if (!empty($tasks)) {
            return ['status' => 'pending'];
        }

        return ['status' => 'done'];
    }

    /**
     * Find an identical refreshObject task that has not already faulted.
     * GenieACS may retain a task document after recording its terminal fault,
     * so exclude task IDs that have a matching fault for this device.
     */
    public function findPendingRefreshTask(string $deviceId, string $objectName = ''): ?array
    {
        $query = rawurlencode(json_encode([
            'device' => $deviceId,
            'name' => 'refreshObject',
        ], JSON_THROW_ON_ERROR));

        $tasks = $this->request(
            'GET',
            'tasks/?query=' . $query .
            '&projection=_id,device,name,objectName,timestamp'
        );

        if (empty($tasks)) {
            return null;
        }

        $faultQuery = rawurlencode(json_encode([
            'device' => $deviceId,
        ], JSON_THROW_ON_ERROR));

        $faults = $this->request(
            'GET',
            'faults/?query=' . $faultQuery . '&projection=_id'
        );

        $faultIds = [];
        foreach ($faults as $fault) {
            if (is_array($fault) && !empty($fault['_id'])) {
                $faultIds[(string) $fault['_id']] = true;
            }
        }

        foreach ($tasks as $task) {
            if (!is_array($task) || empty($task['_id'])) {
                continue;
            }

            if ((string) ($task['objectName'] ?? '') !== $objectName) {
                continue;
            }

            $faultId = $deviceId . ':task_' . (string) $task['_id'];
            if (isset($faultIds[$faultId])) {
                continue;
            }

            return $task;
        }

        return null;
    }


    /**
     * Validasi bahwa perangkat pada sesi pelanggan masih ada dan masih
     * memiliki tag nomor WhatsApp yang sama.
     */
    public function findDeviceByIdAndPhone(string $deviceId, string $phone): ?array
    {
        if ($deviceId === '' || $phone === '') {
            return null;
        }

        $tag = 'customer:' . $phone;
        $filter = rawurlencode(json_encode(['_tags' => [$tag]]));

        $result = $this->request(
            'GET',
            'devices/?query=' . $filter . '&projection=_id,_tags'
        );

        $matches = array_values(array_filter(
            $result,
            static fn ($device) =>
                is_array($device) &&
                !empty($device['_id']) &&
                in_array($tag, $device['_tags'] ?? [], true)
        ));

        // Tolak sesi jika nomor tidak lagi dipetakan secara unik ke device
        // yang sama dengan device ID saat OTP diverifikasi.
        if (count($matches) !== 1) {
            return null;
        }

        $device = $matches[0];

        return (string) $device['_id'] === $deviceId ? $device : null;
    }

    public function command(string $deviceId, string $name, array $parameters = []): array
    {
        return $this->request(
            'POST',
            'devices/' . rawurlencode($deviceId) .
            '/tasks?timeout=3000&connection_request',
            [
                'name' => $name,
                'parameterValues' => $parameters,
            ]
        );
    }
}

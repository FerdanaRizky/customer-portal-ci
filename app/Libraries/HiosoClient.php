<?php

namespace App\Libraries;

use RuntimeException;

class HiosoClient
{
    private string $baseUrl;
    private string $username;
    private string $password;

    public function __construct()
    {
        $store = new ConfigStore();

        $this->baseUrl = rtrim(
            trim((string) $store->get(
                'hioso_url',
                'http://pesonawifi.my.id:45126'
            )),
            '/'
        );

        $this->username = (string) $store->getSecret(
            'hioso_username',
            ''
        );

        $this->password = (string) $store->getSecret(
            'hioso_password',
            ''
        );

        $this->validateConfiguration();
    }

    private function validateConfiguration(): void
    {
        $parts = parse_url($this->baseUrl);

        if (
            !is_array($parts) ||
            !in_array(
                strtolower((string) ($parts['scheme'] ?? '')),
                ['http', 'https'],
                true
            ) ||
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass'])
        ) {
            throw new RuntimeException('URL HIOSO tidak valid.');
        }

        if ($this->username === '' || $this->password === '') {
            throw new RuntimeException(
                'Username atau password HIOSO belum dikonfigurasi.'
            );
        }
    }

    /**
     * Request GET read-only ke halaman HIOSO.
     */
    public function getPage(string $path): array
    {
        if (
            $path === '' ||
            str_starts_with($path, '//') ||
            preg_match('/[\r\n]/', $path) ||
            preg_match('#(^|/)\.\.(/|$)#', $path)
        ) {
            throw new RuntimeException('Path request HIOSO tidak valid.');
        }

        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'Tidak dapat memulai koneksi ke HIOSO.'
            );
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => $this->username . ':' . $this->password,
            CURLOPT_HTTPHEADER => [
                'Accept: text/html,application/xhtml+xml,*/*',
                'Cache-Control: no-cache',
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo(
            $ch,
            CURLINFO_RESPONSE_CODE
        );
        $contentType = (string) curl_getinfo(
            $ch,
            CURLINFO_CONTENT_TYPE
        );

        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);

        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException(
                'Koneksi HIOSO gagal (cURL ' . $curlErrno . '). ' .
                'Periksa jaringan dan alamat OLT.'
            );
        }

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException(
                'HIOSO mengembalikan HTTP ' . $status . '.'
            );
        }

        return [
            'body' => $body,
            'status' => $status,
            'contentType' => $contentType,
        ];
    }

    /**
     * Mengambil daftar ONU dari satu port PON.
     * Hanya menggunakan HTTP GET.
     */
    public function getOnuList(string $pon): array
    {
        if (!in_array($pon, ['0/1/1', '0/1/2'], true)) {
            throw new RuntimeException('Port PON HIOSO tidak diizinkan.');
        }

        $response = $this->getPage(
            'onuConfigOnuList.asp?oltponno=' . rawurlencode($pon)
        );

        return $this->parseOnuList($response['body'], $pon);
    }

    /**
     * Mengurai array JavaScript ponOnuTable.
     */
    public function parseOnuList(string $html, string $pon): array
    {
        if (!preg_match(
            '/var\s+ponOnuTable\s*=\s*new\s+Array\s*\((.*?)\)\s*;/s',
            $html,
            $match
        )) {
            throw new RuntimeException(
                'Data ponOnuTable tidak ditemukan pada respons HIOSO.'
            );
        }

        preg_match_all(
            "/'((?:\\\\\\\\.|[^'\\\\\\\\])*)'/s",
            $match[1],
            $values
        );

        $values = array_map('stripcslashes', $values[1]);
        $fieldCount = 12;

        if (count($values) % $fieldCount !== 0) {
            throw new RuntimeException(
                'Format data ONU HIOSO tidak lengkap.'
            );
        }

        $onus = [];

        foreach (array_chunk($values, $fieldCount) as $item) {
            if (!str_starts_with($item[0], $pon . ':')) {
                continue;
            }

            $status = strtolower(trim($item[3]));

            if (!in_array($status, ['up', 'down'], true)) {
                $status = 'unknown';
            }

            $onus[] = [
                'pon' => $pon,
                'onuId' => $item[0],
                'name' => $item[1],
                'macAddress' => $item[2],
                'status' => $status,
                'version' => $item[4],
                'chipId' => $item[5],
                'portNumber' => $item[6],
                'temperature' => is_numeric($item[7])
                    ? (float) $item[7] : null,
                'txPower' => is_numeric($item[10])
                    ? (float) $item[10] : null,
                'rxPower' => is_numeric($item[11])
                    ? (float) $item[11] : null,
            ];
        }

        return $onus;
    }

    /**
     * Menguji autentikasi dengan membaca halaman top.asp.
     */
    public function testConnection(): array
    {
        try {
            $response = $this->getPage('top.asp');

            return [
                'success' => true,
                'status' => $response['status'],
                'message' => 'Koneksi dan autentikasi HIOSO berhasil.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 0,
                'message' => $e->getMessage(),
            ];
        }
    }
}

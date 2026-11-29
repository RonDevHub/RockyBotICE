<?php
namespace DreiBot;

use CURLFile;

require_once __DIR__ . '/Logger.php';

class MastodonClient
{
    private const CONNECT_TIMEOUT_SECONDS = 10;
    private const REQUEST_TIMEOUT_SECONDS = 30;

    private string $token;
    private string $instance;
    private bool $testmode;

    public function __construct(array $config)
    {
        $this->token = $config['mastodon_token'];
        $this->instance = rtrim($config['mastodon_instance'], '/');
        $this->testmode = $config['testmode'] ?? true;
    }

    public function postToot(string $text, ?string $coverUrl = null): void
    {
        if ($this->testmode) {
            Logger::log("TESTMODUS: Toot würde gesendet:\n$text");
            if ($coverUrl) {
                Logger::log("Cover-URL: $coverUrl");
            }
            return;
        }

        $mediaId = null;
        if ($coverUrl) {
            try {
                $mediaId = $this->uploadMedia($coverUrl);
            } catch (\RuntimeException $e) {
                Logger::warn('Cover konnte nicht hochgeladen werden: ' . $e->getMessage());
            }

            if (!$mediaId) {
                Logger::warn('Toot wird ohne Cover gesendet.');
            }
        }

        $payload = ['status' => $text];
        if ($mediaId) {
            $payload['media_ids[]'] = $mediaId;
        }

        $response = $this->apiCall('/api/v1/statuses', $payload);
        if (!$this->isSuccessfulResponse($response['http_code'])) {
            throw new \RuntimeException($this->httpErrorMessage('Toot', $response));
        }

        Logger::log('Toot erfolgreich gesendet.');
    }

    private function uploadMedia(string $url): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cover');
        if ($tmp === false) {
            throw new \RuntimeException('Temporäre Cover-Datei konnte nicht erstellt werden.');
        }

        try {
            $this->downloadCover($url, $tmp);

            $mimeType = mime_content_type($tmp);
            if (!is_string($mimeType) || $mimeType === '') {
                throw new \RuntimeException('MIME-Type des Covers konnte nicht bestimmt werden.');
            }

            $urlPath = parse_url($url, PHP_URL_PATH);
            $filename = is_string($urlPath) ? basename($urlPath) : 'cover';
            if ($filename === '') {
                $filename = 'cover';
            }

            $response = $this->apiCall('/api/v2/media', [
                'file' => new CURLFile($tmp, $mimeType, $filename),
            ], true);

            if (!$this->isSuccessfulResponse($response['http_code'])) {
                throw new \RuntimeException($this->httpErrorMessage('Medienupload', $response));
            }

            $metadata = json_decode($response['body'], true);
            $mediaId = $metadata['id'] ?? null;
            if (!is_string($mediaId) && !is_int($mediaId)) {
                throw new \RuntimeException('Mastodon hat beim Medienupload keine gültige Medien-ID zurückgegeben.');
            }

            return (string) $mediaId;
        } finally {
            if (is_file($tmp) && !unlink($tmp)) {
                Logger::warn('Temporäre Cover-Datei konnte nicht gelöscht werden.');
            }
        }
    }

    private function downloadCover(string $url, string $targetPath): void
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Cover-Download konnte nicht initialisiert werden.');
        }

        $destination = fopen($targetPath, 'wb');
        if ($destination === false) {
            curl_close($handle);
            throw new \RuntimeException('Temporäre Cover-Datei konnte nicht geöffnet werden.');
        }

        try {
            $options = [
                CURLOPT_FILE => $destination,
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
                CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT_SECONDS,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
            ];

            if (!curl_setopt_array($handle, $options)) {
                throw new \RuntimeException('Cover-Download konnte nicht konfiguriert werden: ' . curl_error($handle));
            }

            if (curl_exec($handle) === false) {
                throw new \RuntimeException($this->curlErrorMessage('Cover-Download', $handle));
            }

            $httpCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            if (!$this->isSuccessfulResponse($httpCode)) {
                throw new \RuntimeException("Cover-Download fehlgeschlagen (HTTP $httpCode).");
            }
        } finally {
            curl_close($handle);
            fclose($destination);
        }
    }

    /**
     * @return array{http_code: int, body: string}
     */
    private function apiCall(string $endpoint, array $data, bool $isMultipart = false): array
    {
        $handle = curl_init($this->instance . $endpoint);
        if ($handle === false) {
            throw new \RuntimeException('Mastodon-Request konnte nicht initialisiert werden.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->token,
            ],
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT_SECONDS,
            CURLOPT_POSTFIELDS => $isMultipart ? $data : http_build_query($data),
        ];

        try {
            if (!curl_setopt_array($handle, $options)) {
                throw new \RuntimeException('Mastodon-Request konnte nicht konfiguriert werden: ' . curl_error($handle));
            }

            $body = curl_exec($handle);
            if ($body === false) {
                throw new \RuntimeException($this->curlErrorMessage('Mastodon-Request', $handle));
            }

            return [
                'http_code' => (int) curl_getinfo($handle, CURLINFO_HTTP_CODE),
                'body' => $body,
            ];
        } finally {
            curl_close($handle);
        }
    }

    private function isSuccessfulResponse(int $httpCode): bool
    {
        return $httpCode >= 200 && $httpCode < 300;
    }

    private function curlErrorMessage(string $operation, $handle): string
    {
        $errorNumber = curl_errno($handle);
        $error = curl_error($handle);

        return sprintf('%s fehlgeschlagen (cURL %d): %s', $operation, $errorNumber, $error);
    }

    /**
     * @param array{http_code: int, body: string} $response
     */
    private function httpErrorMessage(string $operation, array $response): string
    {
        $body = trim($response['body']);
        if (strlen($body) > 1000) {
            $body = substr($body, 0, 1000) . '...';
        }

        $message = sprintf('%s fehlgeschlagen (HTTP %d)', $operation, $response['http_code']);
        return $body === '' ? $message . '.' : $message . ': ' . $body;
    }
}

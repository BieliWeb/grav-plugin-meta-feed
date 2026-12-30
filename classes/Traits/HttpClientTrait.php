<?php
declare(strict_types=1);

namespace Grav\Plugin\MetaFeed\Traits;

trait HttpClientTrait
{
    /**
     * Network errors (e.g. connection reset) are retried once after a short pause.
     * Responses from Meta, including API errors, are never retried.
     */
    private function httpGet(string $url): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('MetaFeed requires the PHP cURL extension.');
        }

        $attempts = 2;

        for ($attempt = 1; ; $attempt++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($ch);
            $error    = curl_error($ch);
            $status   = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if (!$error) {
                break;
            }

            if ($attempt >= $attempts) {
                throw new \RuntimeException('HTTP request failed: ' . $error);
            }

            sleep(5);
        }

        $data = json_decode((string)$response, true);

        if (isset($data['error'])) {
            throw new \RuntimeException($data['error']['message'] ?? 'Unknown Meta API error');
        }

        if ($status !== 200 || !is_array($data)) {
            throw new \RuntimeException(sprintf('Unexpected response from Meta API (HTTP %d).', $status));
        }

        return $data;
    }
}

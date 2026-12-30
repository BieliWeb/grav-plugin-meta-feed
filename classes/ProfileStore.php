<?php
declare(strict_types=1);

namespace Grav\Plugin\MetaFeed;

use Grav\Common\Grav;
use Grav\Common\Page\Medium\MediumFactory;
use Grav\Common\Yaml;

/**
 * Stores the account name and profile picture per account under user-data://meta-feed/profiles.
 * Meta only hands out short-lived CDN links, so the picture is kept locally.
 */
class ProfileStore
{
    private const PICTURE_MAX_AGE = 86400;

    private string $basePath;

    public function __construct(private Grav $grav)
    {
        $this->basePath = $grav['locator']->findResource('user-data://meta-feed/profiles', true, true);
    }

    public function save(string $platform, string $pageId, array $profile): void
    {
        if (!is_dir($this->basePath)) {
            mkdir($this->basePath, 0755, true);
        }

        $key     = $this->key($platform, $pageId);
        $current = $this->read($key);
        $picture = $current['picture_file'] ?? '';
        $path    = $picture !== '' ? $this->basePath . '/' . $picture : '';

        if ($profile['picture_url'] !== '' && ($path === '' || !is_file($path) || filemtime($path) < time() - self::PICTURE_MAX_AGE)) {
            $picture = $this->downloadPicture($profile['picture_url'], $key) ?: $picture;
        }

        $data = [
            'platform'     => $platform,
            'page_id'      => $pageId,
            'name'         => $profile['name'],
            'username'     => $profile['username'],
            'link'         => $profile['link'],
            'picture_file' => $picture,
            'updated_at'   => (new \DateTime())->format('Y-m-d H:i:s'),
        ];

        file_put_contents($this->basePath . '/' . $key . '.yaml', Yaml::dump($data));
    }

    /**
     * Returns the first profile of the given platform, or of the given page id.
     */
    public function find(string $platform = '', string $pageId = ''): ?array
    {
        if ($pageId !== '' && $platform !== '') {
            $profile = $this->read($this->key($platform, $pageId));
            return $profile ? $this->withPicture($profile) : null;
        }

        foreach (glob($this->basePath . '/*.yaml') ?: [] as $file) {
            $profile = $this->read(basename($file, '.yaml'));
            if ($profile && ($platform === '' || ($profile['platform'] ?? '') === $platform)
                && ($pageId === '' || (string)($profile['page_id'] ?? '') === $pageId)) {
                return $this->withPicture($profile);
            }
        }

        return null;
    }

    private function withPicture(array $profile): array
    {
        $file = $profile['picture_file'] ?? '';
        $profile['picture'] = $file !== '' && is_file($this->basePath . '/' . $file)
            ? MediumFactory::fromFile($this->basePath . '/' . $file)
            : null;

        return $profile;
    }

    private function read(string $key): array
    {
        $file = $this->basePath . '/' . $key . '.yaml';

        return is_file($file) ? (array)Yaml::parse((string)file_get_contents($file)) : [];
    }

    private function key(string $platform, string $pageId): string
    {
        return $platform . '-' . preg_replace('/[^a-zA-Z0-9]/', '-', $pageId);
    }

    private function downloadPicture(string $url, string $key): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $content     = curl_exec($ch);
        $status      = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if (!$content || $status !== 200 || !str_starts_with($contentType, 'image/')) {
            return '';
        }

        $ext      = str_contains($contentType, 'png') ? 'png' : 'jpg';
        $filename = $key . '.' . $ext;
        file_put_contents($this->basePath . '/' . $filename, $content);

        return $filename;
    }
}

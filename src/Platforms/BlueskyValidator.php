<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class BlueskyValidator extends PlatformClassifier
{
    private const LABEL = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';
    private const RESERVED_SUBDOMAINS = [
        'www', 'api', 'public', 'app', 'admin', 'cdn', 'bsky', 'accounts', 'account',
        'status', 'support', 'help', 'docs', 'mod', 'pds', 'staging', 'go', 'embed',
    ];

    public function classify(SocialUrl $url): ?Classification
    {
        $host = $url->host;
        $path = $url->path;
        if ($path === '' && preg_match('~^(' . self::LABEL . ')\.bsky\.social$~', $host, $parts)
            && !in_array($parts[1], self::RESERVED_SUBDOMAINS, true)) {
            return new Classification(Platform::BLUESKY, Category::PROFILE);
        }

        if ($host === 'go.bsky.app') {
            return preg_match('~^/(?!link$|redirect$)[a-z0-9_-]+$~i', $path)
                ? new Classification(Platform::BLUESKY, Category::STARTER_PACK, LinkType::SHORT) : null;
        }
        if ($host === 'embed.bsky.app') {
            return preg_match('~^/embed/([^/]+)/app\.bsky\.feed\.post/([^/]+)$~', $path, $parts)
                && $this->isDid($parts[1]) && $this->isRecordKey($parts[2])
                ? new Classification(Platform::BLUESKY, Category::POST) : null;
        }
        if ($host !== 'bsky.app') {
            return null;
        }

        if (preg_match('~^/starter-pack-short/[a-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::BLUESKY, Category::STARTER_PACK, LinkType::SHORT);
        }
        if (preg_match('~^/(?:starter-pack|start)/([^/]+)/([^/]+)$~i', $path, $parts)
            && $this->isActor($parts[1]) && $this->isRecordKey($parts[2])) {
            return new Classification(Platform::BLUESKY, Category::STARTER_PACK);
        }

        if (!preg_match('~^/profile/([^/]+)(/.*)?$~i', $path, $parts) || !$this->isActor($parts[1])) {
            return null;
        }
        $suffix = $parts[2] ?? '';
        if ($suffix === '') {
            return new Classification(Platform::BLUESKY, Category::PROFILE);
        }
        if (strcasecmp($suffix, '/rss') === 0) {
            return new Classification(Platform::BLUESKY, Category::FEED);
        }
        if (!preg_match('~^/(post|feed|lists)/([^/]+)(/[^/]+)?$~i', $suffix, $record)
            || !$this->isRecordKey($record[2])) {
            return null;
        }

        $view = strtolower($record[3] ?? '');
        $category = match (strtolower($record[1])) {
            'post' => in_array($view, ['', '/image', '/quotes', '/liked-by', '/reposted-by', '/edit-history'], true)
                ? Category::POST : null,
            'feed' => in_array($view, ['', '/liked-by'], true) ? Category::FEED : null,
            'lists' => $view === '' ? Category::LIST : null,
        };

        return $category === null ? null : new Classification(Platform::BLUESKY, $category);
    }

    private function isActor(string $actor): bool
    {
        return $this->isHandle($actor) || $this->isDid($actor);
    }

    private function isHandle(string $handle): bool
    {
        return strlen($handle) <= 253
            && preg_match('~^(?:' . self::LABEL . '\.)+(?=[a-z])' . self::LABEL . '$~i', $handle)
            && !preg_match('~\.(?:alt|arpa|example|internal|invalid|local|localhost|onion)$~i', $handle);
    }

    private function isDid(string $actor): bool
    {
        $did = str_ireplace('%3A', ':', $actor);
        return preg_match('~^did:plc:[a-z2-7]{24}$~', $did)
            || (str_starts_with($did, 'did:web:') && $this->isHandle(substr($did, 8)));
    }

    private function isRecordKey(string $key): bool
    {
        $key = rawurldecode($key);
        return $key !== '.' && $key !== '..' && preg_match('/^[a-zA-Z0-9._:~-]{1,512}\z/', $key);
    }
}

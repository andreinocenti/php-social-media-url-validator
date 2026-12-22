<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class FacebookValidator extends PlatformClassifier
{
    private const RESERVED = 'posts|videos|watch|reel|groups|share|l\.php|(?:sharer/)?sharer\.php|'
        . 'dialog|photo\.php|video\.php|story\.php|events|help|gaming|'
        . 'marketplace|messages|notifications|settings|home|plugins|privacy|policies|legal|people|pages|places|permalink|profile\.php';
    // Browsers resolve single and double dot segments and treat backslashes as separators.
    private const PAGE = '(?!(?:' . self::RESERVED . ')(?:/|$))'
        . '(?!(?:\.|%2e){1,2}/)[^/\\\\]+';
    private const PAGE_POST = '~^/' . self::PAGE . '/posts/[A-Za-z0-9_-]+$~i';

    public function classify(SocialUrl $url): ?Classification
    {
        $path = $url->path;
        if ($url->host === 'fb.watch') {
            return $this->classifyResource($url);
        }

        if ($url->host === 'fb.com') {
            return preg_match(self::PAGE_POST, $path) ? new Classification(Platform::FACEBOOK, Category::POST) : null;
        }

        if (!preg_match('~^(?:[\w-]+\.)?facebook\.com$~', $url->host)) {
            return null;
        }

        if (preg_match('~^/share(?:/([pr])(?:/[A-Za-z0-9_-]+)?)?$~i', $path, $parts)) {
            $category = match (strtolower($parts[1] ?? '')) {
                'p' => Category::POST,
                'r' => Category::REEL,
                default => null,
            };
            return new Classification(Platform::FACEBOOK, $category, LinkType::SHARE);
        }

        if (strcasecmp($path, '/photo.php') === 0) {
            // The route alone identifies a photo. An explicitly malformed ID is invalid.
            $id = $url->parameter('fbid') ?? '';
            return preg_match('~^[0-9]*$~', $id)
                ? new Classification(Platform::FACEBOOK, Category::POST)
                : new Classification(Platform::FACEBOOK, null, null);
        }

        if (strcasecmp($path, '/video.php') === 0) {
            $id = $url->parameter('v') ?? '';
            return $id === '' || preg_match('~^\d+/?$~', $id)
                ? new Classification(Platform::FACEBOOK, Category::VIDEO)
                : new Classification(Platform::FACEBOOK, null, null);
        }

        if (strcasecmp($path, '/story.php') === 0
            && preg_match('~^\d+$~', $url->parameter('story_fbid') ?? '')
            && preg_match('~^\d+/?$~', $url->parameter('id') ?? '')) {
            return new Classification(Platform::FACEBOOK, Category::POST);
        }

        if (strcasecmp($path, '/watch') === 0 && preg_match('~^[A-Za-z0-9]+$~', $url->parameter('v') ?? '')) {
            return new Classification(Platform::FACEBOOK, Category::VIDEO);
        }

        return $this->classifyResource($url);
    }

    private function classifyResource(SocialUrl $url): Classification
    {
        $category = $this->resourceCategory($url->host, $url->path);

        // Retry only legacy resource paths with a trailing &key=value suffix.
        // Keep ampersands in earlier segments, e.g. /Page&Co/posts/123&ref=share.
        if ($category === null && str_contains($url->path, '&')
            && preg_match('~^(.*/[^/&]*)(?:&[A-Za-z0-9_.-]+=[^&/\\\\]+)+$~', $url->path, $parts)) {
            $path = str_ends_with($parts[1], '/') ? substr($parts[1], 0, -1) : $parts[1];
            $category = $this->resourceCategory($url->host, $path);
        }

        if ($category === null) {
            return new Classification(Platform::FACEBOOK, null, null);
        }

        $type = $url->host === 'fb.watch' ? LinkType::SHORT : LinkType::DIRECT;
        return new Classification(Platform::FACEBOOK, $category, $type);
    }

    private function resourceCategory(string $host, string $path): ?Category
    {
        if ($host === 'fb.watch') {
            return preg_match('~^/[A-Za-z0-9_-]+$~', $path) ? Category::VIDEO : null;
        }

        if (preg_match(self::PAGE_POST, $path)
            || preg_match('~^/groups/\d+/(?:posts|permalink)/[A-Za-z0-9_-]+$~i', $path)) {
            return Category::POST;
        }
        if (preg_match('~^/(?:' . self::PAGE . '/videos/\d+|reel/[A-Za-z0-9]+)$~i', $path)) {
            return Category::VIDEO;
        }

        return $this->isProfile($path) ? Category::PROFILE : null;
    }

    private function isProfile(string $path): bool
    {
        $slug = '(?:%[0-9A-Fa-f]{2}|[\p{L}\p{N}._-])+';
        $patterns = [
            '~^/profile\.php$~i',
            "~^/people/{$slug}/\d+$~iu",
            "~^/pages/{$slug}(?:/\d+)?$~iu",
            "~^/pages/category/{$slug}/{$slug}(?:/posts)?$~iu",
            "~^/(?:pg|gaming|groups|login)/{$slug}$~iu",
            '~^/(?!(?:' . self::RESERVED . ')(?:/|$))' . $slug
                . '(?:/(?!posts|videos|watch|reel|groups|story\.php)[^/]+)?$~iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}

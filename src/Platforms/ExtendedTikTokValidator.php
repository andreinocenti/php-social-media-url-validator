<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PathSegment;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class ExtendedTikTokValidator extends TikTokValidator
{
    private const USER = '[A-Za-z0-9._]+';

    public function classify(SocialUrl $url): ?Classification
    {
        $original = parent::classify($url);
        if ($original !== null) {
            return $original;
        }

        $web = in_array($url->host, ['tiktok.com', 'www.tiktok.com'], true);
        $mobile = $url->host === 'm.tiktok.com';
        $path = $url->path;

        if (!$web && !$mobile) {
            return in_array($url->host, ['www.tiktokv.com', 'm.tiktokv.com'], true)
                && preg_match('~^/share/video/\d+$~i', $path)
                ? new Classification(Platform::TIKTOK, Category::VIDEO, LinkType::SHARE) : null;
        }

        if (preg_match('~^/(?:i18n/)?share/(user|photo|live|video)/\d+$~i', $path, $parts)) {
            $category = match (strtolower($parts[1])) {
                'user' => Category::PROFILE,
                'photo' => Category::POST,
                'live' => Category::LIVE,
                'video' => Category::VIDEO,
            };
            return new Classification(Platform::TIKTOK, $category, LinkType::SHARE);
        }
        if ($mobile && preg_match('~^/h5/share/usr/\d+\.html$~i', $path)) {
            return new Classification(Platform::TIKTOK, Category::PROFILE, LinkType::SHARE);
        }

        if ($web && strcasecmp($path, '/player/v1') === 0
            && $url->parameter('listType') === 'playlist'
            && preg_match('~^\d+$~', $url->parameter('list') ?? '')) {
            return new Classification(Platform::TIKTOK, Category::PLAYLIST);
        }
        if ($web && preg_match('~^/embed/@' . self::USER . '$~i', $path)) {
            return new Classification(Platform::TIKTOK, Category::PROFILE);
        }
        if (($web && preg_match('~^/(?:embed/v3|v)/\d+$~i', $path))
            || preg_match('~^/@/video/\d+$~i', $path)) {
            return new Classification(Platform::TIKTOK, Category::VIDEO);
        }

        if (preg_match('~^/(?:@' . self::USER . '/live|live/event/\d+)$~i', $path)) {
            return new Classification(Platform::TIKTOK, Category::LIVE);
        }
        if (preg_match('~^/@' . self::USER . '/story/\d+$~i', $path)) {
            return new Classification(Platform::TIKTOK, Category::STORY);
        }
        if (preg_match('~^/@' . self::USER . '/(playlist|collection)/([^/]+)-\d+$~i', $path, $parts)
            && PathSegment::isTitle($parts[2])) {
            $category = strcasecmp($parts[1], 'playlist') === 0 ? Category::PLAYLIST : Category::COLLECTION;
            return new Classification(Platform::TIKTOK, $category);
        }

        return null;
    }
}

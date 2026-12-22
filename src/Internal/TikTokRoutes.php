<?php

namespace AndreInocenti\SocialMediaUrlValidator\Internal;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;

/** @internal Keep 1.1 matches ahead of custom validators, and new routes behind them. */
final class TikTokRoutes
{
    private const USER = '[A-Za-z0-9._]+';

    public static function original(SocialUrl $url): ?Classification
    {
        $host = $url->host;
        $path = $url->path;
        $web = in_array($host, ['tiktok.com', 'www.tiktok.com'], true);

        if ((in_array($host, ['vm.tiktok.com', 'vt.tiktok.com'], true) && preg_match('~^/[A-Za-z0-9_-]+$~', $path))
            || ($web && preg_match('~^/t/[A-Za-z0-9_-]+$~i', $path))) {
            return new Classification(Platform::TIKTOK, Category::VIDEO, LinkType::SHORT);
        }

        if (!$web && $host !== 'm.tiktok.com') {
            return null;
        }

        if (preg_match('~^/@[A-Za-z0-9._]+/photo/\d+$~i', $path)
            || ($web && preg_match('~^/player/v1/\d+$~i', $path))) {
            return new Classification(Platform::TIKTOK, Category::POST);
        }

        if (preg_match('~^/@[^/]+/video/[A-Za-z0-9_-]+$~i', $path)
            || preg_match('~^/v/\d+\.html$~i', $path)
            || ($web && preg_match('~^/embed/(?:v2/)?[A-Za-z0-9_-]+$~i', $path))
            || ($host === 'm.tiktok.com' && preg_match('~^/v/[A-Za-z0-9_-]+$~i', $path))) {
            return new Classification(Platform::TIKTOK, Category::VIDEO);
        }

        return preg_match('~^/@[A-Za-z0-9._]+$~', $path) ? new Classification(Platform::TIKTOK, Category::PROFILE) : null;
    }

    public static function additional(SocialUrl $url): ?Classification
    {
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

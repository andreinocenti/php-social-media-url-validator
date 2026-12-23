<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PathSegment;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class KwaiValidator extends PlatformClassifier
{
    private const USER = '(?:@|%40)[a-z0-9_][a-z0-9._-]*';
    private const CODE = '[a-z0-9_-]+';
    private const SHORT_HOSTS = ['k.kwai.com', 'kwai-video.com', 's.kw.ai', 'kw.ai'];

    public function classify(SocialUrl $url): ?Classification
    {
        $path = $url->path;
        if ($url->host === 's.kwai.app' && preg_match('~^/s/' . self::CODE . '$~i', $path)) {
            return new Classification(Platform::KWAI, null, LinkType::SHORT);
        }

        $web = in_array($url->host, ['kwai.com', 'www.kwai.com'], true);
        $short = in_array($url->host, self::SHORT_HOSTS, true);
        if (($web || $short) && preg_match('~^/u/' . self::USER . '(?:/' . self::CODE . ')?$~i', $path)) {
            return new Classification(Platform::KWAI, Category::PROFILE, LinkType::SHARE);
        }
        if ($short && preg_match('~^/(p|u|l)/' . self::CODE . '$~i', $path, $parts)) {
            $category = match (strtolower($parts[1])) {
                'p' => Category::POST,
                'u' => Category::PROFILE,
                'l' => Category::LIVE,
            };
            return new Classification(Platform::KWAI, $category, LinkType::SHORT);
        }

        if ($url->host === 'm.kwai.com') {
            if (preg_match('~^/user/(?:' . self::USER . '|' . self::CODE . ')$~i', $path)) {
                return new Classification(Platform::KWAI, Category::PROFILE);
            }
            // Mobile "photo" links can also refer to videos.
            return preg_match('~^/(?:old/)?photo/\d+/\d+$~i', $path)
                ? new Classification(Platform::KWAI, Category::POST) : null;
        }
        if (!$web) {
            return null;
        }

        $category = match (true) {
            (bool) preg_match('~^/' . self::USER . '$~i', $path) => Category::PROFILE,
            (bool) preg_match('~^/' . self::USER . '/photo/\d+$~i', $path) => Category::POST,
            (bool) preg_match('~^/' . self::USER . '/playlist/\d+$~i', $path) => Category::PLAYLIST,
            (bool) preg_match('~^/(?:(?:' . self::USER . '/)?video|embed)/\d+$~i', $path),
            preg_match('~^/search/([^/]+)/video/\d+$~i', $path, $parts)
                && PathSegment::isTitle($parts[1]) => Category::VIDEO,
            default => null,
        };

        return $category === null ? null : new Classification(Platform::KWAI, $category);
    }
}

<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class TikTokValidator extends PlatformClassifier
{
    public function classify(SocialUrl $url): ?Classification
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
}

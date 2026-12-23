<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class ThreadsValidator extends PlatformClassifier
{
    private const USER = '(?:@|%40)[a-z0-9_]+(?:\.[a-z0-9_]+)*';
    private const CODE = '[a-z0-9_-]+';

    public function classify(SocialUrl $url): ?Classification
    {
        if (!preg_match('~^(?:www\.)?threads\.(?:com|net)$~', $url->host)) {
            return null;
        }

        $path = $url->path;
        if (preg_match('~^/share/' . self::CODE . '$~i', $path)) {
            return new Classification(Platform::THREADS, null, LinkType::SHARE);
        }

        // /t/ carries the same post shortcode as the full permalink.
        if (preg_match('~^/(?:' . self::USER . '/post|post|t)/' . self::CODE . '(?:/media|/embed)?$~i', $path)) {
            return new Classification(Platform::THREADS, Category::POST);
        }

        return preg_match('~^/' . self::USER . '(?:/replies|/reposts|/media)?$~i', $path)
            ? new Classification(Platform::THREADS, Category::PROFILE) : null;
    }
}

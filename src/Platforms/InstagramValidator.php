<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class InstagramValidator extends PlatformClassifier
{
    private const RESERVED = 'p|reels?|share|tv|stories|accounts|explore|about|directory|developer|privacy|help|policies|legal|tags|challenge|sessions|web|graphql|api|ads|press|business|creators';
    private const USER = '(?!(?:' . self::RESERVED . ')(?:/|$))[A-Za-z0-9._]+';

    public function classify(SocialUrl $url): ?Classification
    {
        if (!in_array($url->host, ['instagram.com', 'www.instagram.com'], true)) {
            return null;
        }

        $path = $url->path;
        if (preg_match('~^/share/reel/[A-Za-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::INSTAGRAM, Category::REEL, LinkType::SHARE);
        }
        if (preg_match('~^/share(?:/(?!reel$)[A-Za-z0-9_-]+)?$~i', $path)) {
            return new Classification(Platform::INSTAGRAM, null, LinkType::SHARE);
        }

        $category = match (true) {
            (bool) preg_match('~^/p/[A-Za-z0-9_-]+(?:/embed)?$~i', $path),
            (bool) preg_match('~^/' . self::USER . '/p/[A-Za-z0-9_-]+$~i', $path) => Category::POST,
            (bool) preg_match('~^/(?:reels|reels?/[A-Za-z0-9_-]+)$~i', $path) => Category::REEL,
            (bool) preg_match('~^/tv/[A-Za-z0-9_-]+$~i', $path) => Category::IGTV,
            (bool) preg_match('~^/stories/[A-Za-z0-9._]+/[A-Za-z0-9_-]+$~i', $path) => Category::STORY,
            (bool) preg_match('~^/' . self::USER . '$~i', $path) => Category::PROFILE,
            default => null,
        };

        return $category === null ? null : new Classification(Platform::INSTAGRAM, $category);
    }
}

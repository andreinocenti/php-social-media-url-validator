<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class XValidator extends PlatformClassifier
{
    private const USER = '[A-Za-z0-9_]{1,15}';
    private const RESERVED = 'home|explore|search|hashtag|notifications|messages|compose|settings|'
        . 'i|intent|share|privacy|tos|about|help|login|signup|topics|lists|'
        . 'communities|bookmarks|bookmark|directory|jobs|developers|ads|account|oauth';

    public function classify(SocialUrl $url): ?Classification
    {
        $path = $url->path;
        if ($url->host === 't.co') {
            return preg_match('~^/[A-Za-z0-9_-]+$~', $path) ? new Classification(Platform::X, null, LinkType::SHORT) : null;
        }

        if (!preg_match('~^(?:www\.|mobile\.)?(?:twitter\.com|x\.com)$~', $url->host)) {
            return null;
        }

        if (preg_match('~^/' . self::USER . '/status(?:es)?/\d+(?:/(?:photo|video)/\d+)?$~i', $path)
            || preg_match('~^/i/web/status/\d+$~i', $path)) {
            return new Classification(Platform::X, Category::POST);
        }

        if (preg_match('~^/(?!(?:' . self::RESERVED . ')$)' . self::USER . '$~i', $path)) {
            return new Classification(Platform::X, Category::PROFILE);
        }

        return null;
    }
}

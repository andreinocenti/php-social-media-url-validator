<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class LinkedInValidator extends PlatformClassifier
{
    private const UPDATE = '/feed/update/urn:li:(?:activity|share|ugcPost):';

    public function classify(SocialUrl $url): ?Classification
    {
        $path = $url->path;
        if ($url->host === 'lnkd.in') {
            if (preg_match('~^/p(?:/[A-Za-z0-9_-]+)?$~', $path)) {
                return new Classification(Platform::LINKEDIN, Category::POST, LinkType::SHARE);
            }

            // In v1, alphanumeric short codes retain PROFILE even though the destination is unknown.
            if (preg_match('~^/[A-Za-z0-9]+$~', $path)) {
                return new Classification(Platform::LINKEDIN, Category::PROFILE, LinkType::SHORT);
            }
            if (preg_match('~^/[A-Za-z0-9_-]+$~', $path)) {
                return new Classification(Platform::LINKEDIN, null, LinkType::SHORT);
            }

            return preg_match('~^/[^/]+~', $path) ? new Classification(Platform::LINKEDIN, null, null) : null;
        }

        if (!preg_match('~^(?:[\w-]+\.)?linkedin\.com$~', $url->host)) {
            return null;
        }

        // Existing feed routes identify the resource even if the numeric ID is missing.
        if (preg_match('~^' . self::UPDATE . '[0-9]*$~i', $path)
            || preg_match('~^/embed' . self::UPDATE . '[0-9]+$~i', $path)
            || preg_match('~^/posts/[^/]+_[^/]+$~i', $path)) {
            return new Classification(Platform::LINKEDIN, Category::POST);
        }

        $slug = "(?:%[0-9A-Fa-f]{2}|[\p{L}\p{N}._'&()+,-])+";
        $tabs = 'about|people|posts|jobs|life|updates|insights|events|services|admin';
        if (preg_match("~^/(?:company|showcase|school)/{$slug}(?:/(?:{$tabs})(?:/{$slug}){0,2})?$~iu", $path)) {
            return new Classification(Platform::LINKEDIN, Category::COMPANY);
        }
        if (preg_match('~^/groups/[A-Za-z0-9]+$~i', $path)) {
            return new Classification(Platform::LINKEDIN, Category::GROUP);
        }
        if (preg_match("~^/(?:in|pub)/{$slug}(?:/[a-z]{2,5}(?:-[a-z]{2,5})?)?$~iu", $path)) {
            return new Classification(Platform::LINKEDIN, Category::PROFILE);
        }

        // Preserve platform recognition for previously supported, uncategorized paths.
        if (preg_match('~^/(?:in|company|showcase|groups|school|events|pulse|feed/update|posts)/[^/]+~i', $path)) {
            return new Classification(Platform::LINKEDIN, null, null);
        }

        return null;
    }
}

<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum as LinkType;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PathSegment;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class RedditValidator extends PlatformClassifier
{
    private const USER = '(?!me(?:/|$))[a-z0-9_-]+';
    private const SUB = '(?:u_[a-z0-9_-]+|(?!u_)[a-z0-9_]+)';
    private const OWNER = '(?:r/' . self::SUB . '|(?:u|user)/' . self::USER . ')';
    private const SORT = '(?:hot|new|top|rising|controversial|best)';
    private const UUID = '[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}';

    public function classify(SocialUrl $url): ?Classification
    {
        $host = $url->host;
        $path = $url->path;
        if (in_array($host, ['i.redd.it', 'v.redd.it'], true)) {
            return $this->media($url);
        }
        if ($host === 'redd.it') {
            // These are resource IDs, unlike the opaque tokens in /s/ links.
            if (!preg_match('~^/[a-z0-9]+(?:/-/([a-z0-9]+))?$~i', $path, $parts)) {
                return null;
            }
            return new Classification(Platform::REDDIT, isset($parts[1]) ? Category::COMMENT : Category::POST);
        }
        if ($host === 'reddit.app.link') {
            return preg_match('~^/[a-z0-9_-]+$~i', $path)
                ? new Classification(Platform::REDDIT, null, LinkType::SHORT) : null;
        }

        $embed = in_array($host, ['embed.reddit.com', 'www.redditmedia.com'], true);
        if (!$embed && !preg_match('~^(?:(?:www|old|new|np|i|m|sh|amp)\.)?reddit\.com$~', $host)) {
            return null;
        }

        $category = $this->permalink($path);
        if ($category !== null) {
            return new Classification(Platform::REDDIT, $category);
        }
        if ($embed) {
            return null;
        }
        if (preg_match('~^/' . self::OWNER . '/s/[a-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::REDDIT, null, LinkType::SHARE);
        }

        if (strcasecmp($path, '/media') === 0) {
            $target = rawurldecode($url->parameter('url') ?? '');
            if (!preg_match('~^https?://~i', $target)) {
                return null;
            }
            $media = SocialUrl::parse($target);
            return $media === null ? null : $this->media($media);
        }

        $category = match (true) {
            (bool) preg_match('~^/(?:gallery|poll|tb)/[a-z0-9]+$~i', $path) => Category::POST,
            (bool) preg_match('~^/c/[a-z0-9]+$~i', $path) => Category::COMMENT,
            (bool) preg_match('~^/live/[a-z0-9]+$~i', $path) => Category::LIVE,
            (bool) preg_match('~^/r/' . self::SUB . '/collection/' . self::UUID . '$~i', $path) => Category::COLLECTION,
            default => $this->listing($path),
        };

        return $category === null ? null : new Classification(Platform::REDDIT, $category);
    }

    private function permalink(string $path): ?Category
    {
        // New and old comments use /comment/{id}, /-/{id} or /{title}/{id}.
        $pattern = '~^/(?:' . self::OWNER . '/)?comments/[a-z0-9]+(?:/([^/]+)(?:/([a-z0-9]+))?)?$~i';
        if (!preg_match($pattern, $path, $parts)) {
            return null;
        }
        if (!isset($parts[1])) {
            return Category::POST;
        }
        $title = PathSegment::decodeTitle($parts[1]);
        if ($title === null) {
            return null;
        }
        if (isset($parts[2])) {
            return Category::COMMENT;
        }
        if (in_array(strtolower($title), ['comment', '-'], true) || preg_match('~\.(?:json|xml|rss)$~i', $title)) {
            return null;
        }

        return Category::POST;
    }

    private function listing(string $path): ?Category
    {
        $rss = preg_match('~/?\.rss$~i', $path, $suffix);
        if ($rss) {
            $path = substr($path, 0, -strlen($suffix[0]));
        }

        if (preg_match('~^/(?:u|user)/' . self::USER . '(?:/(?:overview|submitted|posts|comments))?$~i', $path)) {
            return $rss ? Category::FEED : Category::PROFILE;
        }
        $sort = '(?:/' . self::SORT . ')?';
        if (preg_match('~^/(?:u|user)/' . self::USER . '/m/[a-z0-9_]+' . $sort . '$~i', $path)) {
            return Category::FEED;
        }
        if (preg_match('~^/r/(' . self::SUB . '(?:\+' . self::SUB . ')*)' . $sort . '$~i', $path, $parts)) {
            $aggregate = str_contains($parts[1], '+') || in_array(strtolower($parts[1]), ['all', 'popular'], true);
            return $rss || $aggregate ? Category::FEED : Category::GROUP;
        }

        return null;
    }

    private function media(SocialUrl $url): ?Classification
    {
        if ($url->host === 'i.redd.it' && preg_match('~^/[a-z0-9_-]+\.(?:jpe?g|png|gif|webp)$~i', $url->path)) {
            return new Classification(Platform::REDDIT, Category::IMAGE);
        }
        if ($url->host === 'v.redd.it' && preg_match('~^/[a-z0-9]+$~i', $url->path)) {
            return new Classification(Platform::REDDIT, Category::VIDEO);
        }

        return null;
    }
}

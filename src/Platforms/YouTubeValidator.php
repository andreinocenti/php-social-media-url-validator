<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class YouTubeValidator extends PlatformClassifier
{
    private const QUERY_ID = '~^[A-Za-z0-9_-]+/?$~';
    private const RESERVED = 'watch|playlist|shorts|live|channel|user|c|feed|results|account|about|premium|upload|signin|redirect|embed|t|@';
    private const CHANNEL_TAB = '(?:/(?:featured|videos|shorts|streams|about|community|playlists))?';

    public function classify(SocialUrl $url): ?Classification
    {
        $host = $url->host;
        $path = $url->path;
        $web = in_array($host, ['youtube.com', 'www.youtube.com'], true);

        // youtu.be carries the video ID directly.
        if ($host === 'youtu.be' && preg_match('~^/[A-Za-z0-9_-]+$~', $path)) {
            return new Classification(Platform::YOUTUBE, Category::VIDEO);
        }

        if (($web || in_array($host, ['youtube-nocookie.com', 'www.youtube-nocookie.com'], true))
            && preg_match('~^/embed/[A-Za-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::YOUTUBE, Category::VIDEO);
        }

        if (!$web && $host !== 'm.youtube.com' && $host !== 'music.youtube.com') {
            return null;
        }

        if (strcasecmp($path, '/watch') === 0 && preg_match(self::QUERY_ID, $url->parameter('v') ?? '')) {
            return new Classification(Platform::YOUTUBE, Category::VIDEO);
        }

        if ($host === 'music.youtube.com') {
            return null;
        }
        if (preg_match('~^/live/[A-Za-z0-9_-]+$~i', $path) || ($web && strcasecmp($path, '/live') === 0)) {
            return new Classification(Platform::YOUTUBE, Category::VIDEO);
        }
        if (preg_match('~^/shorts/[A-Za-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::YOUTUBE, Category::SHORTS);
        }

        if (!$web) {
            return null;
        }
        if (strcasecmp($path, '/playlist') === 0 && preg_match(self::QUERY_ID, $url->parameter('list') ?? '')) {
            return new Classification(Platform::YOUTUBE, Category::PLAYLIST);
        }
        if (preg_match('~^/user/[A-Za-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::YOUTUBE, Category::USER);
        }
        if (preg_match('~^/c/[A-Za-z0-9_-]+$~i', $path)) {
            return new Classification(Platform::YOUTUBE, Category::CUSTOM);
        }

        if (preg_match('~^/channel/[A-Za-z0-9_-]+$~i', $path)
            || preg_match('~^/@[A-Za-z0-9._-]+' . self::CHANNEL_TAB . '$~i', $path)
            || preg_match('~^/(?!(?:' . self::RESERVED . ')(?:/|$))[A-Za-z0-9_-]+' . self::CHANNEL_TAB . '$~i', $path)) {
            return new Classification(Platform::YOUTUBE, Category::CHANNEL);
        }

        return null;
    }
}

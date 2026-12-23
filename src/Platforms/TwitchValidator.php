<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum as Platform;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;

class TwitchValidator extends PlatformClassifier
{
    private const USER = '[a-z0-9_]{1,25}';
    private const SLUG = '[a-z0-9_-]+';
    private const RESERVED = [
        'about', 'account', 'activate', 'bits', 'broadcast', 'browse', 'chat', 'clip', 'clips', 'collections',
        'communities', 'creatorcamp', 'dashboard', 'directory', 'downloads', 'drops',
        'embed', 'following', 'friends', 'games', 'help', 'inventory', 'jobs', 'login', 'logout',
        'messages', 'moderator', 'oauth', 'p', 'partners', 'payments', 'popout',
        'prime', 'privacy', 'products', 'search', 'settings', 'signup', 'store', 'subscriptions',
        'team', 'teams', 'turbo', 'videos', 'wallet',
    ];

    public function classify(SocialUrl $url): ?Classification
    {
        $category = match ($url->host) {
            'player.twitch.tv' => $this->player($url),
            'clips.twitch.tv' => $this->clip($url),
            'twitch.tv', 'www.twitch.tv', 'm.twitch.tv', 'go.twitch.tv' => $this->web($url),
            default => null,
        };

        return $category === null ? null : new Classification(Platform::TWITCH, $category);
    }

    private function player(SocialUrl $url): ?Category
    {
        if ($url->path !== '') {
            return null;
        }

        // Channel wins over a VOD or collection. A VOD can start playback within a collection.
        $channel = $url->parameter('channel');
        if ($channel !== null) {
            return preg_match('~^' . self::USER . '$~i', $channel) ? Category::LIVE : null;
        }
        $video = $url->parameter('video');
        if ($video !== null) {
            return preg_match('~^v?\d+$~i', $video) ? Category::VIDEO : null;
        }
        return preg_match('~^' . self::SLUG . '$~i', $url->parameter('collection') ?? '')
            ? Category::COLLECTION : null;
    }

    private function clip(SocialUrl $url): ?Category
    {
        if (strcasecmp($url->path, '/embed') === 0) {
            return preg_match('~^' . self::SLUG . '$~i', $url->parameter('clip') ?? '') ? Category::CLIP : null;
        }

        return preg_match('~^/(?!embed/)(?:' . self::USER . '/)?(?!edit$)' . self::SLUG . '$~i', $url->path)
            ? Category::CLIP : null;
    }

    private function web(SocialUrl $url): ?Category
    {
        $path = $url->path;
        if (preg_match('~^/videos/\d+$~i', $path)) {
            return Category::VIDEO;
        }
        if (preg_match('~^/collections/' . self::SLUG . '$~i', $path)) {
            return Category::COLLECTION;
        }
        if (preg_match('~^/team/' . self::SLUG . '$~i', $path)) {
            return Category::GROUP;
        }
        if (preg_match('~^/clip/' . self::SLUG . '$~i', $path)) {
            return Category::CLIP;
        }
        if (preg_match('~^/(?:embed|popout)/' . self::USER . '/chat$~i', $path)) {
            return Category::CHAT;
        }

        if (!preg_match('~^/(' . self::USER . ')(/.*)?$~i', $path, $parts)
            || in_array(strtolower($parts[1]), self::RESERVED, true)) {
            return null;
        }

        $suffix = $parts[2] ?? '';
        if (strcasecmp($suffix, '/schedule') === 0) {
            $vod = $url->parameter('vodID');
            if ($vod !== null) {
                return preg_match('~^\d+$~', $vod) ? Category::VIDEO : null;
            }
            return Category::CHANNEL;
        }

        return match (true) {
            $suffix === '',
            (bool) preg_match('~^/(?:about|profile|clips|videos(?:/(?:all|past-broadcasts|highlights|uploads))?)$~i', $suffix)
                => Category::CHANNEL,
            (bool) preg_match('~^/(?:v|video|b|c)/\d+$~i', $suffix) => Category::VIDEO,
            (bool) preg_match('~^/clip/' . self::SLUG . '$~i', $suffix) => Category::CLIP,
            default => null,
        };
    }
}

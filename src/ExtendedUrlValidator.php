<?php

namespace AndreInocenti\SocialMediaUrlValidator;

use AndreInocenti\SocialMediaUrlValidator\Platforms\BlueskyValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\KwaiValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\RedditValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\ThreadsValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\TwitchValidator;

/** Additional shortcuts kept off UrlValidator to avoid collisions with existing subclasses. */
class ExtendedUrlValidator extends UrlValidator
{
    public function isKwai(string $url): bool
    {
        return (new KwaiValidator)->matches($url);
    }

    public function kwaiCategory(string $url): ?string
    {
        return (new KwaiValidator)->detectUrlCategory($url);
    }

    public function isTwitch(string $url): bool
    {
        return (new TwitchValidator)->matches($url);
    }

    public function twitchCategory(string $url): ?string
    {
        return (new TwitchValidator)->detectUrlCategory($url);
    }

    public function isBluesky(string $url): bool
    {
        return (new BlueskyValidator)->matches($url);
    }

    public function blueskyCategory(string $url): ?string
    {
        return (new BlueskyValidator)->detectUrlCategory($url);
    }

    public function isThreads(string $url): bool
    {
        return (new ThreadsValidator)->matches($url);
    }

    public function threadsCategory(string $url): ?string
    {
        return (new ThreadsValidator)->detectUrlCategory($url);
    }

    public function isReddit(string $url): bool
    {
        return (new RedditValidator)->matches($url);
    }

    public function redditCategory(string $url): ?string
    {
        return (new RedditValidator)->detectUrlCategory($url);
    }
}

<?php

namespace AndreInocenti\SocialMediaUrlValidator\Enums;

use AndreInocenti\SocialMediaUrlValidator\Platforms\BlueskyValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\ExtendedTikTokValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\KwaiValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\RedditValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\ThreadsValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\TwitchValidator;

enum ExtendedPlatformsEnum: string
{
    case INSTAGRAM = 'Instagram';
    case TIKTOK = 'Tiktok';
    case X = 'X';
    case LINKEDIN = 'LinkedIn';
    case YOUTUBE = 'Youtube';
    case FACEBOOK = 'Facebook';
    case KWAI = 'Kwai';
    case TWITCH = 'Twitch';
    case BLUESKY = 'Bluesky';
    case THREADS = 'Threads';
    case REDDIT = 'Reddit';

    public function getValidatorClass(): string
    {
        return match ($this) {
            self::TIKTOK => ExtendedTikTokValidator::class,
            self::KWAI => KwaiValidator::class,
            self::TWITCH => TwitchValidator::class,
            self::BLUESKY => BlueskyValidator::class,
            self::THREADS => ThreadsValidator::class,
            self::REDDIT => RedditValidator::class,
            default => PlatformsEnum::from($this->value)->getValidatorClass(),
        };
    }

    public static function getByShortValidatorClass(string $shortClassName): self
    {
        return match ($shortClassName) {
            'ExtendedTikTokValidator' => self::TIKTOK,
            'KwaiValidator' => self::KWAI,
            'TwitchValidator' => self::TWITCH,
            'BlueskyValidator' => self::BLUESKY,
            'ThreadsValidator' => self::THREADS,
            'RedditValidator' => self::REDDIT,
            default => self::from(PlatformsEnum::getByShortValidatorClass($shortClassName)->value),
        };
    }
}

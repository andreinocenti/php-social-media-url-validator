<?php

namespace AndreInocenti\SocialMediaUrlValidator;

use AndreInocenti\SocialMediaUrlValidator\Contracts\PlatformValidator;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;
use AndreInocenti\SocialMediaUrlValidator\Platforms\FacebookValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\InstagramValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\LinkedInValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\TikTokValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\XValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\YouTubeValidator;

class UrlValidator
{
    /** @var PlatformValidator[] */
    protected array $platformValidators;

    public function __construct()
    {
        $this->platformValidators = [
            new InstagramValidator,
            new TikTokValidator,
            new XValidator,
            new LinkedInValidator,
            new YouTubeValidator,
            new FacebookValidator,
        ];
    }

    public function isInstagram(string $url): bool
    {
        return (new InstagramValidator)->matches($url);
    }

    public function instagramCategory(string $url): ?string
    {
        return (new InstagramValidator)->detectUrlCategory($url);
    }

    public function isX(string $url): bool
    {
        return (new XValidator)->matches($url);
    }

    public function isTwitter(string $url): bool
    {
        return $this->isX($url); // XValidator is used for Twitter URLs
    }

    public function xCategory(string $url): ?string
    {
        return (new XValidator)->detectUrlCategory($url);
    }

    public function twitterCategory(string $url): ?string
    {
        return $this->xCategory($url); // XValidator is used for Twitter URLs
    }

    public function isFacebook(string $url): bool
    {
        return (new FacebookValidator)->matches($url);
    }

    public function facebookCategory(string $url): ?string
    {
        return (new FacebookValidator)->detectUrlCategory($url);
    }

    public function isLinkedIn(string $url): bool
    {
        return (new LinkedInValidator)->matches($url);
    }

    public function linkedInCategory(string $url): ?string
    {
        return (new LinkedInValidator)->detectUrlCategory($url);
    }

    public function isTikTok(string $url): bool
    {
        return (new TikTokValidator)->matches($url);
    }

    public function tiktokCategory(string $url): ?string
    {
        return (new TikTokValidator)->detectUrlCategory($url);
    }

    public function isYouTube(string $url): bool
    {
        return (new YouTubeValidator)->matches($url);
    }

    public function youtubeCategory(string $url): ?string
    {
        return (new YouTubeValidator)->detectUrlCategory($url);
    }

    public function detectSocialMedia(string $url): ?string
    {
        $match = $this->findMatch($url);
        if ($match instanceof PlatformValidator) {
            $name = (new \ReflectionClass($match))->getShortName();
            foreach (self::nativePlatforms() as $class => $platform) {
                if ($match instanceof $class
                    || (!$match instanceof PlatformClassifier && $platform instanceof PlatformsEnum
                        && str_ends_with($class, '\\' . $name))) {
                    return $platform->value;
                }
            }
            return null;
        }

        return $match?->platform->value;
    }

    public function detectSocialMediaCategory(string $url): ?string
    {
        $match = $this->findMatch($url);
        return $match instanceof PlatformValidator ? $match->detectUrlCategory($url) : $match?->category?->value;
    }

    /** Returns direct, share, short or null without following redirects. */
    public function detectLinkType(string $url): ?string
    {
        $match = $this->findMatch($url);
        return $match instanceof Classification ? $match->type?->value : null;
    }

    private function findMatch(string $url): Classification|PlatformValidator|null
    {
        $parsed = SocialUrl::parse($url);
        $native = self::nativePlatforms();
        $fallback = null;
        foreach ($this->platformValidators as $validator) {
            // Only native classes can bypass potentially overridden contract methods.
            if ($validator instanceof PlatformClassifier && isset($native[$validator::class])) {
                $result = $parsed === null ? null : $validator->classify($parsed);
                // Only routes introduced in 1.2 yield to a later custom validator.
                if ($result?->platform instanceof ExtendedPlatformsEnum) {
                    $fallback ??= $result;
                } elseif ($result !== null) {
                    return $result;
                }
            } elseif ($validator->matches($url)) {
                return $validator;
            }
        }

        return $fallback;
    }

    /** @return array<class-string<PlatformClassifier>, PlatformsEnum|ExtendedPlatformsEnum> */
    private static function nativePlatforms(): array
    {
        static $platforms = [];
        if ($platforms === []) {
            foreach ([...PlatformsEnum::cases(), ...ExtendedPlatformsEnum::cases()] as $platform) {
                $platforms[$platform->getValidatorClass()] ??= $platform;
            }
        }

        return $platforms;
    }

    /**
     * Validate if the url is valid.
     *
     * @param string $url The URL to validate.
     * @return bool True if the URL is valid, false otherwise.
     */
    public function isUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}

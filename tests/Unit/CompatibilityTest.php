<?php

namespace Tests\Unit\Compatibility;

use AndreInocenti\SocialMediaUrlValidator\Contracts\PlatformValidator;
use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\TikTokValidator;
use AndreInocenti\SocialMediaUrlValidator\UrlValidator;
use ReflectionClass;

// This validator predates the package's own RedditValidator and has the same short name.
class RedditValidator implements PlatformValidator
{
    public function matches(string $url): bool
    {
        return in_array($url, ['reddit.com/r/php', 'tiktok.com/@user/live', 'tiktok.com/@user'], true);
    }

    public function detectUrlCategory(string $url): ?string
    {
        return 'local';
    }
}

it('preserves the 1.1 enum values and maps native validators in both directions', function () {
    expect(array_column(PlatformsEnum::cases(), 'value'))->toBe([
        'Instagram', 'Tiktok', 'X', 'LinkedIn', 'Youtube', 'Facebook',
        'Kwai', 'Twitch', 'Bluesky', 'Threads', 'Reddit',
    ])->and(array_column(LinkTypeEnum::cases(), 'value'))->toBe(['direct', 'share', 'short'])
        ->and(array_column(PlatformsCategoriesEnum::cases(), 'value'))->toBe([
            'post', 'reel', 'igtv', 'profile', 'video', 'channel', 'group', 'page', 'company',
            'user', 'custom', 'shorts', 'story', 'live', 'feed', 'playlist', 'activity',
            'clip', 'comment', 'collection', 'list', 'starter_pack', 'chat', 'image',
        ]);

    foreach (PlatformsEnum::cases() as $platform) {
        $class = new ReflectionClass($platform->getValidatorClass());
        expect($class->implementsInterface(PlatformValidator::class))->toBeTrue()
            ->and(PlatformsEnum::getByShortValidatorClass($class->getShortName()))->toBe($platform);
    }
});

it('allows legacy subclasses to keep incompatible shortcut names and named arguments', function () {
    $v = new class extends UrlValidator {
        public function isReddit(array $links): int
        {
            return count($links);
        }

        public function twitchCategory(): string
        {
            return 'custom';
        }
    };

    expect($v->isReddit(['one']))->toBe(1)
        ->and($v->twitchCategory())->toBe('custom')
        ->and($v->detectSocialMedia(url: 'reddit.com/r/php'))->toBe('Reddit')
        ->and($v->detectSocialMediaCategory(url: 'tiktok.com/@user'))->toBe('profile')
        ->and($v->detectLinkType(url: 'vm.tiktok.com/abc'))->toBe('short')
        ->and($v->isUrl(url: 'reddit.com/r/php'))->toBeFalse()
        ->and((new ExtendedUrlValidator())->isReddit(url: 'reddit.com/r/php'))->toBeTrue();
});

it('keeps custom matches ahead of newly recognized links, behind old matches', function () {
    $v = new class extends UrlValidator {
        public function __construct()
        {
            parent::__construct();
            $this->platformValidators[] = new RedditValidator();
        }
    };

    foreach (['reddit.com/r/php', 'tiktok.com/@user/live'] as $url) {
        expect($v->detectSocialMedia($url))->toBeNull()
            ->and($v->detectSocialMediaCategory($url))->toBe('local')
            ->and($v->detectLinkType($url))->toBeNull();
    }
    expect($v->detectSocialMedia('tiktok.com/@user'))->toBe('Tiktok')
        ->and($v->detectSocialMediaCategory('tiktok.com/@user'))->toBe('profile')
        ->and($v->detectLinkType('tiktok.com/@user'))->toBe('direct')
        ->and($v->detectSocialMedia('reddit.com/r/other'))->toBe('Reddit')
        ->and($v->detectSocialMediaCategory('tiktok.com/@other/live'))->toBe('live');
});

it('respects an explicitly replaced validator list for old and new routes', function () {
    $v = new class extends UrlValidator {
        public function __construct()
        {
            parent::__construct();
            $this->platformValidators = [new class extends TikTokValidator {
                public function matches(string $url): bool
                {
                    return false;
                }
            }];
        }
    };

    foreach (['reddit.com/r/php', 'tiktok.com/@user/live', 'tiktok.com/@user'] as $url) {
        expect($v->detectSocialMedia($url))->toBeNull()
            ->and($v->detectSocialMediaCategory($url))->toBeNull()
            ->and($v->detectLinkType($url))->toBeNull();
    }
});

it('rejects non-web schemes, credentials and lookalike hosts', function (string $url) {
    $v = new UrlValidator();
    expect($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
})->with([
    'ftp://kwai.com/@user',
    'https://user:password@twitch.tv/stream',
    'https://bsky.app@other.org/profile/bsky.app',
    'https://www.threads.com.evil.test/@user/post/ABC',
    'https://reddit.com:443/r/php',
    'https://notreddit.com/r/php',
    'https://example.org/?url=https://www.tiktok.com/@user/live',
    'https://example.org/#https://go.bsky.app/ABC',
    "https://twitch.tv/stream\n",
]);

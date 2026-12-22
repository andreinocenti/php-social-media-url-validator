<?php

use AndreInocenti\SocialMediaUrlValidator\Contracts\PlatformValidator;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;
use AndreInocenti\SocialMediaUrlValidator\Platforms\InstagramValidator;
use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

it('preserves the first query value exactly when matching names case-insensitively', function () {
    $url = SocialUrl::parse('https://youtube.com/watch?ref=test&V=AbC_d-12&v=other#top');
    expect($url->parameter('v'))->toBe('AbC_d-12');
});

it('classifies social links consistently across the public API', function (
    string $url,
    ?string $platform,
    ?string $category,
    ?string $type
) {
    $v = new UrlValidator();
    $extended = new ExtendedUrlValidator();
    expect($v->detectSocialMedia($url))->toBe($platform)
        ->and($v->detectSocialMediaCategory($url))->toBe($category)
        ->and($v->detectLinkType($url))->toBe($type)
        ->and($extended->detectSocialMedia($url))->toBe($platform)
        ->and($extended->detectSocialMediaCategory($url))->toBe($category)
        ->and($extended->detectLinkType($url))->toBe($type);

    foreach (PlatformsEnum::cases() as $network) {
        $class = $network->getValidatorClass();
        $validator = new $class();
        $matches = $network->value === $platform;
        $expected = $matches ? $category : null;
        $check = 'is' . $network->value;
        $detect = lcfirst($network->value) . 'Category';
        $shortcuts = method_exists($v, $check) ? $v : $extended;

        expect($validator->matches($url))->toBe($matches)
            ->and($validator->detectUrlCategory($url))->toBe($expected)
            ->and($shortcuts->$check($url))->toBe($matches)
            ->and($shortcuts->$detect($url))->toBe($expected);
    }

    expect($v->isTwitter($url))->toBe($platform === 'X')
        ->and($v->twitterCategory($url))->toBe($platform === 'X' ? $category : null);
})->with(array_merge(
    require __DIR__ . '/../Fixtures/socialLinks.php',
    require __DIR__ . '/../Fixtures/expandedLinks.php',
));

it('honors a subclass rejecting an otherwise recognized URL', function () {
    $v = new class extends UrlValidator {
        public function __construct()
        {
            $this->platformValidators = [new class extends InstagramValidator {
                public function matches(string $url): bool
                {
                    return false;
                }
            }];
        }
    };

    $url = 'https://instagram.com/example';
    expect($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
});

it('uses the first matching subclass and identifies its native platform', function () {
    $v = new class extends UrlValidator {
        public function __construct()
        {
            $this->platformValidators = [
                new class extends InstagramValidator {
                    public function matches(string $url): bool
                    {
                        return false;
                    }
                },
                new class extends InstagramValidator {
                    public function detectUrlCategory(string $url): ?string
                    {
                        return 'custom';
                    }
                },
                new InstagramValidator(),
            ];
        }
    };

    $url = 'https://instagram.com/example';
    expect($v->detectSocialMedia($url))->toBe('Instagram')
        ->and($v->detectSocialMediaCategory($url))->toBe('custom')
        ->and($v->detectLinkType($url))->toBeNull();
});

it('keeps validators that only implement the original contract usable', function () {
    $v = new class extends UrlValidator {
        public function __construct()
        {
            parent::__construct();
            $this->platformValidators[] = new class implements PlatformValidator {
                public function matches(string $url): bool
                {
                    return $url === 'https://example.org/local';
                }

                public function detectUrlCategory(string $url): ?string
                {
                    return 'local';
                }
            };
        }
    };

    $url = 'https://example.org/local';
    expect($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBe('local')
        ->and($v->detectLinkType($url))->toBeNull();
});

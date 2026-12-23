<?php

use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;
use AndreInocenti\SocialMediaUrlValidator\Platforms\TikTokValidator;
use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

it('keeps the extra routes out of the 1.1 API', function (string $url) {
    $v = new UrlValidator();
    $tiktok = new TikTokValidator();
    expect($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull()
        ->and($v->isTikTok($url))->toBeFalse()
        ->and($v->tiktokCategory($url))->toBeNull()
        ->and($tiktok->matches($url))->toBeFalse()
        ->and($tiktok->detectUrlCategory($url))->toBeNull();
})->with(array_column(require __DIR__ . '/../Fixtures/expandedLinks.php', 0));

it('classifies all original and additional links through the extended API', function (
    string $url,
    ?string $platform,
    ?string $category,
    ?string $type
) {
    $v = new ExtendedUrlValidator();
    expect($v->detectSocialMedia($url))->toBe($platform)
        ->and($v->detectSocialMediaCategory($url))->toBe($category)
        ->and($v->detectLinkType($url))->toBe($type)
        ->and($v->isTwitter($url))->toBe($platform === 'X')
        ->and($v->twitterCategory($url))->toBe($platform === 'X' ? $category : null);

    foreach (ExtendedPlatformsEnum::cases() as $network) {
        $class = $network->getValidatorClass();
        $validator = new $class();
        $matches = $network->value === $platform;
        $expected = $matches ? $category : null;
        $check = 'is' . $network->value;
        $detect = lcfirst($network->value) . 'Category';

        expect($validator->matches($url))->toBe($matches)
            ->and($validator->detectUrlCategory($url))->toBe($expected)
            ->and($v->$check($url))->toBe($matches)
            ->and($v->$detect($url))->toBe($expected);
    }
})->with(array_merge(
    require __DIR__ . '/../Fixtures/socialLinks.php',
    require __DIR__ . '/../Fixtures/expandedLinks.php',
));

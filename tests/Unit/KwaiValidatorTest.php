<?php

use AndreInocenti\SocialMediaUrlValidator\Platforms\KwaiValidator;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

it('recognizes additional Kwai variants', function (string $url, string $category, string $type) {
    $validator = new KwaiValidator();
    expect($validator->matches($url))->toBeTrue()
        ->and($validator->detectUrlCategory($url))->toBe($category)
        ->and((new ExtendedUrlValidator())->detectLinkType($url))->toBe($type);
})->with([
    ['kwai.com/search/ação/video/12345', 'video', 'direct'],
    ['m.kwai.com/user/%40Br_User?sharePage=user', 'profile', 'direct'],
    ['kwai-video.com/u/%40user/ID-1_', 'profile', 'share'],
    ['s.kw.ai/p/AbC123?sharePage=live', 'post', 'short'],
    ['kwai.com/@a1/video/9223372036854775808123', 'video', 'direct'],
]);

it('rejects unsupported or malformed Kwai links', function (string $url) {
    $validator = new KwaiValidator();
    $v = new ExtendedUrlValidator();
    expect($validator->matches($url))->toBeFalse()
        ->and($validator->detectUrlCategory($url))->toBeNull()
        ->and($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
})->with([
    'kwai.com',
    'kwai.com/@',
    'kwai.com/@invalid!name',
    'kwai.com/%2540user',
    'kwai.com/@user/video/',
    'kwai.com/@user/video/abc',
    'kwai.com/@user/photo/abc',
    'kwai.com/@user/playlist/',
    'kwai.com/@user/playlist/123/extra',
    'kwai.com/video/123/extra',
    'kwai.com/embed/',
    'kwai.com/search/one%2Ftwo/video/12',
    'kwai.com/search/%5c/video/12',
    'kwai.com/search/%zz/video/12',
    'kwai.com/search/%00/video/12',
    'kwai.com/search/%ff/video/12',
    'kwai.com/topic/cats',
    'kwai.com/discover/cats',
    'kwai.com/pt-BR/contact',
    'm.kwai.com/user/',
    'm.kwai.com/photo/123',
    'm.kwai.com/old/photo/123/abc',
    'k.kwai.com/p/',
    'k.kwai.com/p/abc/extra',
    'kwai-video.com/u/@',
    's.kw.ai/l/abc!',
    's.kwai.app/s/',
    's.kwai.app/p/abc',
    'kw.ai/@foo',
    'kwai.com.example.org/@foo',
    'example.kwai.com/@foo',
    'snackvideo.com/@user/video/123',
    'kuaishou.com/@user',
]);

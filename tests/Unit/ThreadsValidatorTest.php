<?php

use AndreInocenti\SocialMediaUrlValidator\Platforms\ThreadsValidator;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

it('recognizes additional Threads variants', function (string $url, string $category, string $type) {
    $validator = new ThreadsValidator();
    expect($validator->matches($url))->toBeTrue()
        ->and($validator->detectUrlCategory($url))->toBe($category)
        ->and((new ExtendedUrlValidator())->detectLinkType($url))->toBe($type);
})->with([
    ['www.threads.net/@user.name/post/Ab-_c?xmt=ABC&slof=1', 'post', 'direct'],
    ['www.threads.com/%40user.name/post/Ab-_c', 'post', 'direct'],
    ['threads.net/t/Ab-_c/embed?utm_source=th_embed', 'post', 'direct'],
    ['threads.net/post/Ab-_c/media', 'post', 'direct'],
    ['threads.net/@user_2?next=/post/not-a-post', 'profile', 'direct'],
]);

it('rejects unsupported or malformed Threads links', function (string $url) {
    $validator = new ThreadsValidator();
    $v = new ExtendedUrlValidator();
    expect($validator->matches($url))->toBeFalse()
        ->and($validator->detectUrlCategory($url))->toBeNull()
        ->and($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
})->with([
    'threads.com',
    'threads.net/@',
    'threads.com/@user-name',
    'threads.com/@.alice',
    'threads.com/@alice.',
    'threads.net/@user..name',
    'threads.com/@user/post',
    'threads.com/@user/post/abc/extra',
    'threads.net/@user/post/abc%2Fdef',
    'threads.com/@user/replies/1',
    'threads.net/t/',
    'threads.com/post/',
    'threads.com/share/',
    'threads.net/share/abc/extra',
    'threads.com/@user//',
    'threads.com/login',
    'threads.com/settings',
    'threads.com/search?q=test',
    'threads.com/intent/post?text=hello',
    'threads.com/notifications',
    'threads.com/embed.js',
    'threads.net/username',
    'threads.net.example.org/@user',
    'graph.threads.net/@user',
    'https://threads.com@example.org/@user',
]);

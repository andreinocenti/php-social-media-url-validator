<?php

use AndreInocenti\SocialMediaUrlValidator\Platforms\RedditValidator;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

it('recognizes additional Reddit variants', function (string $url, string $category, string $type) {
    $validator = new RedditValidator();
    expect($validator->matches($url))->toBeTrue()
        ->and($validator->detectUrlCategory($url))->toBe($category)
        ->and((new ExtendedUrlValidator())->detectLinkType($url))->toBe($type);
})->with([
    ['reddit.com/r/php/hot', 'group', 'direct'],
    ['reddit.com/r/php/top?t=all', 'group', 'direct'],
    ['reddit.com/r/php/rising', 'group', 'direct'],
    ['reddit.com/r/php/controversial', 'group', 'direct'],
    ['reddit.com/r/php/best', 'group', 'direct'],
    ['reddit.com/user/person/overview', 'profile', 'direct'],
    ['reddit.com/u/person/posts', 'profile', 'direct'],
    ['reddit.com/user/person/comments/.rss', 'feed', 'direct'],
    ['reddit.com/user/person/m/php/top/.rss', 'feed', 'direct'],
    ['reddit.com/r/php+laravel/new', 'feed', 'direct'],
    ['reddit.com/u/username/comments/1abc/A%20B/234?context=5', 'comment', 'direct'],
    ['reddit.com/r/sub/comments/1abc/ação%20👋/def', 'comment', 'direct'],
    ['i.redd.it/name_123.JPEG', 'image', 'direct'],
    ['i.redd.it/name-123.png', 'image', 'direct'],
    ['i.redd.it/name.gif', 'image', 'direct'],
    ['i.redd.it/name.webp', 'image', 'direct'],
    ['reddit.com/media?url=https://v.redd.it/a1b2', 'video', 'direct'],
]);

it('rejects unsupported or malformed Reddit links', function (string $url) {
    $validator = new RedditValidator();
    $v = new ExtendedUrlValidator();
    expect($validator->matches($url))->toBeFalse()
        ->and($validator->detectUrlCategory($url))->toBeNull()
        ->and($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
})->with([
    'reddit.com',
    'reddit.com/u/',
    'reddit.com/user/me',
    'reddit.com/user/me/m/my_feed',
    'reddit.com/u/user/extra',
    'reddit.com/user/alice/saved',
    'reddit.com/user/alice/m/',
    'reddit.com/user/alice/m/feed/extra',
    'reddit.com/r/',
    'reddit.com/r/u_',
    'reddit.com/r/invalid-sub',
    'reddit.com/r/php+',
    'reddit.com/r/php+laravel/extra',
    'reddit.com/r/php/mod',
    'reddit.com/r/php/comments/',
    'reddit.com/comments/',
    'reddit.com/comments/ab_cd',
    'reddit.com/r/php/comments/abc/comment/',
    'reddit.com/r/php/comments/abc/-/',
    'reddit.com/comments/abc/../xyz',
    'reddit.com/comments/abc/title/invalid-id',
    'reddit.com/comments/abc/title/id/extra',
    'reddit.com/comments/abc/name%2fpart',
    'reddit.com/comments/abc/name%252Fpart',
    'reddit.com/comments/abc/.json',
    'reddit.com/r/php/comments/abc/title.json',
    'reddit.com/comments/abc/name%5cpart',
    'reddit.com/comments/abc/a%20%00b',
    'reddit.com/comments/abc/%',
    'reddit.com/comments/abc//id',
    'reddit.com/gallery/',
    'reddit.com/poll/abc-def',
    'reddit.com/live/',
    'reddit.com/r/php/collection/not-a-uuid',
    'reddit.com/r/php/s/',
    'reddit.com/r/php/s/abc/extra',
    'reddit.com/login',
    'reddit.com/search?q=/r/php',
    'reddit.com/abcdef',
    'reddit.com/api/info',
    'redd.it/',
    'redd.it/a-b',
    'redd.it/abc/extra',
    'reddit.app.link/abc/extra',
    'embed.reddit.com/r/php',
    'www.redditmedia.com/user/alice',
    'v.redd.it/abc/DASH_1080.mp4',
    'v.redd.it/abc/HLSPlaylist.m3u8',
    'i.redd.it/abc',
    'i.redd.it/abc.jpg.exe',
    'preview.redd.it/abc.jpg',
    'reddit.com/media',
    'reddit.com/media?url=https://example.org/file.jpg',
    'reddit.com/media?url=https://i.redd.it.example.org/file.jpg',
    'reddit.com/media?url=https://i.redd.it@example.org/file.jpg',
    'reddit.com/media?url=https://reddit.com/comments/abc',
    'reddit.com/media?url=https://reddit.com/media?url=https://i.redd.it/file.jpg',
    'reddit.com/media?url=https://example.org&url=https://i.redd.it/file.jpg',
    'reddit.com/media?url=https%253A%252F%252Fi.redd.it%252Fabc.jpg',
    'reddit.com.evil.net/r/php',
    'admin.reddit.com/r/php',
]);

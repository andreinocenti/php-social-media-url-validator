<?php

use AndreInocenti\SocialMediaUrlValidator\Platforms\BlueskyValidator;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

it('recognizes additional Bluesky variants', function (string $url, string $category, string $type) {
    $validator = new BlueskyValidator();
    expect($validator->matches($url))->toBeTrue()
        ->and($validator->detectUrlCategory($url))->toBe($category)
        ->and((new ExtendedUrlValidator())->detectLinkType($url))->toBe($type);
})->with([
    ['bsky.app/profile/Demo.Example.COM/post/foo%3Abar', 'post', 'direct'],
    ['bsky.app/profile/bsky.app/post/a%7Eb', 'post', 'direct'],
    ['bsky.app/profile/' . str_repeat('a', 63) . '.br', 'profile', 'direct'],
    ['bsky.app/profile/' . str_repeat('a.', 125) . 'org', 'profile', 'direct'],
    ['bsky.app/profile/bsky.app/post/' . str_repeat('a', 512), 'post', 'direct'],
    ['bsky.app/profile/did%3Aplc%3Ayk4dd2qkboz2yv6tpubpc6co/lists/3a', 'list', 'direct'],
    ['embed.bsky.app/embed/did:web:example.org/app.bsky.feed.post/key', 'post', 'direct'],
]);

it('rejects unsupported or malformed Bluesky links', function (string $url) {
    $validator = new BlueskyValidator();
    $v = new ExtendedUrlValidator();
    expect($validator->matches($url))->toBeFalse()
        ->and($validator->detectUrlCategory($url))->toBeNull()
        ->and($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
})->with([
    'bsky.app',
    'bsky.app/profile/',
    'bsky.app/profile/alice',
    'bsky.app/profile/@alice.bsky.social',
    'bsky.app/profile/alice..br',
    'bsky.app/profile/alice-.org',
    'bsky.app/profile/-alice.org',
    'bsky.app/profile/alice_.org',
    'bsky.app/profile/alice.org.',
    'bsky.app/profile/alice.123',
    'bsky.app/profile/handle.invalid',
    'bsky.app/profile/' . str_repeat('a', 64) . '.br',
    'bsky.app/profile/' . str_repeat('a.', 126) . 'br',
    'bsky.app/profile/did:plc:bad',
    'bsky.app/profile/did:plc:yk4dd2qkboz2yv6tpubpc6c0',
    'bsky.app/profile/did:plc:yk4dd2qkboz2yv6tpubpc6coo',
    'bsky.app/profile/did:key:yk4dd2qkboz2yv6tpubpc6co',
    'bsky.app/profile/did:web:abc',
    'bsky.app/profile/did:web:example.com:other',
    'bsky.app/profile/did:web:example.com%3A443',
    'bsky.app/profile/bsky.app/post/',
    'bsky.app/profile/bsky.app/post/abc%2F123',
    'bsky.app/profile/bsky.app/post/abc%0A',
    'bsky.app/profile/bsky.app/post/%2e%2E',
    'bsky.app/profile/bsky.app/post/..',
    'bsky.app/profile/bsky.app/post/abc/extra',
    'bsky.app/profile/bsky.app/post/' . str_repeat('a', 513),
    'bsky.app/profile/bsky.app/feed/.',
    'bsky.app/profile/bsky.app/feed/abc/image',
    'bsky.app/profile/bsky.app/lists/',
    'bsky.app/profile/bsky.app/lists/123/quotes',
    'bsky.app/starter-pack/edit/123',
    'bsky.app/starter-pack/create',
    'bsky.app/start/bsky.app/',
    'bsky.app/starter-pack-short/',
    'go.bsky.app/redirect?u=https://example.org',
    'go.bsky.app/link',
    'go.bsky.app/code/more',
    'bsky.app/settings',
    'bsky.app/messages',
    'embed.bsky.app/embed/bsky.app/app.bsky.feed.post/abc',
    'embed.bsky.app/embed/did:web:example.org/app.bsky.feed.like/abc',
    'embed.bsky.app/static/embed.js',
    'bsky.social',
    'api.bsky.social',
    'www.bsky.social',
    'alice.bsky.social/post/123',
    'a.b.bsky.social',
    'bsky.app.evil.org/profile/bsky.app',
    'at://did:plc:yk4dd2qkboz2yv6tpubpc6co/app.bsky.feed.post/abc',
]);

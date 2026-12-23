<?php

use AndreInocenti\SocialMediaUrlValidator\Platforms\TwitchValidator;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

it('recognizes additional Twitch variants', function (string $url, string $category, string $type) {
    $validator = new TwitchValidator();
    expect($validator->matches($url))->toBeTrue()
        ->and($validator->detectUrlCategory($url))->toBe($category)
        ->and((new ExtendedUrlValidator())->detectLinkType($url))->toBe($type);
})->with([
    ['player.twitch.tv/?video=v123&collection=abc&CHANNEL=alice', 'live', 'direct'],
    ['player.twitch.tv/?collection=abc&Video=123&video=bad', 'video', 'direct'],
    ['player.twitch.tv/?channel=foo&channel=&parent=a&parent=b', 'live', 'direct'],
    ['clips.twitch.tv/embed?clip=A_b-C&parent=one&parent=two', 'clip', 'direct'],
    ['www.twitch.tv/stream/videos/past-broadcasts', 'channel', 'direct'],
    ['go.twitch.tv/stream/videos/highlights', 'channel', 'direct'],
    ['twitch.tv/stream/videos/uploads', 'channel', 'direct'],
    ['twitch.tv/stream/schedule?VodId=12&vodID=no', 'video', 'direct'],
    ['twitch.tv/' . str_repeat('a', 25), 'channel', 'direct'],
]);

it('rejects unsupported or malformed Twitch links', function (string $url) {
    $validator = new TwitchValidator();
    $v = new ExtendedUrlValidator();
    expect($validator->matches($url))->toBeFalse()
        ->and($validator->detectUrlCategory($url))->toBeNull()
        ->and($v->detectSocialMedia($url))->toBeNull()
        ->and($v->detectSocialMediaCategory($url))->toBeNull()
        ->and($v->detectLinkType($url))->toBeNull();
})->with([
    'twitch.tv',
    'twitch.tv/invalid.name',
    'twitch.tv/invalid-name',
    'twitch.tv/' . str_repeat('a', 26),
    'twitch.tv/Directory',
    'twitch.tv/browse',
    'twitch.tv/privacy',
    'twitch.tv/directory/videos',
    'twitch.tv/settings',
    'twitch.tv/downloads',
    'twitch.tv/subscriptions',
    'twitch.tv/login',
    'twitch.tv/signup',
    'twitch.tv/search',
    'twitch.tv/team/',
    'twitch.tv/embed',
    'twitch.tv/collections',
    'twitch.tv/videos/',
    'twitch.tv/videos/abc',
    'twitch.tv/stream/videos/123',
    'twitch.tv/stream/schedule?vodID=foo',
    'twitch.tv/stream/clip/',
    'twitch.tv/stream/clip/abc/extra',
    'twitch.tv/stream/v/1.0',
    'twitch.tv/clip/',
    'twitch.tv/collections/abc/extra',
    'twitch.tv/popout//chat',
    'clips.twitch.tv/embed',
    'clips.twitch.tv/embed?clip=',
    'clips.twitch.tv/embed?clip=&clip=ok',
    'clips.twitch.tv/embed/abc',
    'clips.twitch.tv/ClipSlug/edit',
    'player.twitch.tv',
    'player.twitch.tv/?video=v',
    'player.twitch.tv/?video=&video=v123',
    'player.twitch.tv/?channel=&video=v123',
    'player.twitch.tv/?channel=user%2Ffoo',
    'player.twitch.tv/?parent=example.com#channel=user',
    'player.twitch.tv/?ref=video=v123',
    'player.twitch.tv/stream?channel=user',
    'player.twitch.tv/?collection=oops!',
    'embed.twitch.tv/embed/v1.js',
    'evil.twitch.tv/stream',
    'twitch.tv.evil.com/stream',
]);

# Social Media URL Validator

A PHP library for recognizing social media URLs and classifying their content and link types. All checks run locally. The library never follows redirects or fetches content.

Version 1.2 recognizes 11 platforms. See [platform-specific methods](#platform-specific-methods) and the [URL format reference](docs/URL_FORMATS.md) for supported hosts, routes and examples.

## Installation

Use PHP 8.1 or later and install the package with Composer.

```bash
composer require andreinocenti/php-social-media-url-validator
```

## Usage

```php
<?php

require 'vendor/autoload.php';

use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

$validator = new UrlValidator();
$url = 'https://lnkd.in/p/dExample';

var_dump($validator->detectSocialMedia($url));         // "LinkedIn"
var_dump($validator->detectSocialMediaCategory($url)); // "post"
var_dump($validator->detectLinkType($url));            // "share"

var_dump($validator->isLinkedIn($url));               // true
var_dump($validator->linkedInCategory($url));         // "post"
```

Social media methods accept HTTP and HTTPS URLs, as well as links without a scheme. They support a trailing slash, query parameters and fragments. Hostnames are case-insensitive. Identifiers retain their original capitalization.

Use `isUrl(string $url): bool` for a separate syntax check using PHP's `FILTER_VALIDATE_URL`. For example, `instagram.com/example` is a recognized Instagram profile, but `isUrl()` requires a scheme.

## Interpreting results

- `detectSocialMedia(string $url): ?string` returns the recognized platform name.
- `detectSocialMediaCategory(string $url): ?string` returns the resource category inferred from the URL.
- `detectLinkType(string $url): ?string` returns `direct`, `share` or `short`, corresponding to the values of `LinkTypeEnum`.

Each method returns `null` when its answer is unknown. A platform can be recognized even when the content category is unknown.

| URL | Platform | Category | Link type |
| --- | --- | --- | --- |
| `linkedin.com/feed/update/urn:li:ugcPost:123` | LinkedIn | `post` | `direct` |
| `lnkd.in/p/dExample` | LinkedIn | `post` | `share` |
| `lnkd.in/dExample` | LinkedIn | `profile` | `short` |
| `lnkd.in/d-X_b` | LinkedIn | `null` | `short` |
| `linkedin.com/in/example` | LinkedIn | `profile` | `direct` |
| `instagram.com/example/p/AbC123/` | Instagram | `post` | `direct` |
| `instagram.com/share/reel/AbC123/` | Instagram | `reel` | `share` |
| `instagram.com/share/AbC123/` | Instagram | `null` | `share` |
| `facebook.com/share/r/AbC123/` | Facebook | `reel` | `share` |
| `fb.com/example/posts/123` | Facebook | `post` | `direct` |
| `fb.watch/AbC123` | Facebook | `video` | `short` |
| `tiktok.com/@example/photo/123` | Tiktok | `post` | `direct` |
| `tiktok.com/player/v1/123` | Tiktok | `post` | `direct` |
| `tiktok.com/v/123.html` | Tiktok | `video` | `direct` |
| `vm.tiktok.com/AbC123` | Tiktok | `video` | `short` |
| `tiktok.com/@example/live` | Tiktok | `live` | `direct` |
| `tiktok.com/share/user/123` | Tiktok | `profile` | `share` |
| `kwai.com/@example/video/123` | Kwai | `video` | `direct` |
| `k.kwai.com/l/AbC123` | Kwai | `live` | `short` |
| `twitch.tv/example` | Twitch | `channel` | `direct` |
| `clips.twitch.tv/embed?clip=Example-1` | Twitch | `clip` | `direct` |
| `bsky.app/profile/example.org/post/abc123` | Bluesky | `post` | `direct` |
| `go.bsky.app/5XQRRF8` | Bluesky | `starter_pack` | `short` |
| `threads.net/t/AbC123` | Threads | `post` | `direct` |
| `threads.com/share/AbC123` | Threads | `null` | `share` |
| `reddit.com/r/php/comments/abc123/comment/def456` | Reddit | `comment` | `direct` |
| `reddit.com/r/php/s/AbC123` | Reddit | `null` | `share` |
| `music.youtube.com/watch?v=Abc123Xyz12` | Youtube | `video` | `direct` |
| `youtu.be/Abc123Xyz12` | Youtube | `video` | `direct` |
| `x.com/example/status/123` | X | `post` | `direct` |
| `t.co/AbC123` | X | `null` | `short` |
| `t.co/johndoe/status/123456` | X | `null` | `null` |
| `example.org/unknown` | `null` | `null` | `null` |

A `direct` link uses a resource route. This includes embedded posts, profiles and `youtu.be` links containing a video ID. A `share` link uses an explicit sharing route. A `short` link contains an opaque code. Applications that need the final destination of a shared or shortened link must resolve it separately.

### Checking for a direct LinkedIn profile

In 1.x, alphanumeric `lnkd.in` codes retain the legacy `profile` category. Their destination is unknown and can be outside LinkedIn. Codes containing `-` or `_` have a `null` category. Both forms return `short`. The lowercase `/p/` route takes precedence and identifies a post share.

Check both the category and the link type when accepting direct profile URLs.

```php
<?php

require 'vendor/autoload.php';

use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

$validator = new UrlValidator();
$url = 'https://lnkd.in/dExample';

$isDirectProfile = $validator->linkedInCategory($url) === 'profile'
    && $validator->detectLinkType($url) === 'direct';

var_dump($isDirectProfile); // false
```

For `t.co`, only a single valid code gets the `short` type. Other paths with a nonempty first segment still identify X for compatibility. Their category and link type are both `null`, even if the path contains `/status/`.

### Routes without IDs

A category describes what the route represents. It does not guarantee a complete identifier or a reachable resource. Some previously recognized routes provide enough information to classify them even without an ID.

| URL | Category | Link type |
| --- | --- | --- |
| `lnkd.in/p/` | `post` | `share` |
| `instagram.com/share/` | `null` | `share` |
| `instagram.com/reels/` | `reel` | `direct` |
| `facebook.com/share/p/` | `post` | `share` |
| `facebook.com/share/r/` | `reel` | `share` |
| `facebook.com/photo.php?fbid=` | `post` | `direct` |
| `facebook.com/video.php?v=` | `video` | `direct` |
| `youtube.com/live/` | `video` | `direct` |

Facebook's `video.php` route identifies a video even when `v` is missing or empty. A malformed ID such as `v=abc` leaves the platform as `Facebook` and returns `null` for both category and link type.

Other routes still require an ID. For example, `instagram.com/p/`, `youtube.com/shorts/` and `tiktok.com/@example/video/` return `null` for all three methods.

## Platform-specific methods

Each platform check takes a URL string and returns a boolean. Each category method takes the same input and returns a category string or `null`.

Both `UrlValidator` and `ExtendedUrlValidator` recognize all 11 platforms with the three generic detectors. Use `ExtendedUrlValidator` for the five new pairs of shortcuts. It inherits every method of `UrlValidator`.

```php
<?php

require 'vendor/autoload.php';

use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

$validator = new ExtendedUrlValidator();

var_dump($validator->kwaiCategory('kwai.com/@example'));                     // "profile"
var_dump($validator->twitchCategory('twitch.tv/example/clip/AbC-123'));        // "clip"
var_dump($validator->blueskyCategory('bsky.app/profile/example.org/feed/id')); // "feed"
var_dump($validator->isThreads('threads.com/@example/post/AbC123'));          // true
var_dump($validator->redditCategory('reddit.com/r/php'));                    // "group"
var_dump($validator->tiktokCategory('tiktok.com/@example/story/123'));        // "story"
```

| Platform | Check | Category method | Categories |
| --- | --- | --- | --- |
| Instagram | `isInstagram()` | `instagramCategory()` | `profile`, `post`, `reel`, `igtv`, `story` |
| LinkedIn | `isLinkedIn()` | `linkedInCategory()` | `profile`, `company`, `group`, `post` |
| Facebook | `isFacebook()` | `facebookCategory()` | `profile`, `post`, `reel`, `video` |
| TikTok | `isTikTok()` | `tiktokCategory()` | `profile`, `video`, `post`, `live`, `story`, `playlist`, `collection` |
| YouTube | `isYouTube()` | `youtubeCategory()` | `channel`, `user`, `custom`, `video`, `shorts`, `playlist` |
| X / Twitter | `isX()`, `isTwitter()` | `xCategory()`, `twitterCategory()` | `profile`, `post` |
| Kwai | `isKwai()` | `kwaiCategory()` | `profile`, `video`, `post`, `playlist`, `live` |
| Twitch | `isTwitch()` | `twitchCategory()` | `channel`, `video`, `clip`, `live`, `collection`, `group`, `chat` |
| Bluesky | `isBluesky()` | `blueskyCategory()` | `profile`, `post`, `feed`, `list`, `starter_pack` |
| Threads | `isThreads()` | `threadsCategory()` | `profile`, `post` |
| Reddit | `isReddit()` | `redditCategory()` | `profile`, `group`, `feed`, `post`, `comment`, `live`, `collection`, `image`, `video` |

## Release notes for 1.2.0 (unreleased)

- Added Kwai, Twitch, Bluesky, Threads and Reddit. Expanded support for TikTok LIVE, stories, playlists, collections, embeds and mobile sharing links.
- **Upgrading from 1.1.0** — Existing calls keep their signatures. The platform strings `Tiktok` and `Youtube`, the three link types and the original TikTok short-link categories are unchanged. Some previously unknown URLs now return a platform and a category or link type.
- **Enums** — `PlatformsEnum` has five additional cases. `PlatformsCategoriesEnum` adds `clip`, `comment`, `collection`, `list`, `starter_pack`, `chat` and `image`. Update exhaustive `match` expressions and allowlists that process new results or iterate over `cases()`.
- **Extensions** — `PlatformValidator` is unchanged. The new shortcuts live on `ExtendedUrlValidator` so subclasses of `UrlValidator` can keep their own names and signatures. In the generic detectors, custom validators keep priority over newly supported routes. Existing native matches retain their original order.

## Release notes for 1.1.0

- Added `detectLinkType()` and support for additional publication, sharing and embed URLs. LinkedIn feed and embed routes recognize `activity`, `share` and `ugcPost` URNs.
- **Upgrading from 1.0.11** — Use `detectLinkType()` to distinguish alphanumeric `lnkd.in` codes from direct profiles. Both retain `profile`. The dedicated `lnkd.in/p/{code}` route returns `post` and `share`.
- Some reserved routes now have more specific results. Instagram `/reels/` returns `reel`, Instagram `/share/` has an unknown category and type `share`, and YouTube `/live/` returns `video`. Facebook redirects and sharing dialogs retain platform recognition with a `null` category and link type.
- Facebook and TikTok photo posts and the generic TikTok player return `post`. Facebook direct reels retain `video`, while `/share/r/{code}` returns `reel`.
- For compatibility, `fb.watch`, `vm.tiktok.com`, `vt.tiktok.com` and `tiktok.com/t/{code}` retain `video`. Their link type is `short`. The destination remains unverified.
- **Subclasses** — Check existing methods against the new signatures `UrlValidator::detectLinkType(string $url): ?string` and `classify(SocialUrl $url): ?Classification` on the six platform validators. Rename incompatible methods before upgrading to avoid a PHP fatal error when the subclass loads. The `PlatformValidator` interface is unchanged.

## Contributing

Run `vendor/bin/pest` after installing development dependencies with `composer install`. Issues and pull requests are welcome.

## License

[MIT](LICENSE)

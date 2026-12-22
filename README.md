# Social Media URL Validator

A PHP library for recognizing social media URLs and classifying their content and link types. All checks run locally. The library never follows redirects or fetches content.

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
| `lnkd.in/dExample` | LinkedIn | `null` | `short` |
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
| `music.youtube.com/watch?v=Abc123Xyz12` | Youtube | `video` | `direct` |
| `youtu.be/Abc123Xyz12` | Youtube | `video` | `direct` |
| `x.com/example/status/123` | X | `post` | `direct` |
| `t.co/AbC123` | X | `null` | `short` |
| `example.org/unknown` | `null` | `null` | `null` |

A `direct` link uses a resource route. This includes embedded posts, profiles and `youtu.be` links containing a video ID. A `share` link uses an explicit sharing route. A `short` link contains an opaque code. Applications that need the final destination of a shared or shortened link must resolve it separately.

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

| Platform | Check | Category method | Categories |
| --- | --- | --- | --- |
| Instagram | `isInstagram()` | `instagramCategory()` | `profile`, `post`, `reel`, `igtv`, `story` |
| LinkedIn | `isLinkedIn()` | `linkedInCategory()` | `profile`, `company`, `group`, `post` |
| Facebook | `isFacebook()` | `facebookCategory()` | `profile`, `post`, `reel`, `video` |
| TikTok | `isTikTok()` | `tiktokCategory()` | `profile`, `video`, `post` |
| YouTube | `isYouTube()` | `youtubeCategory()` | `channel`, `user`, `custom`, `video`, `shorts`, `playlist` |
| X / Twitter | `isX()`, `isTwitter()` | `xCategory()`, `twitterCategory()` | `profile`, `post` |

## Release notes for 1.1.0 (unreleased)

- Added `detectLinkType()` and support for additional publication, sharing and embed URLs. LinkedIn feed and embed routes recognize `activity`, `share` and `ugcPost` URNs.
- **Migration from 1.0.11** — `lnkd.in/{code}` now returns category `null` instead of `profile`. Use `detectLinkType()` to identify these short links. The dedicated `lnkd.in/p/{code}` route returns `post` and `share`.
- Facebook and TikTok photo posts and the generic TikTok player return `post`. Facebook direct reels retain `video`, while `/share/r/{code}` returns `reel`.
- For compatibility, `fb.watch`, `vm.tiktok.com`, `vt.tiktok.com` and `tiktok.com/t/{code}` retain `video`. Their link type is `short`. The destination remains unverified.

## Contributing

Run `vendor/bin/pest` after installing development dependencies with `composer install`. Issues and pull requests are welcome.

## License

[MIT](LICENSE)

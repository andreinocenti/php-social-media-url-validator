# URL formats added in 1.2

Use [`ExtendedUrlValidator` and `ExtendedPlatformsEnum`](../README.md#enabling-all-11-platforms) for these formats. `UrlValidator` and `PlatformsEnum` keep the 1.1 coverage.

The table entries are URL patterns. Replace braces with values such as `{id}` → `123`. A link is `direct` unless the table specifies another type. A valid format identifies a route. It cannot establish whether the resource exists, is public, is currently live or has been deleted.

All examples accept HTTP, HTTPS or no scheme, one optional trailing slash, query parameters and a fragment. Host names and query parameter names are case-insensitive. The first occurrence of each parameter wins. Tracking parameters do not change the category. A link inside an arbitrary query parameter or fragment never determines the platform.

See the executable [1.2 examples](../tests/Fixtures/expandedLinks.php) and [1.1 regression cases](../tests/Fixtures/socialLinks.php) for complete inputs and expected results.

## Kwai

Use `kwai.com` or `www.kwai.com` for web routes. The username marker can be `@` or `%40`. Video, photo and playlist IDs are decimal strings. Mobile photo links use the generic `post` category because the URL alone does not distinguish the media format.

| Host | Path | Category | Link type |
| --- | --- | --- | --- |
| Web | `/@{user}` | `profile` | `direct` |
| Web | `/@{user}/video/{id}`, `/video/{id}`, `/embed/{id}`, `/search/{term}/video/{id}` | `video` | `direct` |
| Web | `/@{user}/photo/{id}` | `post` | `direct` |
| Web | `/@{user}/playlist/{id}` | `playlist` | `direct` |
| `m.kwai.com` | `/user/@{user}`, `/user/{id}` | `profile` | `direct` |
| `m.kwai.com` | `/photo/{userId}/{id}`, `/old/photo/{userId}/{id}` | `post` | `direct` |
| Web or short host | `/u/@{user}`, `/u/@{user}/{code}` | `profile` | `share` |
| Short host | `/p/{code}` | `post` | `short` |
| Short host | `/u/{code}` | `profile` | `short` |
| Short host | `/l/{code}` | `live` | `short` |
| `s.kwai.app` | `/s/{code}` | `null` | `short` |

Short hosts are `k.kwai.com`, `kwai-video.com`, `s.kw.ai` and `kw.ai`. Codes can contain letters, digits, hyphens and underscores. Standalone search pages, hashtags, SnackVideo and Kuaishou are outside this validator.

Examples include the [Kwai Brasil profile](https://www.kwai.com/@KwaiBrasilOficial), a [TeleKwai playlist](https://www.kwai.com/@TeleKwaiBrasil/playlist/45074491059995286) and a [shared Kwai profile](https://visite.museus.gov.br/instituicoes/kwai-brasil/).

## Twitch

Web hosts are `twitch.tv`, `www.twitch.tv`, `m.twitch.tv` and `go.twitch.tv`. A channel can be offline. Only a URL explicitly requesting a live player returns `live`. Channel names accept 1–25 letters, digits or underscores to cover older short names.

| Host | Path or query | Category |
| --- | --- | --- |
| Web | `/{user}`, optionally followed by `/about`, `/profile`, `/clips`, `/videos` or `/schedule` | `channel` |
| Web | `/{user}/videos/{tab}` with `all`, `past-broadcasts`, `highlights` or `uploads` | `channel` |
| Web | `/videos/{id}`, `/{user}/schedule?vodID={id}` | `video` |
| Web | `/{user}/v/{id}`, `/{user}/video/{id}`, `/{user}/b/{id}`, `/{user}/c/{id}` | `video` |
| Web | `/{user}/clip/{slug}`, `/clip/{slug}` | `clip` |
| Web | `/collections/{code}`, `/team/{name}` | `collection`, `group` respectively |
| Web | `/embed/{user}/chat`, `/popout/{user}/chat` | `chat` |
| `clips.twitch.tv` | `/{slug}`, `/{user}/{slug}`, `/embed?clip={slug}` | `clip` |
| `player.twitch.tv` | `/?channel={user}` | `live` |
| `player.twitch.tv` | `/?video=v{id}`, `/?video={id}` | `video` |
| `player.twitch.tv` | `/?collection={code}` | `collection` |

Player parameters are checked in the order `channel`, `video`, `collection`. An invalid higher-priority value fails validation. Parameters such as `parent` and `autoplay` are unnecessary for recognition. Configuring a working player may require additional parameters, as described in Twitch's [video and clip guide](https://dev.twitch.tv/docs/embed/video-and-clips/) and [chat guide](https://dev.twitch.tv/docs/embed/chat/).

## Bluesky

On `bsky.app`, an actor can be a [domain handle](https://atproto.com/specs/handle) such as `alice.bsky.social` or `example.org`, a [PLC DID](https://web.plc.directory/spec/v0.1/did-plc) with 24 lowercase Base32 characters, or a [web DID](https://atproto.com/specs/did) such as `did:web:example.org`. Use Punycode for internationalized domains. Encoded colons in DIDs are supported.

| Host | Path | Category | Link type |
| --- | --- | --- | --- |
| `bsky.app` | `/profile/{actor}` | `profile` | `direct` |
| `{user}.bsky.social` | Root only, excluding reserved service names | `profile` | `direct` |
| `bsky.app` | `/profile/{actor}/post/{key}` | `post` | `direct` |
| `bsky.app` | `/profile/{actor}/rss`, `/profile/{actor}/feed/{key}` | `feed` | `direct` |
| `bsky.app` | `/profile/{actor}/lists/{key}` | `list` | `direct` |
| `bsky.app` | `/starter-pack/{actor}/{key}`, `/start/{actor}/{key}` | `starter_pack` | `direct` |
| `bsky.app` | `/starter-pack-short/{code}` | `starter_pack` | `short` |
| `go.bsky.app` | `/{code}` excluding `link` and `redirect` | `starter_pack` | `short` |
| `embed.bsky.app` | `/embed/{did}/app.bsky.feed.post/{key}` | `post` | `direct` |

[Record keys](https://atproto.com/specs/record-key) accept 1–512 ASCII letters, digits and `.-_:~`, except `.` and `..`. Post views ending in `/image`, `/quotes`, `/liked-by`, `/reposted-by` or `/edit-history` retain `post`. A feed's `/liked-by` view retains `feed`. See the [app routes](https://github.com/bluesky-social/social-app/blob/main/src/routes.ts) and [embed format](https://github.com/bluesky-social/social-app/blob/main/bskyweb/README.embed.md). The validator does not resolve a handle to a DID or accept `at://` URIs.

## Threads

Both [Threads domains](https://about.fb.com/news/2025/04/new-features-threads-web-experience/), `threads.com` and `threads.net`, accept the same routes with or without `www`.

| Path | Category | Link type |
| --- | --- | --- |
| `/@{user}`, optionally followed by `/replies`, `/reposts` or `/media` | `profile` | `direct` |
| `/@{user}/post/{code}`, `/t/{code}`, `/post/{code}` | `post` | `direct` |
| Any of the post paths followed by `/media` or `/embed` | `post` | `direct` |
| `/share/{code}` | `null` | `share` |

The [shorthand permalink](https://github.com/meta/meta-embeds-for-wordpress) contains the post's own shortcode. A reply with a post permalink also returns `post`. An opaque share cannot reliably distinguish a profile from a publication.

## Reddit

Web hosts include `reddit.com` and the subdomains `www`, `old`, `new`, `np`, `m`, `i`, `sh` and `amp`. Post and comment IDs are alphanumeric. A title can be a UTF-8 segment or its percent-encoded equivalent.

The validator decodes the title once. A final title equal to `comment` or `-`, or ending in `.json`, `.xml` or `.rss`, is invalid even when encoded. A following comment ID makes `comment` and `-` valid markers. For example, `/comments/abc/%63omment/def` identifies a comment, while `/comments/abc/%63omment` is incomplete.

| Host | Path | Category | Link type |
| --- | --- | --- | --- |
| Web | `/u/{user}`, `/user/{user}`, optionally followed by `/overview`, `/submitted`, `/posts` or `/comments` | `profile` | `direct` |
| Web | `/r/{subreddit}` | `group` | `direct` |
| Web | `/r/all`, `/r/popular`, `/r/{sub1}+{sub2}`, `/user/{user}/m/{name}` | `feed` | `direct` |
| Web | Listing paths ending in `.rss` or `/.rss` | `feed` | `direct` |
| Web or embed | `/comments/{id}`, optionally followed by `/{title}` | `post` | `direct` |
| Web or embed | `/comments/{id}/{title}/{commentId}`, including `comment` or `-` in the title position | `comment` | `direct` |
| Web | `/gallery/{id}`, `/poll/{id}`, `/tb/{id}` | `post` | `direct` |
| Web | `/c/{commentId}` | `comment` | `direct` |
| Web | `/live/{id}` | `live` | `direct` |
| Web | `/r/{subreddit}/collection/{uuid}` | `collection` | `direct` |
| Web | `/r/{subreddit}/s/{code}`, `/u/{user}/s/{code}`, `/user/{user}/s/{code}` | `null` | `share` |
| `reddit.app.link` | `/{code}` | `null` | `short` |
| `redd.it` | `/{id}`, `/{id}/-/{commentId}` | `post`, `comment` respectively | `direct` |
| `i.redd.it` | `/{name}.{extension}` with JPG, JPEG, PNG, GIF or WebP | `image` | `direct` |
| `v.redd.it` | `/{id}` | `video` | `direct` |

Post and comment paths can start with `/r/{subreddit}`, `/user/{user}` or `/u/{user}`. Only these permalinks work on the [embed hosts](https://support.reddithelp.com/hc/en-us/articles/360043033532-How-do-I-embed-a-Reddit-post-or-comment-in-an-article-or-other-publication) `embed.reddit.com` and `www.redditmedia.com`. Community and custom feed listings may end in `/hot`, `/new`, `/top`, `/rising`, `/controversial` or `/best`.

The web viewer `/media?url={target}` accepts one absolute HTTP(S) target on the two media hosts above. The validator decodes the parameter once and never follows redirects. Streaming manifests, video segments, preview hosts and administrative routes are excluded. [Mobile shares](https://developers.reddit.com/apps/community-translator) can hide the destination, while `redd.it` contains a resource ID.

## TikTok

`Platforms\ExtendedTikTokValidator` checks the original profile, video, photo, player and short-link formats first. The additional routes below accept `tiktok.com`, `www.tiktok.com` and `m.tiktok.com` unless a host is specified.

| Path | Category | Link type |
| --- | --- | --- |
| `/@{user}/live`, `/live/event/{id}` | `live` | `direct` |
| `/@{user}/story/{id}` | `story` | `direct` |
| `/@{user}/playlist/{title}-{id}` | `playlist` | `direct` |
| `/@{user}/collection/{title}-{id}` | `collection` | `direct` |
| `/player/v1?listType=playlist&list={id}` on web | `playlist` | `direct` |
| `/embed/@{user}` on web | `profile` | `direct` |
| `/embed/v3/{id}` on web, `/v/{id}`, `/@/video/{id}` | `video` | `direct` |
| `/share/video/{id}`, also on `www.tiktokv.com` and `m.tiktokv.com` | `video` | `share` |
| `/share/photo/{id}` | `post` | `share` |
| `/share/user/{id}`, `m.tiktok.com/h5/share/usr/{id}.html` | `profile` | `share` |
| `/share/live/{id}` | `live` | `share` |

Web means the bare domain or `www`. The four `/share/` paths on TikTok also accept the legacy `/i18n/share/` prefix. New IDs are decimal strings. Playlist and collection titles may be percent-encoded. A [player URL](https://developers.tiktok.com/doc/embed-player/) with a post ID in the path retains `post`, even when playlist parameters are present. Tags, music pages, follower lists and Explore remain unsupported.

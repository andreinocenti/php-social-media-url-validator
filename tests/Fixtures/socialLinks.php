<?php

// URL, platform, category, link type. Also usable without Pest on other PHP runtimes.
$examples = [
    // Issue #1
    ['https://lnkd.in/p/dExample', 'LinkedIn', 'post', 'share'],
    ['https://lnkd.in/dExample', 'LinkedIn', null, 'short'],
    ['https://www.linkedin.com/feed/update/urn:li:share:1234567890123456789/', 'LinkedIn', 'post', 'direct'],
    ['https://www.linkedin.com/feed/update/urn:li:ugcPost:1234567890123456789/', 'LinkedIn', 'post', 'direct'],
    ['https://www.linkedin.com/embed/feed/update/urn:li:activity:1234567890123456789', 'LinkedIn', 'post', 'direct'],
    ['https://www.instagram.com/share/reel/ABC123/', 'Instagram', 'reel', 'share'],
    ['https://www.instagram.com/share/ABC123/', 'Instagram', null, 'share'],
    ['https://www.instagram.com/reels/ABC123/', 'Instagram', 'reel', 'direct'],
    ['https://www.instagram.com/example/p/ABC123/', 'Instagram', 'post', 'direct'],
    ['https://www.instagram.com/p/ABC123/embed/', 'Instagram', 'post', 'direct'],
    ['https://www.facebook.com/share/p/ABC123/', 'Facebook', 'post', 'share'],
    ['https://www.facebook.com/share/r/ABC123/', 'Facebook', 'reel', 'share'],
    ['https://www.facebook.com/photo.php?fbid=12345', 'Facebook', 'post', 'direct'],
    ['https://fb.com/example/posts/12345', 'Facebook', 'post', 'direct'],
    ['https://www.tiktok.com/@example/photo/12345', 'Tiktok', 'post', 'direct'],
    ['https://www.tiktok.com/player/v1/12345', 'Tiktok', 'post', 'direct'],
    ['https://www.tiktok.com/v/12345.html', 'Tiktok', 'video', 'direct'],
    ['https://www.youtube.com/live/Abc123Xyz12', 'Youtube', 'video', 'direct'],
    ['https://music.youtube.com/watch?v=Abc123Xyz12', 'Youtube', 'video', 'direct'],
];

// Exercise each reported route both with and without a slash, including query and fragment.
$cases = $examples;
foreach ($examples as [$url, $platform, $category, $type]) {
    [$path, $query] = array_pad(explode('?', $url, 2), 2, '');
    foreach (['', '/'] as $slash) {
        $variant = rtrim($path, '/') . $slash . '?ref=test&' . ($query === '' ? '' : $query . '&') . 'utm=AbC#top';
        $cases[] = [$variant, $platform, $category, $type];
    }
}

return [
    ...$cases,

    // Previously recognized routes can identify the content type without an ID.
    ['https://lnkd.in/p/', 'LinkedIn', 'post', 'share'],
    ['https://lnkd.in/P', 'LinkedIn', null, 'short'],
    ['lnkd.in/p?trk=test', 'LinkedIn', 'post', 'share'],
    ['https://linkedin.com/feed/update/urn:li:activity:', 'LinkedIn', 'post', 'direct'],
    ['https://linkedin.com/feed/update/urn:li:share:/', 'LinkedIn', 'post', 'direct'],
    ['https://linkedin.com/feed/update/urn:li:ugcPost:?x=1', 'LinkedIn', 'post', 'direct'],
    ['https://instagram.com/share/', 'Instagram', null, 'share'],
    ['https://instagram.com/reels/', 'Instagram', 'reel', 'direct'],
    ['https://facebook.com/share/', 'Facebook', null, 'share'],
    ['https://facebook.com/share/p/', 'Facebook', 'post', 'share'],
    ['https://facebook.com/share/r/', 'Facebook', 'reel', 'share'],
    ['https://facebook.com/photo.php?fbid=', 'Facebook', 'post', 'direct'],
    ['https://facebook.com/photo.php', 'Facebook', 'post', 'direct'],
    ['https://youtube.com/live/', 'Youtube', 'video', 'direct'],

    // Variants, short links and existing resources
    ['HTTP://LNKD.IN/p/dE_x-AMpLe/?trk=1#x', 'LinkedIn', 'post', 'share'],
    ['lnkd.in/dE_x-AMpLe/?trk=1#x', 'LinkedIn', null, 'short'],
    ['https://linkedin.com/embed/feed/update/urn:li:share:123/?x=1#top', 'LinkedIn', 'post', 'direct'],
    ['https://br.linkedin.com/embed/feed/update/urn:li:ugcPost:123/', 'LinkedIn', 'post', 'direct'],
    ['https://linkedin.com/in/example', 'LinkedIn', 'profile', 'direct'],
    ['https://linkedin.com/company/example/posts/', 'LinkedIn', 'company', 'direct'],
    ['https://instagram.com/share/reel/aB_C-d?x=1#test', 'Instagram', 'reel', 'share'],
    ['https://instagram.com/share/aB_C-d?x=1#test', 'Instagram', null, 'share'],
    ['https://instagram.com/a.b_c/p/aB_C-d?utm=1#test', 'Instagram', 'post', 'direct'],
    ['https://instagram.com/p/aB_C-d/embed?utm=1#test', 'Instagram', 'post', 'direct'],
    ['https://instagram.com/stories/example/12345/', 'Instagram', 'story', 'direct'],
    ['https://instagram.com/stories/highlights/12345/', 'Instagram', 'story', 'direct'],
    ['https://instagram.com/example?next=/share/reel/A', 'Instagram', 'profile', 'direct'],
    ['https://m.facebook.com/share/r/Ab_c-1?ref=x#r', 'Facebook', 'reel', 'share'],
    ['https://facebook.com/photo.php?ref=1&fbid=123&set=2#x', 'Facebook', 'post', 'direct'],
    ['https://facebook.com/groups/123/permalink/456/?x=y', 'Facebook', 'post', 'direct'],
    ['https://facebook.com/example?next=/posts/123', 'Facebook', 'profile', 'direct'],
    ['https://facebook.com/reel/123', 'Facebook', 'video', 'direct'],
    ['https://fb.watch/AbCd123/', 'Facebook', 'video', 'short'],
    ['https://www.tiktok.com/player/v1/123/?music_info=1#test', 'Tiktok', 'post', 'direct'],
    ['https://www.tiktok.com/@example?next=/video/123', 'Tiktok', 'profile', 'direct'],
    ['https://www.tiktok.com/embed/v2/123/', 'Tiktok', 'video', 'direct'],
    ['https://vm.tiktok.com/ZmExample/', 'Tiktok', 'video', 'short'],
    ['https://vt.tiktok.com/ZmExample/', 'Tiktok', 'video', 'short'],
    ['https://tiktok.com/t/ZmExample', 'Tiktok', 'video', 'short'],
    ['https://music.youtube.com/watch/?list=123&v=AbC-1_&t=2#x', 'Youtube', 'video', 'direct'],
    ['https://youtube.com/live/Ab_C-12/?x=1#y', 'Youtube', 'video', 'direct'],
    ['https://youtu.be/Abc123Xyz12', 'Youtube', 'video', 'direct'],
    ['https://youtube.com/shorts/Abc123Xyz12', 'Youtube', 'shorts', 'direct'],
    ['https://youtube.com/@example', 'Youtube', 'channel', 'direct'],
    ['https://t.co/AbCd123/?x=1#test', 'X', null, 'short'],
    ['https://x.com/example/status/123/photo/1', 'X', 'post', 'direct'],
    ['https://twitter.com/i/web/status/123', 'X', 'post', 'direct'],
    ['https://x.com/example', 'X', 'profile', 'direct'],

    // Redirects and share dialogs identify Facebook but do not describe a resource.
    ['https://l.facebook.com/l.php?u=https%3A%2F%2Fexample.org', 'Facebook', null, null],
    ['https://lm.facebook.com/l.php?u=https%3A%2F%2Fexample.org', 'Facebook', null, null],
    ['https://www.facebook.com/l.php?u=https://example.org', 'Facebook', null, null],
    ['https://www.facebook.com/l.php', 'Facebook', null, null],
    ['https://facebook.com/sharer/sharer.php?u=https://example.org', 'Facebook', null, null],
    ['https://facebook.com/sharer.php?u=https://example.org', 'Facebook', null, null],
    ['https://m.facebook.com/SHARER/sharer.php/?u=https://facebook.com/share/p/ABC#top', 'Facebook', null, null],
    ['https://facebook.com/sharer.example', 'Facebook', 'profile', 'direct'],
    ['https://facebook.com/sharer/about', 'Facebook', 'profile', 'direct'],
    ['https://facebook.com/l.phpnews', 'Facebook', 'profile', 'direct'],

    // Provider only: avoid the legacy profile fallback on malformed paths.
    ['https://lnkd.in/p/AbC/extra', 'LinkedIn', null, null],
    ['https://linkedin.com/feed/update/urn:li:share:abc', 'LinkedIn', null, null],
    ['https://linkedin.com/posts/example?ref=a_b', 'LinkedIn', null, null],
    ['https://facebook.com/photo.php?fbid=abc', 'Facebook', null, null],
    ['https://facebook.com/share/p/abc/extra', 'Facebook', null, null],
    ['https://facebook.com/share/posts/123', 'Facebook', null, null],
    ['https://facebook.com/photo.php/videos/123', 'Facebook', null, null],
    ['https://facebook.com/help', 'Facebook', null, null],
    ['https://fb.watch/', 'Facebook', null, null],

    // Unsupported paths and unrelated hosts
    ['https://linkedin.com/embed/feed/update/urn:li:activity:', null, null, null],
    ['https://instagram.com/p/', null, null, null],
    ['https://instagram.com/reel/', null, null, null],
    ['https://instagram.com/tv/', null, null, null],
    ['https://instagram.com/share/reel/', null, null, null],
    ['https://instagram.com/p/abc/embed/extra', null, null, null],
    ['https://instagram.com/reels/abc/extra', null, null, null],
    ['https://instagram.com/example/p/', null, null, null],
    ['https://fb.com/example/posts/', null, null, null],
    ['https://fb.com/example', null, null, null],
    ['https://tiktok.com/@user/video/', null, null, null],
    ['https://tiktok.com/@user/photo/', null, null, null],
    ['https://tiktok.com/@user/photo/abc', null, null, null],
    ['https://tiktok.com/player/v1/', null, null, null],
    ['https://tiktok.com/v/.html', null, null, null],
    ['https://tiktok.com/v/123Xhtml', null, null, null],
    ['https://youtube.com/shorts/', null, null, null],
    ['https://youtube.com/watch?v=', null, null, null],
    ['https://youtube.com/watch?ref=v=abc', null, null, null],
    ['https://youtube.com/watch?ref=1#v=abc', null, null, null],
    ['https://music.youtube.com/watch?v=', null, null, null],
    ['https://music.youtube.com/live/123', null, null, null],
    ['https://youtube.com/live/abc/extra', null, null, null],
    ['https://t.co/', null, null, null],
    ['https://t.co/?ref=abc', null, null, null],
    ['https://t.co/abc/extra', null, null, null],
    ['https://linkedin.com.example.org/feed/update/urn:li:share:123', null, null, null],
    ['https://fakeinstagram.com/share/reel/ABC', null, null, null],
    ['https://facebook.com.example.org/photo.php?fbid=1', null, null, null],
    ['https://youtube.com@example.org/live/123', null, null, null],
    ['https://example.org/?url=https://lnkd.in/p/AbC', null, null, null],
];

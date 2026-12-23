<?php

namespace AndreInocenti\SocialMediaUrlValidator\Internal;

/** @internal Free-form titles can be UTF-8 or percent-encoded, but must stay a single segment. */
final class PathSegment
{
    public static function isTitle(string $segment): bool
    {
        return self::decodeTitle($segment) !== null;
    }

    public static function decodeTitle(string $segment): ?string
    {
        if (preg_match('/%(?![0-9a-f]{2})/i', $segment)) {
            return null;
        }

        $title = rawurldecode($segment);
        if (trim($title) === '' || $title === '.' || $title === '..'
            || preg_match('~[/\\\\?#\p{Cc}]|%(?:2f|5c)~iu', $title) !== 0) {
            return null;
        }

        return $title;
    }
}

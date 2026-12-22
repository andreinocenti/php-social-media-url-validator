<?php

namespace AndreInocenti\SocialMediaUrlValidator\Internal;

/** @internal Free-form titles can be UTF-8 or percent-encoded, but must stay a single segment. */
final class PathSegment
{
    public static function isTitle(string $segment): bool
    {
        if (preg_match('/%(?![0-9a-f]{2})/i', $segment)) {
            return false;
        }

        $title = rawurldecode($segment);
        return trim($title) !== '' && $title !== '.' && $title !== '..'
            && preg_match('~[/\\\\?#\p{Cc}]|%(?:2f|5c)~iu', $title) === 0;
    }
}

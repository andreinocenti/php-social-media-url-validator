<?php

namespace AndreInocenti\SocialMediaUrlValidator\Internal;

use AndreInocenti\SocialMediaUrlValidator\Contracts\PlatformValidator;

/** @internal */
abstract class PlatformClassifier implements PlatformValidator
{
    /** Return null only if the platform does not recognize this URL. */
    abstract public function classify(SocialUrl $url): ?Classification;

    public function matches(string $url): bool
    {
        $parsed = SocialUrl::parse($url);
        return $parsed !== null && $this->classify($parsed) !== null;
    }

    public function detectUrlCategory(string $url): ?string
    {
        $parsed = SocialUrl::parse($url);
        return $parsed === null ? null : $this->classify($parsed)?->category?->value;
    }
}

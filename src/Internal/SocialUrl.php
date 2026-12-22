<?php

namespace AndreInocenti\SocialMediaUrlValidator\Internal;

/** @internal */
final class SocialUrl
{
    private function __construct(
        public readonly string $host,
        public readonly string $path,
        private readonly string $query,
    ) {}

    public static function parse(string $url): ?self
    {
        // Accept optional HTTP(S), keeping opaque path and query tokens intact.
        if (!preg_match('~\A(?:https?://)?([\w.-]+)(/[^?#\s]*)?(?:\?([^#\s]*))?(?:#\S*)?\z~i', $url, $parts)) {
            return null;
        }

        $path = $parts[2] ?? '';
        if (str_ends_with($path, '/')) {
            $path = substr($path, 0, -1);
        }

        return new self(strtolower($parts[1]), $path, $parts[3] ?? '');
    }

    public function parameter(string $name): ?string
    {
        foreach (explode('&', $this->query) as $pair) {
            $parts = explode('=', $pair, 2);
            if (strcasecmp($parts[0], $name) === 0) {
                return $parts[1] ?? '';
            }
        }

        return null;
    }
}

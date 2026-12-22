<?php

namespace AndreInocenti\SocialMediaUrlValidator\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Internal\Classification;
use AndreInocenti\SocialMediaUrlValidator\Internal\PlatformClassifier;
use AndreInocenti\SocialMediaUrlValidator\Internal\SocialUrl;
use AndreInocenti\SocialMediaUrlValidator\Internal\TikTokRoutes;

class TikTokValidator extends PlatformClassifier
{
    public function classify(SocialUrl $url): ?Classification
    {
        return TikTokRoutes::original($url) ?? TikTokRoutes::additional($url);
    }
}

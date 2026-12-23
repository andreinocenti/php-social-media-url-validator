<?php

namespace AndreInocenti\SocialMediaUrlValidator\Internal;

use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\LinkTypeEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;

/** @internal A recognized platform may have an unknown resource or link type. */
final class Classification
{
    public function __construct(
        public readonly PlatformsEnum|ExtendedPlatformsEnum $platform,
        public readonly ?PlatformsCategoriesEnum $category,
        public readonly ?LinkTypeEnum $type = LinkTypeEnum::DIRECT,
    ) {}
}

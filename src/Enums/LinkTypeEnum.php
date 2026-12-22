<?php

namespace AndreInocenti\SocialMediaUrlValidator\Enums;

enum LinkTypeEnum: string
{
    case DIRECT = 'direct';
    case SHARE = 'share';
    case SHORT = 'short';
}

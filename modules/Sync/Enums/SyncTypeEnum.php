<?php

namespace Modules\Sync\Enums;

use Modules\Shared\Traits\EnumTrait;

enum SyncTypeEnum: string
{
    use EnumTrait;

    case PULL = 'pull';
    case PUSH = 'push';
}

<?php

namespace App\Enums;

enum CompetitionNotificationStatus: string
{
    case PENDING = 'pending';
    case SENT = 'sent';
    case FAILED = 'failed';
}

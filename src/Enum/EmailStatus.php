<?php

namespace App\Enum;

enum EmailStatus: string
{
    case Queued = 'queued';
    /** Accepted by the email service, which does not prove that it reached the inbox. */
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'รอส่ง',
            self::Sent => 'ส่งแล้ว',
            self::Failed => 'ส่งไม่สำเร็จ',
        };
    }
}

<?php

namespace App\Enum;

enum DealStage: string
{
    case Lead = 'lead';
    case Qualified = 'qualified';
    case Proposal = 'proposal';
    case Negotiation = 'negotiation';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'ลูกค้ามุ่งหวัง',
            self::Qualified => 'ผ่านการคัดกรอง',
            self::Proposal => 'เสนอราคา',
            self::Negotiation => 'เจรจาต่อรอง',
            self::Won => 'ปิดการขายได้',
            self::Lost => 'ปิดการขายไม่ได้',
        };
    }

    public function isOpen(): bool
    {
        return self::Won !== $this && self::Lost !== $this;
    }

    /** @return list<self> */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $stage) => $stage->isOpen()));
    }
}

<?php

namespace App\Enums;

enum TicketPriority: string
{
    case TINGGI = 'tinggi';
    case SEDANG = 'sedang';
    case RENDAH = 'rendah';

    public function label(): string
    {
        return match ($this) {
            self::TINGGI => 'Tinggi',
            self::SEDANG => 'Sedang',
            self::RENDAH => 'Rendah',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::TINGGI => 'bg-rose-50 text-rose-700 border-rose-200',
            self::SEDANG => 'bg-amber-50 text-amber-700 border-amber-200',
            self::RENDAH => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }
}

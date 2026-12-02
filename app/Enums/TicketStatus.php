<?php

namespace App\Enums;

enum TicketStatus: string
{
    case MENUNGGU = 'menunggu';
    case DIPROSES = 'diproses';
    case SELESAI = 'selesai';
    case DITOLAK = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::MENUNGGU => 'Menunggu',
            self::DIPROSES => 'Diproses',
            self::SELESAI => 'Selesai',
            self::DITOLAK => 'Ditolak',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::MENUNGGU => 'bg-amber-50 text-amber-700 border-amber-200',
            self::DIPROSES => 'bg-sky-50 text-sky-700 border-sky-200',
            self::SELESAI => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::DITOLAK => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::SELESAI, self::DITOLAK], true);
    }
}

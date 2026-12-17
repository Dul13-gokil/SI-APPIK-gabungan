<?php

namespace App\Domain\Complaints\Enums;

enum ComplaintStatus: string
{
    case SUBMITTED = 'SUBMITTED';
    case REJECTED = 'REJECTED';
    case CANCELLED = 'CANCELLED';
    case VERIFIED = 'VERIFIED';
    case DISPATCHED = 'DISPATCHED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case WAITING_VERIFICATION = 'WAITING_VERIFICATION';
    case REVISION_REQUIRED = 'REVISION_REQUIRED';
    case COMPLETED = 'COMPLETED';
    case CLOSED = 'CLOSED';
    case REFERRED = 'REFERRED';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Menunggu',
            self::REJECTED => 'Ditolak',
            self::CANCELLED => 'Dibatalkan',
            self::VERIFIED => 'Terverifikasi',
            self::DISPATCHED => 'Ditugaskan',
            self::IN_PROGRESS => 'Dikerjakan',
            self::WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::REVISION_REQUIRED => 'Perlu Revisi',
            self::COMPLETED => 'Selesai',
            self::CLOSED => 'Ditutup',
            self::REFERRED => 'Diteruskan ke Dinas Lain',
        };
    }
}

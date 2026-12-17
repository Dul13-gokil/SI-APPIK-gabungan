<?php

namespace App\Domain\Complaints\Services;

use App\Domain\Complaints\Enums\ComplaintStatus;
use App\Domain\Complaints\Exceptions\InvalidStatusTransitionException;

class ComplaintStateMachine
{
    /**
     * Peta transisi status yang sah sesuai SAP Bagian 10.
     *
     * @var array<string, array<string>>
     */
    protected static array $allowedTransitions = [
        'SUBMITTED' => ['VERIFIED', 'DISPATCHED', 'REJECTED', 'REFERRED', 'CANCELLED'],
        'VERIFIED' => ['DISPATCHED', 'IN_PROGRESS', 'REJECTED', 'REFERRED'],
        'DISPATCHED' => ['IN_PROGRESS', 'WAITING_VERIFICATION', 'REJECTED'],
        'IN_PROGRESS' => ['WAITING_VERIFICATION'],
        'WAITING_VERIFICATION' => ['COMPLETED', 'REVISION_REQUIRED'],
        'REVISION_REQUIRED' => ['IN_PROGRESS', 'WAITING_VERIFICATION'],
        'COMPLETED' => ['CLOSED'],
        'REJECTED' => ['SUBMITTED'],
        'REFERRED' => [],
        'CANCELLED' => [],
        'CLOSED' => [],
    ];

    /**
     * Periksa apakah transisi dari status asal ke status tujuan diizinkan.
     */
    public static function canTransition(string|ComplaintStatus $from, string|ComplaintStatus $to): bool
    {
        $fromKey = $from instanceof ComplaintStatus ? $from->value : $from;
        $toKey = $to instanceof ComplaintStatus ? $to->value : $to;

        if (!isset(self::$allowedTransitions[$fromKey])) {
            return false;
        }

        return in_array($toKey, self::$allowedTransitions[$fromKey], true);
    }

    /**
     * Validasi transisi dan lemparkan exception jika tidak valid.
     */
    public static function validateTransition(string|ComplaintStatus $from, string|ComplaintStatus $to): void
    {
        $fromKey = $from instanceof ComplaintStatus ? $from->value : $from;
        $toKey = $to instanceof ComplaintStatus ? $to->value : $to;

        if (!self::canTransition($fromKey, $toKey)) {
            throw InvalidStatusTransitionException::between($fromKey, $toKey);
        }
    }

    /**
     * Validasi penutupan administratif karena laporan duplikat digabung ke laporan induk.
     * Tidak memakai peta transisi biasa: penggabungan menutup laporan dari status mana pun
     * yang masih aktif, tetapi tidak boleh menimpa laporan yang sudah diarsipkan.
     */
    public static function validateMerge(string|ComplaintStatus $from): void
    {
        $fromKey = $from instanceof ComplaintStatus ? $from->value : $from;

        if (in_array($fromKey, [ComplaintStatus::CLOSED->value, ComplaintStatus::CANCELLED->value], true)) {
            throw new InvalidStatusTransitionException("Laporan berstatus {$fromKey} tidak dapat digabungkan karena sudah diarsipkan.");
        }
    }

    /**
     * Validasi penolakan resmi oleh Super Admin dari status non-arsip.
     */
    public static function validateAdminRejection(string|ComplaintStatus $from): void
    {
        $fromKey = $from instanceof ComplaintStatus ? $from->value : $from;

        if ($fromKey === ComplaintStatus::REJECTED->value) {
            throw new InvalidStatusTransitionException('Laporan sudah berada pada status ditolak.');
        }

        if ($fromKey === ComplaintStatus::CANCELLED->value) {
            throw new InvalidStatusTransitionException('Laporan yang sudah dibatalkan oleh pelapor tidak dapat ditolak.');
        }

        if ($fromKey === ComplaintStatus::CLOSED->value) {
            throw new InvalidStatusTransitionException('Laporan yang sudah ditutup permanen tidak dapat ditolak.');
        }

        // Laporan selesai sudah punya BAP & validasi akhir; menolaknya membalik riwayat.
        if ($fromKey === ComplaintStatus::COMPLETED->value) {
            throw new InvalidStatusTransitionException('Laporan yang sudah selesai tidak dapat ditolak.');
        }
    }
}

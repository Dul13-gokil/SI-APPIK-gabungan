<?php

namespace Tests\Unit;

use App\Domain\Complaints\Enums\ComplaintStatus;
use App\Domain\Complaints\Exceptions\InvalidStatusTransitionException;
use App\Domain\Complaints\Services\ComplaintStateMachine;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Mengunci peta transisi alur kerja. Jalankan: vendor/bin/phpunit
 */
class ComplaintStateMachineTest extends TestCase
{
    public function test_alur_bahagia_diizinkan(): void
    {
        $chain = ['SUBMITTED', 'VERIFIED', 'DISPATCHED', 'IN_PROGRESS', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'];

        for ($i = 0; $i < count($chain) - 1; $i++) {
            $this->assertTrue(
                ComplaintStateMachine::canTransition($chain[$i], $chain[$i + 1]),
                "Transisi {$chain[$i]} -> {$chain[$i + 1]} harus sah."
            );
        }
    }

    public function test_revisi_bolak_balik_diizinkan(): void
    {
        $this->assertTrue(ComplaintStateMachine::canTransition('WAITING_VERIFICATION', 'REVISION_REQUIRED'));
        $this->assertTrue(ComplaintStateMachine::canTransition('REVISION_REQUIRED', 'IN_PROGRESS'));
        $this->assertTrue(ComplaintStateMachine::canTransition('REVISION_REQUIRED', 'WAITING_VERIFICATION'));
    }

    public function test_status_yang_dihapus_tidak_dikenal_lagi(): void
    {
        $this->assertNull(ComplaintStatus::tryFrom('DRAFT'));
        $this->assertNull(ComplaintStatus::tryFrom('VERIFICATION'));
        $this->assertFalse(ComplaintStateMachine::canTransition('SUBMITTED', 'DRAFT'));
        $this->assertFalse(ComplaintStateMachine::canTransition('VERIFICATION', 'VERIFIED'));
        $this->assertFalse(ComplaintStateMachine::canTransition('DRAFT', 'SUBMITTED'));
    }

    public function test_status_akhir_tidak_bisa_keluar(): void
    {
        $this->assertFalse(ComplaintStateMachine::canTransition('CLOSED', 'COMPLETED'));
        $this->assertFalse(ComplaintStateMachine::canTransition('CLOSED', 'IN_PROGRESS'));
        $this->assertFalse(ComplaintStateMachine::canTransition('CANCELLED', 'SUBMITTED'));
    }

    public function test_petugas_tidak_bisa_melompati_validasi(): void
    {
        // Komplain yang masih antre tidak boleh langsung dikerjakan/ditutup.
        $this->assertFalse(ComplaintStateMachine::canTransition('SUBMITTED', 'COMPLETED'));
        $this->assertFalse(ComplaintStateMachine::canTransition('DISPATCHED', 'COMPLETED'));
        $this->assertFalse(ComplaintStateMachine::canTransition('IN_PROGRESS', 'COMPLETED'));
    }

    public function test_validate_transition_melempar_exception(): void
    {
        $this->expectException(InvalidStatusTransitionException::class);
        ComplaintStateMachine::validateTransition('COMPLETED', 'IN_PROGRESS');
    }

    public function test_merge_menolak_laporan_yang_sudah_diarsipkan(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ComplaintStateMachine::validateMerge('CLOSED');
    }

    public function test_merge_mengizinkan_laporan_aktif(): void
    {
        ComplaintStateMachine::validateMerge('VERIFIED');
        ComplaintStateMachine::validateMerge('DISPATCHED');
        $this->assertTrue(true);
    }

    public function test_admin_tidak_bisa_menolak_laporan_selesai(): void
    {
        foreach (['REJECTED', 'CANCELLED', 'CLOSED', 'COMPLETED'] as $status) {
            try {
                ComplaintStateMachine::validateAdminRejection($status);
                $this->fail("Penolakan untuk status {$status} seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_enum_mengenali_referred(): void
    {
        $this->assertSame(ComplaintStatus::REFERRED, ComplaintStatus::tryFrom('REFERRED'));
        $this->assertSame('Diteruskan ke Dinas Lain', ComplaintStatus::REFERRED->label());
    }
}
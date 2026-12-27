<?php

namespace Tests\Feature;

use App\Enums\AccessLevelEnum;
use App\Models\DatalinkAuthority;
use App\Models\RclMessage;
use App\Models\VatsimAccount;
use App\Services\ClxMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoveToProcessedEntryTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_entry_time_is_kept_when_request_is_moved_to_processed_list(): void
    {
        $pilot = VatsimAccount::create([
            'given_name' => 'Test',
            'surname' => 'Pilot',
            'rating_int' => 1,
            'access_level' => AccessLevelEnum::Pilot,
        ]);

        DatalinkAuthority::updateOrCreate(['id' => 'SYST'], [
            'name' => 'System',
            'prefix' => 'SYST',
            'auto_acknowledge_participant' => false,
            'valid_rcl_target' => false,
            'system' => true,
        ]);

        $rclMessage = RclMessage::create([
            'vatsim_account_id' => $pilot->id,
            'callsign' => 'DLH428',
            'destination' => 'KCLT',
            'flight_level' => '380',
            'max_flight_level' => '400',
            'mach' => '085',
            'random_routeing' => 'LIMRI 51/20 49/30 47/40 46/50 SUPRY',
            'entry_fix' => 'LIMRI',
            'entry_time' => '1357',
            'tmi' => '258',
            'request_time' => now(),
            'atc_rejected' => false,
            'is_concorde' => false,
        ]);

        (new ClxMessageService())->moveAutoAcknowledgedRclToProcessedList($rclMessage);

        $this->assertDatabaseHas('clx_messages', [
            'rcl_message_id' => $rclMessage->id,
            'cto_time' => '1357',
        ]);

        $this->getJson('/api/plugins')
            ->assertOk()
            ->assertJsonFragment([
                'callsign' => 'DLH428',
                'status' => 'CLEARED',
                'estimating_time' => '13:57',
            ]);
    }
}

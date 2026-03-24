<?php

use App\Models\CallLog;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    config(['voice-logger.source' => 'dummy']);
});

test('stats endpoint requires authentication', function (): void {
    $this->get(route('calls.stats'))
        ->assertRedirect(route('login'));
});

test('stats returns correct counts for selected drive', function (): void {
    $user = User::factory()->create();
    $drivePath = '/fake/drive';

    Carbon::setTestNow('2026-11-01 12:00:00');

    CallLog::create(['called_at' => '2026-11-01 08:00:00', 'number' => '081', 'name' => 'A', 'filename' => 'a.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => '2026-10-30 08:00:00', 'number' => '082', 'name' => 'B', 'filename' => 'b.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => '2026-11-01 09:00:00', 'number' => 'PRIVATE NUMBER', 'name' => 'ANONIM', 'filename' => 'c.WAV', 'drive_path' => $drivePath]);

    $response = $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('calls.stats'));

    $response->assertOk();
    $json = $response->json();

    expect($json['today'])->toBe(2);
    expect($json['private_count'])->toBe(1);
    expect($json)->toHaveKeys(['today', 'this_week', 'this_month', 'private_count', 'top_callers', 'volume_by_day']);

    Carbon::setTestNow();
});

test('stats top callers excludes private numbers', function (): void {
    $user = User::factory()->create();
    $drivePath = '/fake/drive';

    CallLog::create(['called_at' => now(), 'number' => 'PRIVATE NUMBER', 'name' => 'ANONIM', 'filename' => 'a.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => now(), 'number' => 'PRIVATE NUMBER', 'name' => 'ANONIM', 'filename' => 'b.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => now(), 'number' => '081111111111', 'name' => 'C', 'filename' => 'c.WAV', 'drive_path' => $drivePath]);

    $response = $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('calls.stats'));

    $topCallers = $response->json('top_callers');
    $numbers = array_column($topCallers, 'number');
    expect($numbers)->not->toContain('PRIVATE NUMBER');
});

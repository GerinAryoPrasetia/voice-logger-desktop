<?php

use App\Models\CallLog;
use App\Models\User;

beforeEach(function (): void {
    config(['voice-logger.source' => 'dummy']);
});

test('call log index requires authentication', function (): void {
    $this->get(route('calls.index'))
        ->assertRedirect(route('login'));
});

test('call log index returns paginated results for selected drive', function (): void {
    $user = User::factory()->create();
    $drivePath = '/fake/drive';

    CallLog::create(['called_at' => now(), 'number' => '081111111111', 'name' => 'A', 'filename' => 'a.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => now(), 'number' => '082222222222', 'name' => 'B', 'filename' => 'b.WAV', 'drive_path' => '/other/drive']);

    $response = $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('calls.index'));

    $response->assertOk();
    $data = $response->json('data');
    expect($data)->toHaveCount(1);
    expect($data[0]['number'])->toBe('081111111111');
});

test('call log index filters by number', function (): void {
    $user = User::factory()->create();
    $drivePath = '/fake/drive';

    CallLog::create(['called_at' => now(), 'number' => '081234567890', 'name' => 'A', 'filename' => 'a.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => now(), 'number' => '089999999999', 'name' => 'B', 'filename' => 'b.WAV', 'drive_path' => $drivePath]);

    $response = $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('calls.index', ['number' => '0812']));

    $data = $response->json('data');
    expect($data)->toHaveCount(1);
    expect($data[0]['number'])->toBe('081234567890');
});

test('call log index filters by date range', function (): void {
    $user = User::factory()->create();
    $drivePath = '/fake/drive';

    CallLog::create(['called_at' => '2026-10-25 10:00:00', 'number' => '081', 'name' => 'A', 'filename' => 'a.WAV', 'drive_path' => $drivePath]);
    CallLog::create(['called_at' => '2026-11-05 10:00:00', 'number' => '082', 'name' => 'B', 'filename' => 'b.WAV', 'drive_path' => $drivePath]);

    $response = $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('calls.index', ['date_from' => '2026-11-01', 'date_to' => '2026-11-30']));

    $data = $response->json('data');
    expect($data)->toHaveCount(1);
    expect($data[0]['number'])->toBe('082');
});

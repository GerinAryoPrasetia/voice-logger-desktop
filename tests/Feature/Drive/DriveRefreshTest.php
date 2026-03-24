<?php

use App\Models\CallLog;
use App\Models\User;

beforeEach(function (): void {
    config(['voice-logger.source' => 'dummy']);
    config(['voice-logger.dummy_path' => 'storage/app/dummy']);
});

test('refreshing re-imports csv and returns back with imported count', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path(config('voice-logger.dummy_path'));

    $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->post(route('drive.refresh'))
        ->assertRedirect();

    expect(CallLog::where('drive_path', $drivePath)->count())->toBeGreaterThan(0);
});

test('refreshing clears previous data before reimporting', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path(config('voice-logger.dummy_path'));

    CallLog::create([
        'called_at' => now(),
        'number' => '000',
        'name' => 'OLD',
        'filename' => 'old.WAV',
        'drive_path' => $drivePath,
    ]);

    $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->post(route('drive.refresh'));

    expect(CallLog::where('drive_path', $drivePath)->where('name', 'OLD')->count())->toBe(0);
});

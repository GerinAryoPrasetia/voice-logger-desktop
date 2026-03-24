<?php

use App\Models\User;

beforeEach(function (): void {
    config(['voice-logger.source' => 'dummy']);
    config(['voice-logger.dummy_path' => 'storage/app/dummy']);
});

test('recording stream requires authentication', function (): void {
    $this->get(route('recordings.stream', ['filename' => 'test.WAV']))
        ->assertRedirect(route('login'));
});

test('recording stream rejects invalid filename', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path(config('voice-logger.dummy_path'));

    $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('recordings.stream', ['filename' => 'bad file name!.wav']))
        ->assertStatus(422);
});

test('recording stream returns 404 when file does not exist', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path(config('voice-logger.dummy_path'));

    $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('recordings.stream', ['filename' => 'nonexistent.WAV']))
        ->assertNotFound();
});

test('recording stream serves existing wav file', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path(config('voice-logger.dummy_path'));

    $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('recordings.stream', ['filename' => '20261025_143000_081234567890.WAV']))
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/wav');
});

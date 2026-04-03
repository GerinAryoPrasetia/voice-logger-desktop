<?php

use App\Models\CallLog;
use App\Models\User;
use App\Services\DriveService;
use Inertia\Middleware;

beforeEach(function (): void {
    config(['voice-logger.source' => 'dummy']);
    config(['voice-logger.dummy_path' => 'storage/app/dummy']);
});

test('guests are redirected to login when visiting drive select', function (): void {
    $this->get(route('drive.select'))
        ->assertRedirect(route('login'));
});

test('authenticated users reach the drive selection page', function (): void {
    $user = User::factory()->create();

    // Inertia XHR request — returns JSON without rendering Blade/Vite
    $version = app(Middleware::class)->version(request());

    $response = $this->actingAs($user)
        ->call('GET', route('drive.select'), [], [], [], [
            'HTTP_X_INERTIA' => 'true',
            'HTTP_X_INERTIA_VERSION' => $version,
        ]);

    $response->assertOk()
        ->assertJson(['component' => 'drive/select'])
        ->assertJsonStructure(['props' => ['drives']]);
});

test('authenticated users are redirected to drive select when no drive chosen', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('drive.select'));
});

test('selecting a valid drive imports csv and redirects to dashboard', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path(config('voice-logger.dummy_path'));

    $this->actingAs($user)
        ->post(route('drive.store'), ['path' => $drivePath])
        ->assertRedirect(route('dashboard'));

    expect(CallLog::where('drive_path', $drivePath)->count())->toBeGreaterThan(0);
    expect(session('selected_drive_path'))->toBe($drivePath);
});

test('selecting an invalid drive path is rejected', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('drive.store'), ['path' => '/nonexistent/path'])
        ->assertSessionHasErrors('path');
});

it('detects drives on windows by scanning C-Z for log_panggilan.csv', function (): void {
    config(['voice-logger.source' => 'disk']);

    $service = new DriveService;
    $drives = $service->getAvailableDrives();

    // On Windows, each drive must have label "Drive X:" and a valid path
    foreach ($drives as $drive) {
        expect($drive)->toHaveKeys(['label', 'path']);
        expect($drive['label'])->toMatch('/^Drive [A-Z]:$/');
        expect($drive['path'])->toEndWith(':\\');
    }
})->skip(PHP_OS_FAMILY !== 'Windows', 'Windows-only test');

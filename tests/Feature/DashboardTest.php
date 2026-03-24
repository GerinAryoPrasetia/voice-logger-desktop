<?php

use App\Models\User;

test('guests are redirected to the login page', function (): void {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('authenticated users without a drive are redirected to drive select', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('drive.select'));
});

test('authenticated users with a drive selected can visit the dashboard', function (): void {
    $user = User::factory()->create();
    $drivePath = base_path('storage/app/dummy');

    $this->actingAs($user)
        ->withSession(['selected_drive_path' => $drivePath])
        ->get(route('dashboard'))
        ->assertOk();
});

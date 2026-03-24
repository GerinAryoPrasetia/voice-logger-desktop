<?php

namespace App\Http\Controllers;

use App\Services\DriveService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private DriveService $driveService) {}

    public function index(Request $request): Response
    {
        $drivePath = $request->session()->get('selected_drive_path');

        $availableDrives = $this->driveService->getAvailableDrives();
        $matchedDrive = collect($availableDrives)->firstWhere('path', $drivePath);

        return Inertia::render('dashboard', [
            'selected_drive' => $matchedDrive ? [
                'path' => $matchedDrive['path'],
                'label' => $matchedDrive['label'],
            ] : null,
        ]);
    }
}

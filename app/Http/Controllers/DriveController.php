<?php

namespace App\Http\Controllers;

use App\Services\CsvImportService;
use App\Services\DriveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriveController extends Controller
{
    public function __construct(
        private DriveService $driveService,
        private CsvImportService $csvImportService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('drive/select', [
            'drives' => $this->driveService->getAvailableDrives(),
            'source' => config('voice-logger.source'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $availablePaths = array_column($this->driveService->getAvailableDrives(), 'path');

        $request->validate([
            'path' => ['required', 'string', 'in:'.implode(',', $availablePaths)],
        ]);

        $this->csvImportService->import($request->string('path')->toString());

        $request->session()->put('selected_drive_path', $request->string('path')->toString());

        return redirect()->route('dashboard');
    }

    public function refresh(Request $request): RedirectResponse
    {
        $drivePath = $request->session()->get('selected_drive_path');

        if ($drivePath) {
            $importedCount = $this->csvImportService->import($drivePath);

            return back()->with('imported_count', $importedCount);
        }

        return back();
    }
}

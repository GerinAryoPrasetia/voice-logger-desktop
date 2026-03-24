<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecordingController extends Controller
{
    public function stream(Request $request, string $filename): BinaryFileResponse
    {
        if (! preg_match('/^[A-Za-z0-9_\-]+\.WAV$/i', $filename)) {
            abort(422, 'Invalid filename.');
        }

        $drivePath = $request->session()->get('selected_drive_path');
        $filePath = $drivePath.'/'.$filename;

        if (! file_exists($filePath)) {
            abort(404);
        }

        return response()->file($filePath, ['Content-Type' => 'audio/wav']);
    }
}

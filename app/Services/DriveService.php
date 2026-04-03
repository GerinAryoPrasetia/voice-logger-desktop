<?php

namespace App\Services;

use Illuminate\Http\Request;

class DriveService
{
    /**
     * @return array<int, array{label: string, path: string}>
     */
    public function getAvailableDrives(): array
    {
        if (config('voice-logger.source') === 'dummy') {
            return [
                [
                    'label' => 'Dummy Data',
                    'path' => base_path(config('voice-logger.dummy_path')),
                ],
            ];
        }

        $drives = [];

        if (PHP_OS_FAMILY === 'Windows') {
            foreach (range('C', 'Z') as $letter) {
                $path = $letter.':\\';
                if (is_dir($path) && file_exists($path.'log_panggilan.csv')) {
                    $drives[] = ['label' => "Drive {$letter}:", 'path' => $path];
                }
            }

            return $drives;
        }

        $searchPaths = ['/media', '/mnt', '/run/media'];

        foreach ($searchPaths as $basePath) {
            if (! is_dir($basePath)) {
                continue;
            }

            $entries = scandir($basePath);

            if ($entries === false) {
                continue;
            }

            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                $fullPath = $basePath.'/'.$entry;

                if (is_dir($fullPath)) {
                    $drives[] = [
                        'label' => $entry,
                        'path' => $fullPath,
                    ];
                }
            }
        }

        return $drives;
    }

    public function getActivePath(Request $request): ?string
    {
        return $request->session()->get('selected_drive_path');
    }
}

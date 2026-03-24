<?php

namespace App\Services;

use App\Models\CallLog;

class CsvImportService
{
    public function import(string $drivePath): int
    {
        CallLog::query()->where('drive_path', $drivePath)->delete();

        $csvPath = $drivePath.'/log_panggilan.csv';

        if (! file_exists($csvPath)) {
            return 0;
        }

        $handle = fopen($csvPath, 'r');

        if ($handle === false) {
            return 0;
        }

        $rows = [];
        $count = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 5) {
                continue;
            }

            [$date, $time, $number, $name, $filename] = $row;

            $calledAt = trim($date).' '.trim($time);

            $rows[] = [
                'called_at' => $calledAt,
                'number' => trim($number),
                'name' => trim($name),
                'filename' => trim($filename),
                'drive_path' => $drivePath,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $count++;

            if (count($rows) >= 500) {
                CallLog::insert($rows);
                $rows = [];
            }
        }

        fclose($handle);

        if (! empty($rows)) {
            CallLog::insert($rows);
        }

        return $count;
    }
}

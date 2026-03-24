<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CallLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $drivePath = $request->session()->get('selected_drive_path');

        $query = CallLog::query()->where('drive_path', $drivePath);

        if ($request->filled('date_from')) {
            $query->where('called_at', '>=', Carbon::parse($request->string('date_from')->toString())->startOfDay());
        }

        if ($request->filled('date_to')) {
            $query->where('called_at', '<=', Carbon::parse($request->string('date_to')->toString())->endOfDay());
        }

        if ($request->filled('number')) {
            $query->where('number', 'LIKE', '%'.$request->string('number')->toString().'%');
        }

        $calls = $query->orderBy('called_at', 'desc')->paginate(15);

        return response()->json($calls);
    }

    public function stats(Request $request): JsonResponse
    {
        $drivePath = $request->session()->get('selected_drive_path');

        $today = CallLog::query()
            ->where('drive_path', $drivePath)
            ->where('called_at', '>=', Carbon::today())
            ->count();

        $thisWeek = CallLog::query()
            ->where('drive_path', $drivePath)
            ->where('called_at', '>=', Carbon::now()->startOfWeek())
            ->count();

        $thisMonth = CallLog::query()
            ->where('drive_path', $drivePath)
            ->where('called_at', '>=', Carbon::now()->startOfMonth())
            ->count();

        $privateCount = CallLog::query()
            ->where('drive_path', $drivePath)
            ->where('number', 'PRIVATE NUMBER')
            ->count();

        $topCallers = CallLog::query()
            ->where('drive_path', $drivePath)
            ->where('number', '!=', 'PRIVATE NUMBER')
            ->selectRaw('number, name, COUNT(*) as call_count')
            ->groupBy('number', 'name')
            ->orderByDesc('call_count')
            ->limit(5)
            ->get();

        $volumeByDay = CallLog::query()
            ->where('drive_path', $drivePath)
            ->where('called_at', '>=', Carbon::now()->subDays(6)->startOfDay())
            ->selectRaw("DATE(called_at) as date, COUNT(*) as count")
            ->groupByRaw('DATE(called_at)')
            ->orderBy('date')
            ->get();

        return response()->json([
            'today' => $today,
            'this_week' => $thisWeek,
            'this_month' => $thisMonth,
            'private_count' => $privateCount,
            'top_callers' => $topCallers,
            'volume_by_day' => $volumeByDay,
        ]);
    }
}

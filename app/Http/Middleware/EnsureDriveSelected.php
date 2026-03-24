<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDriveSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('selected_drive_path')) {
            return redirect()->route('drive.select');
        }

        return $next($request);
    }
}

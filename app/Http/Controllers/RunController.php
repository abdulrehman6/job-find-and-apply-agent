<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RunLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class RunController extends Controller
{
    public function index(): View
    {
        return view('runs.index', [
            'runs' => RunLog::query()->latest('id')->paginate(20),
        ]);
    }

    public function store(): RedirectResponse
    {
        Artisan::call('jobpilot:run', ['--once' => true]);
        $output = trim(Artisan::output());

        return back()->with('status', $output !== '' ? $output : 'Run started. The scheduler continues the next batch every minute.');
    }
}

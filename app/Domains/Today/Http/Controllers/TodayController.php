<?php

namespace App\Domains\Today\Http\Controllers;

use App\Domains\Tasks\Models\Task;
use App\Domains\Today\Queries\BuildTodayDashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, BuildTodayDashboard $buildTodayDashboard): Response
    {
        return Inertia::render('dashboard', [
            ...$buildTodayDashboard->handle($request->user(), $this->household($request)),
            'canManageTasks' => $request->user()->can('create', Task::class),
        ]);
    }
}

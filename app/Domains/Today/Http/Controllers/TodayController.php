<?php

namespace App\Domains\Today\Http\Controllers;

use App\Domains\Intelligence\Support\AiSettings;
use App\Domains\Tasks\Models\Task;
use App\Domains\Today\Queries\BuildTodayDashboard;
use App\Domains\Weather\Queries\HouseholdWeather;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, BuildTodayDashboard $buildTodayDashboard, AiSettings $aiSettings, HouseholdWeather $householdWeather): Response
    {
        $household = $this->household($request);

        return Inertia::render('dashboard', [
            ...$buildTodayDashboard->handle($request->user(), $household),
            'hasWeatherLocation' => $household->weather_place !== null,
            'weather' => Inertia::defer(fn (): ?array => $householdWeather->handle($household, $request->user()->displayTimezone())),
            'canManageTasks' => $request->user()->can('create', Task::class),
            'aiEnabled' => $aiSettings->enabledFor($request->user()),
        ]);
    }
}

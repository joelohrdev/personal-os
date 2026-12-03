<?php

namespace App\Domains\Intelligence\Http\Controllers;

use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Intelligence\Actions\GenerateBriefing;
use App\Domains\Intelligence\Actions\ProposeInboxSplit;
use App\Domains\Intelligence\Enums\BriefingKind;
use App\Domains\Intelligence\Exceptions\AiUnavailable;
use App\Domains\Intelligence\Support\AiSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BriefingController extends Controller
{
    public function show(Request $request, BriefingKind $kind, GenerateBriefing $generateBriefing, AiSettings $settings): Response
    {
        $household = $this->household($request);
        $user = $request->user();

        return Inertia::render('briefings/show', [
            'kind' => $kind->value,
            'kinds' => array_map(fn (BriefingKind $kind): array => ['value' => $kind->value, 'label' => $kind->label()], BriefingKind::cases()),
            'enabled' => $settings->enabledFor($user),
            'briefing' => Inertia::defer(function () use ($household, $user, $kind, $generateBriefing, $request): array {
                try {
                    return ['ok' => true, ...$generateBriefing->handle($household, $user, $kind, $request->boolean('fresh'))];
                } catch (AiUnavailable $exception) {
                    return ['ok' => false, 'error' => $exception->getMessage()];
                }
            }),
        ]);
    }

    public function suggestSplit(Request $request, InboxItem $item, ProposeInboxSplit $proposeInboxSplit): JsonResponse
    {
        Gate::authorize('update', $item);

        try {
            return response()->json(['tasks' => $proposeInboxSplit->handle($item, $request->user())]);
        } catch (AiUnavailable $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }
}

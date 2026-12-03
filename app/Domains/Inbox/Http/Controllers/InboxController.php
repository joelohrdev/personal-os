<?php

namespace App\Domains\Inbox\Http\Controllers;

use App\Domains\Inbox\Actions\CaptureInboxItem;
use App\Domains\Inbox\Actions\ProcessInboxItem;
use App\Domains\Inbox\Actions\SplitInboxItem;
use App\Domains\Inbox\Http\Requests\CaptureInboxItemRequest;
use App\Domains\Inbox\Http\Requests\ProcessInboxItemRequest;
use App\Domains\Inbox\Http\Requests\SplitInboxItemRequest;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Support\AiSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function index(Request $request, AiSettings $aiSettings): Response
    {
        $household = $this->household($request);

        return Inertia::render('inbox/index', [
            'items' => InboxItem::query()->forHousehold($household)
                ->whereNull('processed_at')
                ->oldest()->oldest('id')
                ->paginate(50),
            'processed' => InboxItem::query()->forHousehold($household)
                ->whereNotNull('processed_at')
                ->latest('processed_at')->latest('id')
                ->limit(10)
                ->get(),
            'canManage' => $request->user()->can('create', InboxItem::class),
            'canSuggest' => $aiSettings->enabledFor($request->user()) && $aiSettings->shares($request->user(), AiCategory::Inbox),
        ]);
    }

    public function store(CaptureInboxItemRequest $request, CaptureInboxItem $captureInboxItem): RedirectResponse
    {
        Gate::authorize('create', InboxItem::class);

        $captureInboxItem->handle($request->household(), $request->user(), $request->validated('raw_text'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Captured to inbox.')]);

        return back();
    }

    public function process(ProcessInboxItemRequest $request, InboxItem $item, ProcessInboxItem $processInboxItem): RedirectResponse
    {
        Gate::authorize('update', $item);

        $processInboxItem->handle($item, $request->user(), $request->resolution(), $request->safe()->except('resolution'));

        return back();
    }

    public function split(SplitInboxItemRequest $request, InboxItem $item, SplitInboxItem $splitInboxItem): RedirectResponse
    {
        Gate::authorize('update', $item);

        $tasks = $request->tasks();
        $splitInboxItem->handle($item, $request->user(), $tasks);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{1} Added 1 task.|[2,*] Added :count tasks.', count($tasks))]);

        return back();
    }
}

<?php

namespace App\Domains\Intelligence\Http\Controllers;

use App\Domains\Intelligence\Actions\ExecuteProposal;
use App\Domains\Intelligence\Actions\ProposeChanges;
use App\Domains\Intelligence\Enums\ProposalStatus;
use App\Domains\Intelligence\Exceptions\AiUnavailable;
use App\Domains\Intelligence\Http\Requests\ProposeChangesRequest;
use App\Domains\Intelligence\Models\AiProposal;
use App\Domains\Intelligence\Support\AiSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssistantController extends Controller
{
    public function index(Request $request, AiSettings $settings): Response
    {
        $user = $request->user();
        $proposals = AiProposal::query()->forHousehold($this->household($request))->whereBelongsTo($user);
        $present = fn (AiProposal $proposal): array => [
            'id' => $proposal->id,
            'kind' => $proposal->kind->value,
            'summary' => $proposal->summary,
            'status' => $proposal->status->value,
            'expired' => $proposal->status === ProposalStatus::Pending && $proposal->isExpired(),
            'error' => $proposal->error,
            'created_at' => $proposal->created_at?->toIso8601String(),
            'decided_at' => $proposal->decided_at?->toIso8601String(),
        ];

        return Inertia::render('assistant/index', [
            'enabled' => $settings->enabledFor($user),
            'pending' => (clone $proposals)->where('status', ProposalStatus::Pending)->oldest('id')->get()->map($present),
            'history' => (clone $proposals)->where('status', '!=', ProposalStatus::Pending)->latest('decided_at')->latest('id')->limit(20)->get()->map($present),
        ]);
    }

    public function store(ProposeChangesRequest $request, ProposeChanges $proposeChanges): RedirectResponse
    {
        try {
            $proposals = $proposeChanges->handle($request->household(), $request->user(), $request->string('request')->toString());
        } catch (AiUnavailable $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $proposals === []
            ? __('No changes to suggest.')
            : trans_choice('{1} 1 suggestion waiting for your approval.|[2,*] :count suggestions waiting for your approval.', count($proposals))]);

        return back();
    }

    public function approve(Request $request, AiProposal $proposal, ExecuteProposal $executeProposal): RedirectResponse
    {
        $proposal = $executeProposal->approve($proposal, $request->user());

        Inertia::flash('toast', match ($proposal->status) {
            ProposalStatus::Executed => ['type' => 'success', 'message' => __('Done.')],
            ProposalStatus::Expired => ['type' => 'warning', 'message' => __('This suggestion expired. Ask again for a fresh one.')],
            default => ['type' => 'error', 'message' => $proposal->error ?? __('This change is no longer possible.')],
        });

        return back();
    }

    public function reject(Request $request, AiProposal $proposal, ExecuteProposal $executeProposal): RedirectResponse
    {
        $executeProposal->reject($proposal, $request->user());

        return back();
    }
}

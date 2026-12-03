<?php

namespace App\Domains\Family\Http\Controllers;

use App\Domains\Family\Enums\Relationship;
use App\Domains\Family\Http\Requests\FamilyMemberRequest;
use App\Domains\Family\Models\FamilyMember;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FamilyMemberController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('family/index', [
            'members' => FamilyMember::query()
                ->forHousehold($this->household($request))
                ->orderBy('name')
                ->get(),
            'relationships' => array_column(Relationship::cases(), 'value'),
            'canManage' => $request->user()->can('create', FamilyMember::class),
        ]);
    }

    public function store(FamilyMemberRequest $request): RedirectResponse
    {
        Gate::authorize('create', FamilyMember::class);

        $member = new FamilyMember($request->validated());
        $member->household()->associate($request->household())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile added.')]);

        return to_route('family.index');
    }

    public function show(Request $request, FamilyMember $member): Response
    {
        Gate::authorize('view', $member);

        return Inertia::render('family/show', [
            'member' => $member,
            'relationships' => array_column(Relationship::cases(), 'value'),
            'canManage' => $request->user()->can('update', $member),
        ]);
    }

    public function update(FamilyMemberRequest $request, FamilyMember $member): RedirectResponse
    {
        Gate::authorize('update', $member);

        $member->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile saved.')]);

        return to_route('family.show', $member);
    }

    public function destroy(FamilyMember $member): RedirectResponse
    {
        Gate::authorize('delete', $member);

        $member->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile deleted.')]);

        return to_route('family.index');
    }
}

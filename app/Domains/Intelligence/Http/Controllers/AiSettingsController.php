<?php

namespace App\Domains\Intelligence\Http\Controllers;

use App\Domains\Identity\Actions\RecordAuditEvent;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Http\Requests\AiSettingsRequest;
use App\Domains\Intelligence\Support\AiSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function edit(Request $request, AiSettings $settings): Response
    {
        $user = $request->user();

        return Inertia::render('settings/ai', [
            'available' => $settings->available(),
            'enabled' => ($user->preferences['ai']['enabled'] ?? false) === true,
            'share' => array_map(fn (AiCategory $category): string => $category->value, $settings->sharedCategories($user)),
            'categories' => array_map(fn (AiCategory $category): array => [
                'value' => $category->value,
                'sensitive' => $category->isSensitive(),
            ], AiCategory::cases()),
        ]);
    }

    public function update(AiSettingsRequest $request, AiSettings $settings, RecordAuditEvent $audit): RedirectResponse
    {
        $categories = $request->categories();
        $settings->update($request->user(), $request->boolean('enabled'), $categories);
        $audit->handle($this->household($request), AuditAction::AiSettingsUpdated, $request->user(), $this->household($request), array_map(fn (AiCategory $category): string => $category->value, $categories));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('AI settings saved.')]);

        return back();
    }
}

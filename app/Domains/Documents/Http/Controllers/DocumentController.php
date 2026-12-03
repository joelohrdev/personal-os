<?php

namespace App\Domains\Documents\Http\Controllers;

use App\Domains\Documents\Actions\ScheduleDocumentReminders;
use App\Domains\Documents\Actions\StoreDocument;
use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Http\Requests\DocumentRequest;
use App\Domains\Documents\Models\Document;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Household\Models\Asset;
use App\Domains\Identity\Models\Household;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public const int EXPIRING_DAYS = 60;

    public const array LIST_COLUMNS = ['id', 'asset_id', 'family_member_id', 'title', 'category', 'is_private', 'expires_on', 'original_name', 'mime_type', 'size', 'created_at'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $household = $this->household($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', Rule::enum(DocumentCategory::class)],
            'expiring' => ['nullable', 'boolean'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $category = (string) ($filters['category'] ?? '');
        $expiringBy = CarbonImmutable::parse($user->localDate())->addDays(self::EXPIRING_DAYS)->toDateString();

        return Inertia::render('documents/index', [
            'today' => $user->localDate(),
            'filters' => ['search' => $search, 'category' => $category, 'expiring' => (bool) ($filters['expiring'] ?? false)],
            'documents' => $this->visible($household, $user)
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('original_name', 'like', '%'.addcslashes($search, '%_\\').'%')))
                ->when($category !== '', fn (Builder $query) => $query->where('category', $category))
                ->when($filters['expiring'] ?? false, fn (Builder $query) => $query->whereNotNull('expires_on')->where('expires_on', '<=', $expiringBy))
                ->with('asset:id,name', 'familyMember:id,name')
                ->orderByRaw('expires_on is null')->orderBy('expires_on')->latest('id')
                ->paginate(30, self::LIST_COLUMNS)
                ->withQueryString(),
            'expiringCount' => $this->visible($household, $user)->whereNotNull('expires_on')->where('expires_on', '<=', $expiringBy)->count(),
            ...$this->options($household),
            'canManage' => $user->can('create', Document::class),
        ]);
    }

    public function store(DocumentRequest $request, StoreDocument $storeDocument): RedirectResponse
    {
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $storeDocument->handle($request->household(), $request->user(), $file, $request->details());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document saved.')]);

        return back();
    }

    public function show(Request $request, Document $document): Response
    {
        Gate::authorize('view', $document);

        return Inertia::render('documents/show', [
            'document' => $document->load('asset:id,name', 'familyMember:id,name'),
            ...$this->options($this->household($request)),
            'canManage' => $request->user()->can('update', $document),
        ]);
    }

    public function update(DocumentRequest $request, Document $document, ScheduleDocumentReminders $reminders): RedirectResponse
    {
        $document->update($request->details());
        $reminders->handle($document);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    /**
     * Always a download, never rendered inline, so an uploaded file cannot run in the app's origin.
     */
    public function download(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return Storage::disk(Document::DISK)->download($document->path, $document->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Document $document, ScheduleDocumentReminders $reminders): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $reminders->cancelPending($document);
        Storage::disk(Document::DISK)->delete($document->path);
        $document->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document deleted.')]);

        return back();
    }

    /**
     * @return Builder<Document>
     */
    public static function visibleQuery(Household $household, User $user): Builder
    {
        return Document::query()->forHousehold($household)->visible($user->can('create', Document::class));
    }

    /**
     * @return Builder<Document>
     */
    private function visible(Household $household, User $user): Builder
    {
        return self::visibleQuery($household, $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function options(Household $household): array
    {
        return [
            'categories' => array_column(DocumentCategory::cases(), 'value'),
            'assets' => Asset::query()->forHousehold($household)->whereNull('archived_at')->orderBy('name')->get(['id', 'name']),
            'members' => FamilyMember::query()->forHousehold($household)->orderBy('name')->get(['id', 'name']),
        ];
    }
}

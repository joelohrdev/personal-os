<?php

namespace App\Domains\Documents\Actions;

use App\Domains\Documents\Models\Document;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreDocument
{
    public function __construct(private ScheduleDocumentReminders $reminders) {}

    /**
     * Keep the file under a random name on the private disk. The original name is only used for downloads.
     *
     * @param  array<string, mixed>  $details
     */
    public function handle(Household $household, User $uploader, UploadedFile $file, array $details): Document
    {
        $path = $file->storeAs(
            "households/{$household->id}/documents",
            Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension()),
            Document::DISK,
        );

        try {
            $document = DB::transaction(function () use ($household, $uploader, $file, $details, $path): Document {
                $document = new Document($details);
                $document->household()->associate($household);
                $document->forceFill([
                    'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
                    'path' => $path,
                    'mime_type' => (string) $file->getMimeType(),
                    'size' => (int) $file->getSize(),
                    'uploaded_by' => $uploader->id,
                ])->save();

                return $document;
            });
        } catch (\Throwable $exception) {
            Storage::disk(Document::DISK)->delete((string) $path);

            throw $exception;
        }

        $this->reminders->handle($document);

        return $document;
    }
}

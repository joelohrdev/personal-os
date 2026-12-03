<?php

namespace App\Domains\Privacy\Actions;

use App\Domains\Calendar\Actions\ExportCalendarToIcs;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Documents\Models\Document;
use App\Domains\Identity\Actions\RecordAuditEvent;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Models\Household;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Journal\Models\LearningItem;
use App\Domains\Privacy\Support\ExportDatasets;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Build a ZIP of everything the user may take out: JSON of every record, a CSV per table,
 * journal and learning notes as Markdown, calendars as iCalendar and the document files.
 */
class BuildDataExport
{
    public function __construct(
        private ExportDatasets $datasets,
        private ExportCalendarToIcs $exportCalendar,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @return string the path of a temporary ZIP file; the caller deletes it
     */
    public function handle(Household $household, User $user): string
    {
        $path = tempnam(sys_get_temp_dir(), 'export');
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the export file.');
        }

        $records = [];

        foreach ($this->datasets->for($household, $user) as $name => $query) {
            $rows = array_values($query->orderBy($query->getModel()->getQualifiedKeyName())->get()
                ->map(fn (Model $model): array => $model->toArray())
                ->all());
            $records[$name] = $rows;

            if ($rows !== []) {
                $zip->addFromString("csv/{$name}.csv", $this->csv($rows));
            }
        }

        $zip->addFromString('data.json', (string) json_encode([
            'exported_at' => now()->toIso8601String(),
            'user' => $user->only('id', 'name', 'email', 'timezone'),
            'household' => $household->only('id', 'name'),
            'records' => $records,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $this->addNotes($zip, $household, $user);
        $this->addCalendars($zip, $household);
        $this->addDocuments($zip, array_column($records['documents'] ?? [], 'id'));
        $zip->addFromString('README.md', $this->readme());
        $zip->close();

        $this->recordAuditEvent->handle($household, AuditAction::DataExported, $user, $household);

        return $path;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function csv(array $rows): string
    {
        $columns = array_keys(array_merge(...$rows));
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new RuntimeException('Could not write CSV.');
        }

        fputcsv($handle, $columns, escape: '');

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (string $column): string => $this->cell($row[$column] ?? null), $columns), escape: '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * One CSV cell. Values that a spreadsheet would run as a formula are prefixed with a quote.
     */
    private function cell(mixed $value): string
    {
        $text = match (true) {
            $value === null => '',
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        };

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 && ! is_numeric($text) ? "'".$text : $text;
    }

    private function addNotes(ZipArchive $zip, Household $household, User $user): void
    {
        JournalEntry::query()->forHousehold($household)->whereBelongsTo($user)->orderBy('local_date')->orderBy('id')
            ->each(function (JournalEntry $entry) use ($zip): void {
                $title = $entry->title ?: $entry->kind->value;
                $zip->addFromString(
                    sprintf('journal/%s-%d-%s.md', $entry->local_date->toDateString(), $entry->id, Str::slug($title) ?: 'entry'),
                    $this->markdown($title, [$entry->local_date->toDateString(), ...$entry->tags], $entry->body),
                );
            });

        LearningItem::query()->forHousehold($household)->whereBelongsTo($user)->orderBy('id')
            ->each(function (LearningItem $item) use ($zip): void {
                $zip->addFromString(
                    sprintf('learning/%d-%s.md', $item->id, Str::slug($item->title) ?: 'note'),
                    $this->markdown($item->title, [$item->kind->value, $item->status->value, ...$item->tags, ...($item->url ? [$item->url] : [])], (string) $item->body),
                );
            });
    }

    /**
     * @param  list<string>  $meta
     */
    private function markdown(string $title, array $meta, string $body): string
    {
        return "# {$title}\n\n_".implode(' · ', $meta)."_\n\n".trim($body)."\n";
    }

    private function addCalendars(ZipArchive $zip, Household $household): void
    {
        Calendar::query()->forHousehold($household)->orderBy('id')->each(function (Calendar $calendar) use ($zip): void {
            $zip->addFromString(sprintf('calendars/%d-%s.ics', $calendar->id, Str::slug($calendar->name) ?: 'calendar'), $this->exportCalendar->handle($calendar));
        });
    }

    /**
     * @param  array<int, mixed>  $ids  documents already checked as visible to the exporter
     */
    private function addDocuments(ZipArchive $zip, array $ids): void
    {
        $disk = Storage::disk(Document::DISK);

        foreach (Document::query()->whereKey($ids)->get() as $document) {
            if ($disk->exists($document->path)) {
                $name = Str::of($document->original_name)->replaceMatches('/[^A-Za-z0-9._-]+/', '-')->limit(120, '')->toString();
                $zip->addFromString("documents/{$document->id}-{$name}", (string) $disk->get($document->path));
            }
        }
    }

    private function readme(): string
    {
        return <<<'MD'
        # Personal OS export

        - `data.json`: every record you can see, grouped by table.
        - `csv/`: the same records, one CSV per table.
        - `journal/` and `learning/`: your notes as Markdown.
        - `calendars/`: each household calendar as an iCalendar (.ics) file.
        - `documents/`: the files you can see.

        Only your own private records are included. Other household members' journals,
        reviews, habits and reminders are not, and neither are documents marked private
        unless you own the household.
        MD;
    }
}

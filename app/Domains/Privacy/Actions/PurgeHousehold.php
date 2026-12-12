<?php

namespace App\Domains\Privacy\Actions;

use App\Domains\Documents\Models\Document;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Permanently remove a household: every record that carries its ID, the uploaded files, and
 * the accounts of members who belong to no other household. Runs only after the grace period.
 */
class PurgeHousehold
{
    /**
     * Tables holding household records, in an order that respects restricting foreign keys.
     * Child tables without a household_id go with their parents through cascading keys.
     *
     * @var list<string>
     */
    public const array TABLES = [
        'ai_proposals',
        'household_invitations',
        'reminders',
        'tasks',
        'inbox_items',
        'tags',
        'maintenance_items',
        'assets',
        'documents',
        'calendar_events',
        'dinners',
        'calendar_subscriptions',
        'calendars',
        'shopping_lists',
        'shopping_category_choices',
        'chore_plans',
        'chore_rules',
        'rooms',
        'bills',
        'savings_goals',
        'journal_entries',
        'learning_items',
        'habits',
        'books',
        'projects',
        'goals',
        'life_areas',
        'important_dates',
        'gift_ideas',
        'family_contacts',
        'family_members',
        'audit_logs',
    ];

    public function handle(Household $household): void
    {
        $paths = Document::query()->forHousehold($household)->pluck('path')->all();
        $memberIds = $household->memberships()->pluck('user_id')->all();

        DB::transaction(function () use ($household, $memberIds): void {
            $taskIds = DB::table('tasks')->where('household_id', $household->id)->select('id');

            DB::table('task_completions')->whereIn('task_id', $taskIds)->delete();
            DB::table('tasks')->where('household_id', $household->id)->update(['parent_id' => null]);

            DB::table('daily_priorities')->whereIn('task_id', $taskIds)->delete();

            foreach (self::TABLES as $table) {
                DB::table($table)->where('household_id', $household->id)->delete();
            }

            $household->memberships()->delete();
            $household->delete();

            User::query()->whereIn('id', $memberIds)->whereDoesntHave('householdMemberships')->each(fn (User $user) => $user->delete());
        });

        Storage::disk(Document::DISK)->delete($paths);
        Storage::disk(Document::DISK)->deleteDirectory('households/'.$household->id);
    }

    /**
     * Purge every household whose grace period has ended.
     */
    public function handleDue(): int
    {
        $due = Household::query()->whereNotNull('deletion_scheduled_for')->where('deletion_scheduled_for', '<=', now())->get();
        $due->each(fn (Household $household) => $this->handle($household));

        return $due->count();
    }
}

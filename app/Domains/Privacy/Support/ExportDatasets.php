<?php

namespace App\Domains\Privacy\Support;

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\Dinner;
use App\Domains\Calendar\Models\EventException;
use App\Domains\Chores\Models\ChorePlan;
use App\Domains\Chores\Models\ChorePlanItem;
use App\Domains\Chores\Models\ChoreRule;
use App\Domains\Chores\Models\Room;
use App\Domains\Documents\Http\Controllers\DocumentController;
use App\Domains\Family\Models\FamilyContact;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\GiftIdea;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Finance\Models\Bill;
use App\Domains\Finance\Models\BillPayment;
use App\Domains\Finance\Models\SavingsContribution;
use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\GoalMilestone;
use App\Domains\Goals\Models\GoalUpdate;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;
use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Household\Models\MaintenanceLog;
use App\Domains\Household\Models\MileageReading;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Intelligence\Models\AiProposal;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Journal\Models\LearningItem;
use App\Domains\Projects\Models\Project;
use App\Domains\Projects\Models\ProjectActivity;
use App\Domains\Projects\Models\ProjectMilestone;
use App\Domains\Projects\Models\ProjectResource;
use App\Domains\Reading\Models\Book;
use App\Domains\Reading\Models\ReadingSession;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Reviews\Models\MonthlyReview;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Domains\Shopping\Models\ShoppingCategoryChoice;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Shopping\Models\ShoppingListItem;
use App\Domains\Shopping\Models\ShoppingListSection;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Tag;
use App\Domains\Tasks\Models\Task;
use App\Domains\Tasks\Models\TaskCompletion;
use App\Domains\Tasks\Models\TaskRecurrence;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Everything one person may take out of the app: the household's shared records, plus their
 * own private records. Other members' private records (journal, reviews, habits, priorities,
 * reminders) and documents marked private (unless they own the household) are never included.
 */
class ExportDatasets
{
    /**
     * @return array<string, Builder<covariant Model>>
     */
    public function for(Household $household, User $user): array
    {
        $shared = fn (string $model): Builder => $model::query()->forHousehold($household);
        $within = fn (string $model, string $column, Builder $parents): Builder => $model::query()->whereIn($column, (clone $parents)->select('id'));

        $tasks = Task::query()->forHousehold($household);
        $assets = Asset::query()->forHousehold($household);
        $calendars = Calendar::query()->forHousehold($household);
        $goals = Goal::query()->forHousehold($household);
        $projects = Project::query()->forHousehold($household);
        $habits = Habit::query()->forHousehold($household)->whereBelongsTo($user);
        $books = Book::query()->forHousehold($household)->whereBelongsTo($user);

        return [
            'tasks' => $shared(Task::class),
            'task_completions' => $within(TaskCompletion::class, 'task_id', $tasks),
            'task_recurrences' => $within(TaskRecurrence::class, 'task_id', $tasks),
            'tags' => $shared(Tag::class),
            'inbox_items' => $shared(InboxItem::class),
            'calendars' => $shared(Calendar::class),
            'calendar_events' => $within(CalendarEvent::class, 'calendar_id', $calendars),
            'event_exceptions' => $within(EventException::class, 'event_id', CalendarEvent::query()->whereIn('calendar_id', (clone $calendars)->select('id'))),
            'dinners' => $shared(Dinner::class),
            'family_members' => $shared(FamilyMember::class),
            'family_contacts' => $shared(FamilyContact::class),
            'important_dates' => $shared(ImportantDate::class),
            'gift_ideas' => $shared(GiftIdea::class),
            'life_areas' => $shared(LifeArea::class),
            'goals' => $shared(Goal::class),
            'goal_milestones' => $within(GoalMilestone::class, 'goal_id', $goals),
            'goal_updates' => $within(GoalUpdate::class, 'goal_id', $goals),
            'projects' => $shared(Project::class),
            'project_milestones' => $within(ProjectMilestone::class, 'project_id', $projects),
            'project_resources' => $within(ProjectResource::class, 'project_id', $projects),
            'project_activities' => $within(ProjectActivity::class, 'project_id', $projects),
            'assets' => $shared(Asset::class),
            'asset_mileage_readings' => $within(MileageReading::class, 'asset_id', $assets),
            'maintenance_items' => $shared(MaintenanceItem::class),
            'maintenance_logs' => $within(MaintenanceLog::class, 'maintenance_item_id', MaintenanceItem::query()->forHousehold($household)),
            'documents' => DocumentController::visibleQuery($household, $user),
            'bills' => $shared(Bill::class),
            'bill_payments' => $within(BillPayment::class, 'bill_id', Bill::query()->forHousehold($household)),
            'savings_goals' => $shared(SavingsGoal::class),
            'savings_contributions' => $within(SavingsContribution::class, 'savings_goal_id', SavingsGoal::query()->forHousehold($household)),
            'shopping_lists' => $shared(ShoppingList::class),
            'shopping_category_choices' => $shared(ShoppingCategoryChoice::class),
            'shopping_list_items' => $within(ShoppingListItem::class, 'shopping_list_id', ShoppingList::query()->forHousehold($household)),
            'shopping_list_sections' => $within(ShoppingListSection::class, 'shopping_list_id', ShoppingList::query()->forHousehold($household)),
            'rooms' => $shared(Room::class),
            'chore_plans' => $shared(ChorePlan::class),
            'chore_rules' => $shared(ChoreRule::class),
            'chore_plan_items' => $within(ChorePlanItem::class, 'chore_plan_id', ChorePlan::query()->forHousehold($household)),
            'journal_entries' => JournalEntry::query()->forHousehold($household)->whereBelongsTo($user),
            'learning_items' => LearningItem::query()->forHousehold($household)->whereBelongsTo($user),
            'habits' => $habits,
            'habit_logs' => $within(HabitLog::class, 'habit_id', $habits),
            'books' => $books,
            'reading_sessions' => $within(ReadingSession::class, 'book_id', $books),
            'daily_reviews' => DailyReview::query()->whereBelongsTo($user),
            'weekly_reviews' => WeeklyReview::query()->whereBelongsTo($user),
            'monthly_reviews' => MonthlyReview::query()->whereBelongsTo($user),
            'daily_priorities' => DailyPriority::query()->whereBelongsTo($user),
            'ai_proposals' => AiProposal::query()->forHousehold($household)->whereBelongsTo($user),
            'reminders' => Reminder::query()->forHousehold($household)->where('recipient_user_id', $user->id),
        ];
    }
}

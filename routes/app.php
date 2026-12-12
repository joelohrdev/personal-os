<?php

use App\Domains\Calendar\Http\Controllers\CalendarController;
use App\Domains\Calendar\Http\Controllers\CalendarEventController;
use App\Domains\Calendar\Http\Controllers\CalendarSubscriptionController;
use App\Domains\Calendar\Http\Controllers\CalendarTransferController;
use App\Domains\Calendar\Http\Controllers\DinnerController;
use App\Domains\Chores\Http\Controllers\ChoreController;
use App\Domains\Documents\Http\Controllers\DocumentController;
use App\Domains\Family\Http\Controllers\FamilyMemberController;
use App\Domains\Family\Http\Controllers\FamilyRecordController;
use App\Domains\Finance\Http\Controllers\BillController;
use App\Domains\Finance\Http\Controllers\SavingsGoalController;
use App\Domains\Goals\Http\Controllers\GoalController;
use App\Domains\Goals\Http\Controllers\GoalRecordController;
use App\Domains\Goals\Http\Controllers\LifeAreaController;
use App\Domains\Habits\Http\Controllers\HabitController;
use App\Domains\Habits\Http\Controllers\HabitLogController;
use App\Domains\Household\Http\Controllers\AssetController;
use App\Domains\Household\Http\Controllers\MaintenanceController;
use App\Domains\Inbox\Http\Controllers\InboxController;
use App\Domains\Insights\Http\Controllers\InsightsController;
use App\Domains\Intelligence\Http\Controllers\AssistantController;
use App\Domains\Intelligence\Http\Controllers\BriefingController;
use App\Domains\Journal\Http\Controllers\JournalController;
use App\Domains\Journal\Http\Controllers\LearningController;
use App\Domains\Projects\Http\Controllers\ProjectController;
use App\Domains\Projects\Http\Controllers\ProjectRecordController;
use App\Domains\Reading\Http\Controllers\BookController;
use App\Domains\Reading\Http\Controllers\ReadingSessionController;
use App\Domains\Reminders\Http\Controllers\ReminderController;
use App\Domains\Reviews\Http\Controllers\DailyReviewController;
use App\Domains\Reviews\Http\Controllers\MonthlyReviewController;
use App\Domains\Reviews\Http\Controllers\WeeklyReviewController;
use App\Domains\Shopping\Http\Controllers\ShoppingListController;
use App\Domains\Tasks\Http\Controllers\DailyPriorityController;
use App\Domains\Tasks\Http\Controllers\TaskController;
use App\Domains\Tasks\Http\Controllers\TaskPlanningController;
use App\Domains\Tasks\Http\Controllers\TaskStateController;
use App\Domains\Tasks\Http\Controllers\TimeBlockController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('family/contacts', [FamilyRecordController::class, 'storeContact'])->name('family.contacts.store');
    Route::delete('family/contacts/{contact}', [FamilyRecordController::class, 'destroyContact'])->name('family.contacts.destroy');
    Route::post('family/dates', [FamilyRecordController::class, 'storeDate'])->name('family.dates.store');
    Route::delete('family/dates/{date}', [FamilyRecordController::class, 'destroyDate'])->name('family.dates.destroy');
    Route::post('family/gifts', [FamilyRecordController::class, 'storeGift'])->name('family.gifts.store');
    Route::patch('family/gifts/{gift}', [FamilyRecordController::class, 'updateGift'])->name('family.gifts.update');
    Route::delete('family/gifts/{gift}', [FamilyRecordController::class, 'destroyGift'])->name('family.gifts.destroy');
    Route::post('family/{member}/check-ins', [FamilyRecordController::class, 'storeCheckIn'])->name('family.check-ins.store');

    Route::resource('journal', JournalController::class)->parameters(['journal' => 'entry'])->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::resource('learning', LearningController::class)->parameters(['learning' => 'item'])->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::resource('books', BookController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('books/{book}/covers', [BookController::class, 'covers'])->middleware('throttle:30,1')->name('books.covers');
    Route::post('books/{book}/sessions', [ReadingSessionController::class, 'store'])->name('books.sessions.store');
    Route::delete('reading-sessions/{session}', [ReadingSessionController::class, 'destroy'])->name('books.sessions.destroy');

    Route::resource('habits', HabitController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('habits/{habit}/archive', [HabitController::class, 'archive'])->name('habits.archive');
    Route::put('habits/{habit}/logs/{date}', [HabitLogController::class, 'update'])->name('habits.logs.update')->where('date', '\d{4}-\d{2}-\d{2}');
    Route::delete('habits/{habit}/logs/{date}', [HabitLogController::class, 'destroy'])->name('habits.logs.destroy')->where('date', '\d{4}-\d{2}-\d{2}');
    Route::resource('projects', ProjectController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::patch('projects/{project}/status', [ProjectController::class, 'status'])->name('projects.status');
    Route::post('projects/{project}/milestones', [ProjectRecordController::class, 'storeMilestone'])->name('projects.milestones.store');
    Route::patch('project-milestones/{milestone}', [ProjectRecordController::class, 'updateMilestone'])->name('projects.milestones.update');
    Route::delete('project-milestones/{milestone}', [ProjectRecordController::class, 'destroyMilestone'])->name('projects.milestones.destroy');
    Route::post('projects/{project}/resources', [ProjectRecordController::class, 'storeResource'])->name('projects.resources.store');
    Route::delete('project-resources/{resource}', [ProjectRecordController::class, 'destroyResource'])->name('projects.resources.destroy');
    Route::get('life-areas', [LifeAreaController::class, 'index'])->name('life-areas.index');
    Route::post('life-areas', [LifeAreaController::class, 'store'])->name('life-areas.store');
    Route::put('life-areas/{lifeArea}', [LifeAreaController::class, 'update'])->name('life-areas.update');
    Route::resource('goals', GoalController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('goals/{goal}/updates', [GoalRecordController::class, 'storeUpdate'])->name('goals.updates.store');
    Route::post('goals/{goal}/milestones', [GoalRecordController::class, 'storeMilestone'])->name('goals.milestones.store');
    Route::patch('goal-milestones/{milestone}', [GoalRecordController::class, 'updateMilestone'])->name('goals.milestones.update');
    Route::delete('goal-milestones/{milestone}', [GoalRecordController::class, 'destroyMilestone'])->name('goals.milestones.destroy');

    Route::resource('family', FamilyMemberController::class)
        ->parameters(['family' => 'member'])
        ->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('inbox', [InboxController::class, 'store'])->name('inbox.store');
    Route::post('inbox/{item}/process', [InboxController::class, 'process'])->name('inbox.process');
    Route::post('inbox/{item}/split', [InboxController::class, 'split'])->name('inbox.split');
    Route::post('inbox/{item}/suggest', [BriefingController::class, 'suggestSplit'])->middleware('throttle:20,1')->name('inbox.suggest');
    Route::get('assistant', [AssistantController::class, 'index'])->name('assistant.index');
    Route::post('assistant/proposals', [AssistantController::class, 'store'])->middleware('throttle:10,1')->name('assistant.proposals.store');
    Route::post('assistant/proposals/{proposal}/approve', [AssistantController::class, 'approve'])->name('assistant.proposals.approve');
    Route::post('assistant/proposals/{proposal}/reject', [AssistantController::class, 'reject'])->name('assistant.proposals.reject');
    Route::get('briefings/{kind}', [BriefingController::class, 'show'])->middleware('throttle:30,1')->name('briefings.show');

    Route::get('calendar', [CalendarEventController::class, 'index'])->name('calendar.index');
    Route::resource('calendar/events', CalendarEventController::class)
        ->except(['index', 'edit'])
        ->names('calendar.events');
    Route::delete('calendar/events/{event}/occurrences/{occurrence}', [CalendarEventController::class, 'cancelOccurrence'])
        ->name('calendar.events.occurrences.destroy')
        ->where('occurrence', '\d{4}-\d{2}-\d{2}');
    Route::put('calendar/dinners/{date}', [DinnerController::class, 'update'])->name('calendar.dinners.update')->where('date', '\d{4}-\d{2}-\d{2}');
    Route::delete('calendar/dinners/{date}', [DinnerController::class, 'destroy'])->name('calendar.dinners.destroy')->where('date', '\d{4}-\d{2}-\d{2}');
    Route::get('calendars/{calendar}/export.ics', [CalendarTransferController::class, 'export'])->name('calendars.export');
    Route::post('calendar-subscriptions', [CalendarSubscriptionController::class, 'store'])->middleware('throttle:10,1')->name('calendar-subscriptions.store');
    Route::post('calendar-subscriptions/{subscription}/sync', [CalendarSubscriptionController::class, 'sync'])->middleware('throttle:10,1')->name('calendar-subscriptions.sync');
    Route::delete('calendar-subscriptions/{subscription}', [CalendarSubscriptionController::class, 'destroy'])->name('calendar-subscriptions.destroy');
    Route::post('calendars/{calendar}/import', [CalendarTransferController::class, 'store'])->name('calendars.import.store');
    Route::get('calendars/{calendar}/import/{token}', [CalendarTransferController::class, 'show'])->name('calendars.import.show');
    Route::post('calendars/{calendar}/import/{token}', [CalendarTransferController::class, 'confirm'])->name('calendars.import.confirm');
    Route::resource('calendars', CalendarController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::put('priorities/{date}', [DailyPriorityController::class, 'update'])->name('priorities.update')->where('date', '\d{4}-\d{2}-\d{2}');
    Route::post('priorities/{date}/carry-over', [DailyPriorityController::class, 'carryOver'])->name('priorities.carry-over')->where('date', '\d{4}-\d{2}-\d{2}');

    Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::put('assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
    Route::post('assets/{asset}/archive', [AssetController::class, 'archive'])->name('assets.archive');
    Route::post('assets/{asset}/mileage', [AssetController::class, 'storeMileage'])->name('assets.mileage.store');
    Route::get('shopping', [ShoppingListController::class, 'index'])->name('shopping.index');
    Route::post('shopping', [ShoppingListController::class, 'store'])->name('shopping.store');
    Route::get('shopping/{shoppingList}', [ShoppingListController::class, 'show'])->name('shopping.show');
    Route::put('shopping/{shoppingList}', [ShoppingListController::class, 'update'])->name('shopping.update');
    Route::delete('shopping/{shoppingList}', [ShoppingListController::class, 'destroy'])->name('shopping.destroy');
    Route::post('shopping/{shoppingList}/items', [ShoppingListController::class, 'storeItem'])->name('shopping.items.store');
    Route::put('shopping/{shoppingList}/order', [ShoppingListController::class, 'orderItems'])->name('shopping.items.order');
    Route::post('shopping/{shoppingList}/sections', [ShoppingListController::class, 'storeSection'])->name('shopping.sections.store');
    Route::patch('shopping-sections/{section}', [ShoppingListController::class, 'updateSection'])->name('shopping.sections.update');
    Route::delete('shopping-sections/{section}', [ShoppingListController::class, 'destroySection'])->name('shopping.sections.destroy');
    Route::post('shopping/{shoppingList}/clear', [ShoppingListController::class, 'clearChecked'])->name('shopping.clear');
    Route::patch('shopping-items/{item}', [ShoppingListController::class, 'updateItem'])->name('shopping.items.update');
    Route::put('shopping-items/{item}', [ShoppingListController::class, 'editItem'])->name('shopping.items.edit');
    Route::patch('shopping-items/{item}/category', [ShoppingListController::class, 'moveItem'])->name('shopping.items.category');
    Route::delete('shopping-items/{item}', [ShoppingListController::class, 'destroyItem'])->name('shopping.items.destroy');
    Route::get('chores', [ChoreController::class, 'index'])->name('chores.index');
    Route::post('chores/plan', [ChoreController::class, 'plan'])->middleware('throttle:10,1')->name('chores.plan');
    Route::post('chores/revise', [ChoreController::class, 'revise'])->middleware('throttle:10,1')->name('chores.revise');
    Route::delete('chore-rules/{rule}', [ChoreController::class, 'destroyRule'])->name('chores.rules.destroy');
    Route::post('rooms', [ChoreController::class, 'storeRoom'])->name('rooms.store');
    Route::put('rooms/{room}', [ChoreController::class, 'updateRoom'])->name('rooms.update');
    Route::delete('rooms/{room}', [ChoreController::class, 'destroyRoom'])->name('rooms.destroy');
    Route::patch('chore-items/{item}', [ChoreController::class, 'toggleItem'])->name('chores.items.update');
    Route::get('bills', [BillController::class, 'index'])->name('bills.index');
    Route::post('bills', [BillController::class, 'store'])->name('bills.store');
    Route::get('bills/{bill}', [BillController::class, 'show'])->name('bills.show');
    Route::put('bills/{bill}', [BillController::class, 'update'])->name('bills.update');
    Route::delete('bills/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');
    Route::post('bills/{bill}/payments', [BillController::class, 'storePayment'])->name('bills.payments.store');
    Route::delete('bill-payments/{payment}', [BillController::class, 'destroyPayment'])->name('bills.payments.destroy');
    Route::get('savings', [SavingsGoalController::class, 'index'])->name('savings.index');
    Route::post('savings', [SavingsGoalController::class, 'store'])->name('savings.store');
    Route::get('savings/{savingsGoal}', [SavingsGoalController::class, 'show'])->name('savings.show');
    Route::put('savings/{savingsGoal}', [SavingsGoalController::class, 'update'])->name('savings.update');
    Route::delete('savings/{savingsGoal}', [SavingsGoalController::class, 'destroy'])->name('savings.destroy');
    Route::post('savings/{savingsGoal}/contributions', [SavingsGoalController::class, 'storeContribution'])->name('savings.contributions.store');
    Route::delete('savings-contributions/{contribution}', [SavingsGoalController::class, 'destroyContribution'])->name('savings.contributions.destroy');
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::post('maintenance/assets', [MaintenanceController::class, 'storeAsset'])->name('maintenance.assets.store');
    Route::get('maintenance/{item}', [MaintenanceController::class, 'show'])->name('maintenance.show');
    Route::put('maintenance/{item}', [MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::delete('maintenance/{item}', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
    Route::post('maintenance/{item}/completions', [MaintenanceController::class, 'complete'])->name('maintenance.complete');

    Route::get('reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('reminders/{reminder}/read', [ReminderController::class, 'read'])->name('reminders.read');
    Route::delete('reminders/{reminder}', [ReminderController::class, 'destroy'])->name('reminders.destroy');

    Route::get('reviews', [DailyReviewController::class, 'index'])->name('reviews.index');
    Route::get('reviews/weekly', [WeeklyReviewController::class, 'current'])->name('reviews.weekly');
    Route::get('reviews/weekly/{week}', [WeeklyReviewController::class, 'edit'])->name('reviews.weekly.edit')->where('week', '\d{4}-\d{2}-\d{2}');
    Route::put('reviews/weekly/{week}', [WeeklyReviewController::class, 'update'])->name('reviews.weekly.update')->where('week', '\d{4}-\d{2}-\d{2}');
    Route::get('reviews/monthly', [MonthlyReviewController::class, 'current'])->name('reviews.monthly');
    Route::get('reviews/monthly/{month}', [MonthlyReviewController::class, 'edit'])->name('reviews.monthly.edit')->where('month', '\d{4}-\d{2}-\d{2}');
    Route::put('reviews/monthly/{month}', [MonthlyReviewController::class, 'update'])->name('reviews.monthly.update')->where('month', '\d{4}-\d{2}-\d{2}');
    Route::get('insights', [InsightsController::class, 'index'])->name('insights.index');
    Route::put('insights/metrics', [InsightsController::class, 'updateMetrics'])->name('insights.metrics');
    Route::get('reviews/{date}/{type}', [DailyReviewController::class, 'edit'])->name('reviews.edit')->where('date', '\d{4}-\d{2}-\d{2}');
    Route::put('reviews/{date}/{type}', [DailyReviewController::class, 'update'])->name('reviews.update')->where('date', '\d{4}-\d{2}-\d{2}');

    Route::resource('tasks', TaskController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('tasks/{task}/completion', [TaskStateController::class, 'complete'])->name('tasks.complete');
    Route::delete('tasks/{task}/completion', [TaskStateController::class, 'reopen'])->name('tasks.reopen');
    Route::post('tasks/{task}/time-block', [TimeBlockController::class, 'store'])->name('tasks.time-block');
    Route::put('tasks/{task}/recurrence', [TaskPlanningController::class, 'recurrence'])->name('tasks.recurrence');
    Route::post('tasks/{task}/dependencies', [TaskPlanningController::class, 'addDependency'])->name('tasks.dependencies.store');
    Route::delete('tasks/{task}/dependencies/{dependency}', [TaskPlanningController::class, 'removeDependency'])->name('tasks.dependencies.destroy');
    Route::post('tasks/{task}/archive', [TaskStateController::class, 'archive'])->name('tasks.archive');
});

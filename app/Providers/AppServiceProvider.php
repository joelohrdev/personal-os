<?php

namespace App\Providers;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Documents\Models\Document;
use App\Domains\Finance\Models\Bill;
use App\Domains\Household\Models\Asset;
use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Drivers\AnthropicModel;
use App\Domains\Intelligence\Drivers\NullModel;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LanguageModel::class, fn (): LanguageModel => match (config('ai.driver')) {
            'anthropic' => new AnthropicModel(config('ai.anthropic')),
            default => new NullModel,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Relation::morphMap(['household' => Household::class, 'task' => Task::class, 'event' => CalendarEvent::class, 'asset' => Asset::class, 'document' => Document::class, 'bill' => Bill::class]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

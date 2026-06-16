<?php

namespace MuykiLabs\Guardrails;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use MuykiLabs\Guardrails\Audit\AuditManager;
use MuykiLabs\Guardrails\Console\CheckTextCommand;
use MuykiLabs\Guardrails\Console\ListPoliciesCommand;
use MuykiLabs\Guardrails\Console\PruneAuditLogsCommand;
use MuykiLabs\Guardrails\Contracts\TokenCounter;
use MuykiLabs\Guardrails\Injection\InjectionManager;
use MuykiLabs\Guardrails\Listeners\RecordGuardrailViolation;
use MuykiLabs\Guardrails\Moderation\ModerationManager;
use MuykiLabs\Guardrails\Pii\PiiManager;
use MuykiLabs\Guardrails\Policies\PolicyRepository;
use MuykiLabs\Guardrails\Support\HeuristicTokenCounter;

class GuardrailsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/guardrails.php', 'guardrails');

        $this->app->singleton(PiiManager::class, fn ($app) => new PiiManager($app));
        $this->app->singleton(ModerationManager::class, fn ($app) => new ModerationManager($app));
        $this->app->singleton(InjectionManager::class, fn ($app) => new InjectionManager($app));
        $this->app->singleton(AuditManager::class, fn ($app) => new AuditManager($app));

        $this->app->singleton(GuardrailsManager::class, fn ($app) => new GuardrailsManager($app));
        $this->app->alias(GuardrailsManager::class, 'guardrails');

        $this->app->singleton(PolicyRepository::class, fn ($app) => new PolicyRepository(
            $app->make(GuardrailsManager::class),
            $app->make('config'),
        ));

        $this->app->bind(TokenCounter::class, fn ($app) => new HeuristicTokenCounter(
            (int) $app->make('config')->get('guardrails.token.per_token', 4),
        ));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/guardrails.php' => $this->app->configPath('guardrails.php'),
            ], 'guardrails-config');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
            ], 'guardrails-migrations');

            $this->commands([
                CheckTextCommand::class,
                PruneAuditLogsCommand::class,
                ListPoliciesCommand::class,
            ]);
        }

        // The listener is always subscribed; it short-circuits at runtime when
        // auditing is disabled, so the config can be toggled per request/test.
        $this->app->make(Dispatcher::class)->subscribe(RecordGuardrailViolation::class);

        $this->registerScheduler();
    }

    protected function registerScheduler(): void
    {
        if (! $this->app['config']->get('guardrails.prune.schedule.enabled', false)) {
            return;
        }

        $this->app->booted(function () {
            /** @var Schedule $schedule */
            $schedule = $this->app->make(Schedule::class);

            $schedule->command(PruneAuditLogsCommand::class)
                ->cron($this->app['config']->get('guardrails.prune.schedule.cron', '0 3 * * *'));
        });
    }
}

# 0002. Database-backed queues, cache and sessions

Status: accepted

## Context

There is a single user and a light workload. Redis would add a service to run, secure and back up.

## Decision

- `QUEUE_CONNECTION`, `CACHE_STORE` and `SESSION_DRIVER` are all `database`.
- The database queue dispatches after commit, so jobs never see uncommitted data.
- Jobs must be idempotent and declare their retries.
- Failed jobs are kept for 30 days.
- Introduce Redis only when profiling shows a need. Horizon is not used.

## Running in production

Keep a worker alive with a process monitor, for example Supervisor:

```ini
[program:personal-os-worker]
command=php /path/to/personal-os/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=3600
```

Add one cron entry for the scheduler:

```bash
* * * * * cd /path/to/personal-os && php artisan schedule:run >> /dev/null 2>&1
```

Run `php artisan queue:restart` after each deployment. Locally, `composer run dev` or `php artisan queue:listen` and `php artisan schedule:work` are enough.

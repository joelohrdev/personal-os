# 0004. UTC instants, local calendar dates

Status: accepted

## Context

Reviews, priorities, habits and all-day events belong to a calendar day as the user experiences it. Timed events are instants. Mixing the two causes off-by-one days and daylight-saving errors.

## Decision

- `config('app.timezone')` stays `UTC`. It governs storage and must not change.
- Instants are stored in UTC and converted for display only.
- Local days are stored in `DATE` columns and never converted between time zones.
- Each user may set `users.timezone`. When empty, `config('app.default_user_timezone')` applies, set by `APP_TIMEZONE` (default `America/Chicago`).
- Use `User::localDate()` to find the user's calendar day. Do not use `today()` for user-facing dates.
- Recurrence rules store their own time zone identifier, so a series keeps its wall-clock time across daylight-saving changes.

## Consequences

Date logic needs tests around midnight and daylight-saving transitions.

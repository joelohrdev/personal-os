# 0005. Modular monolith layout

Status: accepted

## Context

The product covers many areas that share data. It needs clear boundaries without the overhead of separate services or packages.

## Decision

- Domain code lives in `app/Domains/<Domain>/`, for example `Tasks`, `Calendar` or `Reviews`.
- Inside a domain, use only the folders it needs: `Models`, `Actions`, `Data`, `Enums`, `Policies`, `Queries`, `Events`, `Jobs`, `Http`.
- Create a domain with its first real class. No empty placeholders.
- Starter-kit code (`app/Models/User.php`, Fortify actions, settings controllers) stays where it is until a change gives a reason to move it.
- Migrations, factories and tests stay in their conventional directories.
- Controllers stay thin, Form Requests validate, actions hold use cases, policies authorize.
- Dashboards and summaries compose read queries across domains and own no duplicate data. Avoid circular dependencies between domains.

## Consequences

Factories and policies outside Laravel's default locations need explicit registration or naming hooks when the first domain model arrives.

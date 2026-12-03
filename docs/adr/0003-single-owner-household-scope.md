# 0003. Single owner, household-scoped data

Status: accepted

## Context

The first release serves one owner. Family members need profiles, not logins. Shared accounts may come later.

## Decision

- Household-owned records carry a household scope, directly or through a clear parent.
- Every read and write, including search and exports, is authorized by policy. Client-submitted ownership IDs are never trusted.
- A family profile is not an authentication identity. It may be linked to a user account later.
- Journals and reviews belong to a user and stay private even when household membership is shared.
- No public registration. The owner and household are created once with `php artisan app:create-owner`.
- A household owner cannot delete their account until a deliberate household deletion workflow exists.
- Requests for another household's records answer 404, so IDs cannot be probed.

## Consequences

Some scoping looks redundant with one user, but adding family accounts later does not require rewriting data access.

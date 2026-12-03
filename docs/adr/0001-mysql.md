# 0001. MySQL as the only database

Status: accepted

## Context

The starter kit defaults to SQLite. The product relies on unique constraints, foreign keys, transactions and composite indexes, and tests should exercise the same engine as production.

## Decision

- MySQL 8.x (8.4 LTS in CI) for development, tests and production. Local servers may be newer, so do not use features that 8.4 lacks.
- InnoDB, `utf8mb4` with `utf8mb4_unicode_ci`, strict mode, session time zone `+00:00`.
- Tests run against a separate `personal_os_testing` database. `phpunit.xml` forces it so the suite cannot wipe the development database.
- The application connects with a dedicated account limited to its own databases.

## Setup

Run as a MySQL administrator, with your own password in place of the placeholder, then put the same password in `.env`:

```sql
CREATE DATABASE IF NOT EXISTS personal_os CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS personal_os_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'personal_os'@'localhost' IDENTIFIED BY '<password>';
GRANT ALL PRIVILEGES ON personal_os.* TO 'personal_os'@'localhost';
GRANT ALL PRIVILEGES ON personal_os_testing.* TO 'personal_os'@'localhost';
```

A TCP connection to `127.0.0.1` may need the account created for `'personal_os'@'127.0.0.1'` as well, depending on the server's name resolution.

## Consequences

A running MySQL server is required to work on the project.

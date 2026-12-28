# Mini TCM API

Laravel 13 API for **Mini TCM**, a small test case manager. It stores UI components, their test cases, and simulated test runs, and powers the companion Next.js frontend in `../mini-tcm-web`.

## Features

- Stateful Sanctum SPA authentication with session login, logout, current-user, and CSRF cookie endpoints. Every API route except login requires an authenticated session.
- Component CRUD with test-case counts and a detail view containing test cases and the 10 most recent runs.
- Server-side component pagination (10 per page), case-insensitive search across name and route, and sortable columns.
- Test case CRUD with ordered steps, expected results, and `draft` / `approved` / `rejected` statuses, including show and update endpoints.
- Server-side test case filtering by status.
- Queued, simulated test runs: each approved test case takes one second and passes with 90% probability.
- Run progress counts, timestamps, and terminal `passed` / `failed` statuses.
- Dashboard statistics grouped by test case status and run outcome.
- JSON validation errors (422) and Laravel feature tests covering the API.

## Requirements

- PHP 8.3+ with the `pdo_pgsql` extension
- Composer 2
- PostgreSQL

## Setup

Run the following from `mini-tcm-api`.

1. Install PHP dependencies:

   ```powershell
   composer install
   ```

2. Create the environment file:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   `.env.example` is preconfigured for PostgreSQL (`127.0.0.1:5432`, database `mini_tcm`, user `app`, password `secret`) and the `database` queue driver. Update the `DB_*` values if your local database differs.

3. Create the database and user:

   ```powershell
   psql -U postgres -c "CREATE USER app WITH PASSWORD 'secret';"
   psql -U postgres -c "CREATE DATABASE mini_tcm OWNER app;"
   ```

4. Run migrations and seed demo data:

   ```powershell
   php artisan migrate:fresh --seed
   ```

   The seeder creates a demo login (`demo@minitcm.test` / `password`), five demo components with 3-6 test cases each, and sample runs for components that have approved test cases.

5. Start the API server:

   ```powershell
   php artisan serve
   ```

   The API is available at `http://localhost:8000/api`, and the Sanctum CSRF cookie endpoint is `http://localhost:8000/sanctum/csrf-cookie`.

6. Start a queue worker in a separate terminal:

   ```powershell
   php artisan queue:work --tries=1 --sleep=1
   ```

   **The queue worker is required for test runs.** Without it, runs stay in the `queued` state and the frontend keeps polling. `RunTestsJob` is dispatched by `POST /api/components/{component}/runs` and needs the `database` queue driver and worker shown above.

CORS is configured in `config/cors.php` to allow credential-bearing requests from the frontend origin `http://localhost:3000`. Update that file if you serve the frontend from another origin. Sanctum's default stateful domains include `localhost:3000`; set `SANCTUM_STATEFUL_DOMAINS` if you use another origin.

## Authentication

The API uses Sanctum's stateful SPA cookie flow rather than bearer tokens. The frontend first calls `GET /sanctum/csrf-cookie`, then sends the `X-XSRF-TOKEN` header on state-changing requests with `credentials: "include"`.

- `POST /api/login` (`email`, `password`) starts a session and returns the authenticated user. Seed credentials are `demo@minitcm.test` / `password`.
- `POST /api/logout` ends the session and returns `204`.
- `GET /api/user` returns the authenticated user.
- Every other `/api/*` route requires a valid session and returns `401` when unauthenticated.
- An expired CSRF token returns `419`; refresh the CSRF cookie and retry.

When testing with curl or Postman, use a cookie jar and send the CSRF token, or use the feature tests as a reference. Unauthenticated API requests are intentionally rejected.

## API

All routes are prefixed with `/api` unless noted and return JSON. Validation failures return `422` with `{ "message": "...", "errors": { ... } }`. The component index returns a Laravel paginated envelope.

### Components

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/components` | Paginated list (10 per page) with `test_cases_count`, `links`, and `meta`. Supports `search`, `sort`, `direction`, and `page`. |
| `POST` | `/api/components` | Create a component (`name`, `route`, optional `description`). Returns `201`. |
| `GET` | `/api/components/{component}` | Show a component with ordered `test_cases` and its latest 10 `runs`. |
| `PUT` / `PATCH` | `/api/components/{component}` | Update a component. |
| `DELETE` | `/api/components/{component}` | Delete a component and its test cases and runs. Returns `204`. |

`GET /api/components` query parameters:

- `search` - case-insensitive match against name or route. Omit or leave blank for all components.
- `sort` - `name` (default), `route`, or `test_cases_count`.
- `direction` - `asc` (default) or `desc`.
- `page` - page number starting at `1`.

Paginated response shape:

```json
{
  "data": [{ "id": 1, "name": "Login form", "route": "/login", "test_cases_count": 4 }],
  "links": { "first": "…?page=1", "last": "…?page=2", "prev": null, "next": "…?page=2" },
  "meta": { "current_page": 1, "from": 1, "last_page": 2, "per_page": 10, "to": 10, "total": 13 }
}
```

### Test cases, runs, and stats

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/components/{component}/test-cases` | List a component's test cases. Accepts optional `?status=draft\|approved\|rejected`. |
| `POST` | `/api/components/{component}/test-cases` | Create a test case with `title`, `steps` array (1-30), and `expected_result`. Returns `201`. |
| `GET` | `/api/test-cases/{testCase}` | Show a single test case. |
| `PUT` / `PATCH` | `/api/test-cases/{testCase}` | Update a test case, including optimistic `status` changes. |
| `DELETE` | `/api/test-cases/{testCase}` | Delete a test case. Returns `204`. |
| `POST` | `/api/components/{component}/runs` | Queue a run for approved test cases. Returns `201` with a `queued` run. |
| `GET` | `/api/runs/{run}` | Show a run with its current status and counts. |
| `GET` | `/api/stats` | Return workspace totals grouped by status and outcome. |

### Examples

Create a component:

```json
POST /api/components
{
  "name": "Login form",
  "route": "/login",
  "description": "Email and password sign-in screen."
}
```

Create a test case:

```json
POST /api/components/1/test-cases
{
  "title": "Rejects an invalid password",
  "steps": ["Open /login", "Enter a valid email", "Submit a wrong password"],
  "expected_result": "An inline error message is shown and the user stays on the page."
}
```

Start a run when no test case is approved returns `422`:

```json
{
  "message": "Approve at least one test case before starting a run.",
  "errors": {
    "run": ["Approve at least one test case before starting a run."]
  }
}
```

`GET /api/stats` returns:

```json
{
  "components": 5,
  "test_cases": { "total": 24, "draft": 9, "approved": 11, "rejected": 4 },
  "runs": { "total": 8, "queued": 0, "running": 0, "passed": 4, "failed": 4 }
}
```

### Run lifecycle

1. `POST /api/components/{component}/runs` validates that at least one test case is approved, creates a run with status `queued`, dispatches `RunTestsJob`, and immediately returns the run.
2. The worker moves the run to `running`, records `started_at`, then processes each approved test case one at a time (one second per case, 90% chance of passing) and updates `passed_count` / `failed_count` after each case.
3. When all approved cases are processed, the run becomes `passed` if there were no failures, otherwise `failed`, and `finished_at` is recorded.
4. If a worker job fails, the job's `failed` handler marks an unfinished run as `failed`.

The frontend polls `GET /api/runs/{run}` every two seconds until the run reaches a terminal status.

## Tests and formatting

```powershell
php artisan test --compact
vendor/bin/pint
```

Feature tests run against in-memory SQLite with the `sync` queue driver, so they do not require PostgreSQL or a running queue worker.

## Project structure

- `app/Http/Controllers` - API controllers for auth, components, test cases, runs, and stats.
- `app/Http/Requests` - Validation for login, component, and test case payloads.
- `app/Http/Resources` - JSON resource shapes.
- `app/Jobs/RunTestsJob.php` - Simulated run worker job.
- `app/Models` - Eloquent models for components, test cases, and runs.
- `database/migrations`, `database/factories`, `database/seeders/DatabaseSeeder.php` - Schema and demo data.
- `routes/api.php` - API routes.
- `tests/Feature` - Feature tests for the endpoints and run job behavior.

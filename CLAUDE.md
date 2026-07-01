# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

TaskFlow — a self-hosted, personal Project & Task Management platform (Jira/ClickUp/Trello-lite) built entirely around Laravel + Filament for a single power user, architected to be multi-user-ready later. There is **no separate frontend** — Filament (Livewire under the hood) is the only UI layer. Do not introduce React/Vue/Next.js; use Alpine.js only for the rare case Livewire can't handle.

Stack: Laravel 13 (PHP ^8.3), Filament v4.5/v5, SQLite (default local DB), Spatie Permission + Filament Shield, Spatie Media Library, Spatie Activity Log, Spatie Backup, `staudenmeir/laravel-adjacency-list`.

## Commands

```bash
# Full local dev (server + queue listener + logs + vite), one command:
composer dev

# Just the app server:
php artisan serve

# Tests (whole suite):
composer test
# or directly:
php artisan test

# Single test / single method:
php artisan test --filter=AdminPanelTest
php artisan test --filter=test_authenticated_user_can_access_resource_pages

# Code style (project uses Laravel Pint, not manual PSR-12 review):
./vendor/bin/pint app database tests

# Reset DB + demo data (drops all tables, re-migrates, runs DatabaseSeeder):
php artisan migrate:fresh --seed

# Regenerate Filament Shield policies/permissions after adding/changing a Resource/Page/Widget:
php artisan shield:generate --panel=admin --all
# IMPORTANT: must be followed by re-syncing the super_admin role, see gotcha below:
php artisan shield:super-admin --user=1 --panel=admin
```

## Architecture

### Filament resource layout

Each resource follows the generated v4 split-file convention under `app/Filament/Resources/<Model>/`:
- `<Model>Resource.php` — navigation config, `getRelations()`, `getGloballySearchableAttributes()`
- `Schemas/<Model>Form.php`, `Schemas/<Model>Infolist.php` — form/infolist definitions
- `Tables/<Model>sTable.php` — table columns/filters
- `Pages/` — List/Create/Edit/View pages
- `RelationManagers/` — nested resource management (e.g. Task's Subtasks/Comments/Dependencies)

Keep new resources in this same split-file shape rather than embedding schemas inline.

### Task hierarchy & progress calculation

`Task.parent_id` is a self-reference (Epics → Subtasks) using `staudenmeir/laravel-adjacency-list`'s `HasRecursiveRelationships` trait — this gives `children()`, `descendants()`, `ancestors()` etc. for free via recursive CTEs.

Progress is **not** computed on read — it's a cached `progress` column on `tasks` and `projects`, recalculated by `App\Observers\TaskObserver` (registered in `AppServiceProvider::boot()`) via `App\Services\TaskProgressCalculator` whenever a task is saved/deleted. That service walks up from the changed task to its ancestors and finally the project, and deliberately uses **query builder `update()` calls, not Eloquent `save()`**, so the recalculation never re-triggers the observer (no event loop). If you touch this flow, preserve that pattern.

### Labels are polymorphic, shared between Project and Task

`App\Models\Label` is attached to both `Project` and `Task` through a single `labelables` morph pivot table (`morphToMany`/`morphedByMany`). There's no separate "project label" vs "task label" model — same table, same UI component.

### Enums instead of lookup tables

`TaskStatus`, `TaskPriority`, `ProjectStatus` (`app/Enums/`) are PHP backed enums implementing Filament's `HasColor`/`HasIcon`/`HasLabel` contracts, cast directly on the Eloquent models. There are no `statuses`/`priorities` DB tables by design — add new states by editing the enum, not a migration.

### Filament Shield gotchas (already hit these once — don't repeat the debugging)

1. **`shield:generate` must run before `shield:super-admin`.** `shield:super-admin` syncs *all currently-existing* permissions onto the `super_admin` role at the moment it runs. If you assign the role before permissions exist (e.g. right after `migrate:fresh`), the role ends up with zero permissions and every page 403s. Always regenerate permissions first, then re-run `shield:super-admin`.
2. **`App\Models\User` must `implements Filament\Models\Contracts\FilamentUser`** explicitly, not just use the `HasPanelShield` trait. Filament's `Authenticate` middleware does a real `instanceof FilamentUser` check; without the explicit `implements`, panel access silently falls back to `config('app.env') === 'local'`, which works by accident in local dev but 403s in `testing`/`production`.
3. In feature tests, `RefreshDatabase` wipes roles/permissions every run, so tests that hit authenticated panel routes must call `Artisan::call('shield:generate', ['--panel' => 'admin', '--all' => true])` and manually sync a `super_admin` role before `actingAs()`. See `tests/Feature/AdminPanelTest.php` for the pattern.

### Comments vs. internal notes

`Comment` has a single `is_internal_note` boolean rather than two separate models — the Task's Comments relation manager toggle drives visibility semantics, not the schema.

### Attachments

Task attachments use Spatie Media Library's `attachments` collection directly (`Task::registerMediaCollections()`), surfaced as a `SpatieMediaLibraryFileUpload` field inside the Task form itself — there's no separate Attachments relation manager/resource.

### Kanban board & Calendar

- `App\Filament\Pages\TaskBoard` (`/admin/task-board`) uses `relaticle/flowforge`'s `BoardPage`. Column identifier is `status` (backed by `TaskStatus` enum values), position identifier is `sort_order` — not the package defaults (`todo`/`position`), so don't regenerate this file with `flowforge:make-board` without re-applying those overrides.
- `App\Filament\Pages\TaskCalendar` (`/admin/task-calendar`) is a plain `Filament\Pages\Page` whose only content is a footer widget, `App\Filament\Pages\Widgets\TaskCalendarWidget` (a `saade/filament-fullcalendar` `FullCalendarWidget`). That widget deliberately lives under `app/Filament/Pages/Widgets/`, **not** `app/Filament/Widgets/` — the panel's `discoverWidgets()` only scans the latter, and the stock Filament `Dashboard::getWidgets()` returns *every* discovered widget, so a calendar widget placed in the discovered directory would double up on the main Dashboard.
- `saade/filament-fullcalendar` is installed at `^4.0@beta` — the only version compatible with Filament v4/v5 and Laravel 13 as of this writing — and its plugin **must** be registered via `->plugins([FilamentFullCalendarPlugin::make()])` in `AdminPanelProvider`, or `FilamentFullCalendarPlugin::get()` throws at runtime.
- Whenever a new Page/Widget is added, re-run `shield:generate` (see Commands) or it won't have a permission/policy and will 403 for non-super-admin roles.

### Custom panel theme — required for any raw-Tailwind view (plugins or our own)

Filament's prebuilt panel CSS (`public/css/filament/filament/app.css`) only contains classes generated from **Filament's own** Blade sources — it has zero `.flex`/`.gap-*`/`.overflow-*` utility classes, because Filament's core views don't reference raw Tailwind utilities directly. Any Blade view that does — third-party plugin views (`relaticle/flowforge`'s board layout) or our own custom pages (`TaskTimeline`) — renders completely unstyled (divs stack top-to-bottom, no flex/grid) until that view is scanned by an actual Tailwind build.

The fix is a custom panel theme, wired in and **live**: `resources/css/filament/admin/theme.css` (imports Filament's base theme + `@source`s our `app/Filament`/`resources/views/filament` views and the `flowforge`/`filament-fullcalendar` vendor view directories) is compiled to `public/css/filament/admin/theme.css` and registered in `AdminPanelProvider` via `->theme(asset('css/filament/admin/theme.css'))`, right after `->path('admin')`.

It's deliberately **not** using `->viteTheme()` — that requires a compiled `public/build/manifest.json`, and this dev environment has no Node/npm. Instead it's compiled with Tailwind's standalone CLI binary (no Node dependency):

```bash
# one-time, if the binary isn't already in your PATH:
curl -sL -o tailwindcss https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-linux-x64
chmod +x tailwindcss

./tailwindcss --input ./resources/css/filament/admin/theme.css --output ./public/css/filament/admin/theme.css --minify
```

**You must re-run that compile command whenever you add a Blade view with new Tailwind classes** (a new custom page, a new plugin view path) — the compiled CSS is static, not JIT/on-request. Forgetting this is exactly what caused a broken/unstyled `TaskTimeline` page during development; the diffInDays-related bug that page also hit is unrelated (see below).

If Node ever becomes available in this environment, the equivalent `npm install && npm run build` path also works — `vite.config.js` already lists the theme as a build input — but don't run both interchangeably without rebuilding; `->theme()` and `->viteTheme()` are two different registration paths.

Separately: `relaticle/flowforge`'s own decorative CSS (`.ff-card`, `.ff-badge`, `.kanban-color-*`) is missing from **every** published release of the package (verified against v3.0.7, the `3.x` branch, and `v4.0.13` on GitHub — `resources/dist/` only ships `flowforge.js` + a stray `.css.map`, never the actual `flowforge.css`). The custom theme build fixes the core flex/grid layout breakage since flowforge's structural markup only uses plain Tailwind utilities, but card/badge decoration stays unstyled until upstream fixes this — not something we can patch from our side.

### Carbon `diffInDays()` can return a float — cast before using with `intdiv()` or storing as int

In this Carbon version, `diffInDays()` isn't guaranteed to return a clean int (observed `31.999999999988425` for an exact-month diff). `TaskTimeline::getTimelineData()` and `getTotalDays()` wrap every `diffInDays()` call in `(int) round(...)`. If you write more date-math (e.g. for a future Gantt-with-dependencies pass), do the same — an un-cast float fed into `intdiv()` throws a deprecation warning now and will be a hard `TypeError` on a future PHP version.

### Saved filter presets (Tasks list only)

`App\Models\SavedFilter` (`user_id`, `resource`, `name`, `filters` json) backs a "Saved Filters" `ActionGroup` in `App\Filament\Resources\Tasks\Pages\ListTasks::getHeaderActions()` — save the current `$this->tableFilters` under a name, or re-apply/delete a saved one. It reads/writes Filament's own `$this->tableFilters` Livewire property directly (via `HasFilters` concern) rather than going through a form; applying a preset also calls `$this->getTableFiltersForm()->fill($preset->filters)` so the filter form UI stays in sync with the state. `resource` is hardcoded to `'tasks'` for now — the column exists for reuse on other list pages later, not wired up yet.

### Gantt/timeline: custom-built, not `codenzia/filament-gantt`

The only actively-maintained Filament Gantt package (`codenzia/filament-gantt`) requires a **paid commercial license for internal business tools not released as open source** — which is what TaskFlow is. Decision made: don't use it. `App\Filament\Pages\TaskTimeline` (`/admin/task-timeline`) is a hand-built read-only month view instead — horizontal bars positioned via inline `style="left:%; width:%"` (not Tailwind arbitrary-value classes, since those percentages are computed per-task at runtime and a static Tailwind build can't discover them), color-coded by `TaskStatus`, grouped by project, click-through to the task. No drag-resize, no dependency arrows — dependencies are still only visible via each Task's "Depends on" relation manager tab.

### Deadline reminder notifications

`App\Console\Commands\SendTaskDeadlineReminders` (`php artisan app:send-task-deadline-reminders`, scheduled daily at 08:00 in `routes/console.php`) sends one digest notification per user summarizing tasks assigned to them (or created by them if unassigned) that are due today or overdue, excluding `Done`/archived. Delivered via Filament's database notification bell — `->databaseNotifications()` is enabled on the panel, and the `notifications` table migration has been published (it's not in Laravel's default migration set).

**Gotcha:** `Filament\Notifications\Notification::sendToDatabase()` wraps `Filament\Notifications\DatabaseNotification`, which `implements ShouldQueue`. This project's `QUEUE_CONNECTION=database`, so a plain `sendToDatabase()` call silently queues the job instead of delivering it — fine in local dev via `composer dev` (which runs `queue:listen`), but a scheduled cron command shouldn't depend on a worker happening to be running. The command therefore calls `Illuminate\Support\Facades\Notification::sendNow($user, $notification->toDatabase())` instead, which bypasses the queue outright. Follow the same pattern for any other notification sent from a console command.

Dedup: the command checks whether a notification with the same title already exists for that user today (`data->title` on today's rows) before sending, so re-running it manually the same day is a no-op.

### Keyboard shortcuts

Two layers, both configured in `AdminPanelProvider`:
- Filament's own global search: `->globalSearchKeyBindings(['ctrl+k', 'cmd+k'])` — no custom code, just a one-line opt-in (off by default).
- Custom navigation shortcuts: a `PanelsRenderHook::BODY_END` hook renders `resources/views/filament/keyboard-shortcuts.blade.php`, a small Alpine component (no build step, no separate JS bundle) listening for `keydown` globally. `c` → new task; `g` then a second key (`d`/`p`/`t`/`b`/`c`/`l`) → Dashboard/Projects/Tasks/Board/Calendar/Timeline; `?` toggles a help overlay listing all of them. It ignores keydowns while focus is in an input/textarea/select/contenteditable, and while any modifier key is held. Route URLs are computed in PHP (`TaskResource::getUrl(...)` etc.) and passed into the view via `@js()`, not hardcoded strings in the blade file — if a resource/page URL slug changes, this updates automatically.

Like any other new Blade view under `resources/views/filament/`, adding shortcuts/classes here requires the same theme recompile step described above.

### Database

SQLite by default (`database/database.sqlite`) — chosen for zero-config local dev. All schema is Eloquent/migration-driven with no raw SQL assumptions, so switching to MySQL/Postgres later is a config change, not a rewrite.

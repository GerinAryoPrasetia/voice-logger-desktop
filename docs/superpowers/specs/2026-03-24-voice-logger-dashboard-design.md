# Voice Logger Dashboard — Design Spec

**Date:** 2026-03-24
**Status:** Approved (updated 2026-03-24 — SQLite + NativePHP target)

---

## Context

This application is a voice logger dashboard for reviewing, searching, and playing back recorded phone calls. Call metadata is stored in a CSV file (`log_panggilan.csv`) on an SD card plugged into the device. Audio recordings are WAV files (44.1kHz, 16-bit, Mono) stored alongside the CSV.

The app needs a drive selection step (post-login, pre-dashboard) so the user picks the correct SD card. If the wrong drive is selected, the dashboard shows empty data gracefully. A dummy data mode allows development and testing without a physical SD card.

**Future target:** The app will be packaged as a native Windows desktop application using [NativePHP](https://nativephp.com/). The architecture must be compatible with offline, single-user desktop use.

---

## Architecture

**Stack:** Laravel 13 + Inertia.js v2 + React + Tailwind CSS + SQLite (existing stack)

**Flow:**
```
[Login] → [Drive Selection] → [Import CSV → SQLite] → [Dashboard]
                                                           ├── Stats bar
                                                           ├── Call volume chart
                                                           ├── Top callers
                                                           └── Call log table + inline audio player + [Refresh]
```

**Data strategy:** On drive selection, CSV rows are imported into a local SQLite `call_logs` table. All dashboard queries hit SQLite — fast, offline-friendly, and native-desktop-ready. A manual **Refresh** button in the dashboard re-imports the CSV (full replace) so the user can pull in new recordings without switching drives.

If the selected drive has no `log_panggilan.csv`, the import produces zero rows and the dashboard shows an empty state with a warning banner.

---

## Environment Configuration

```env
# Source mode: "dummy" (dev) or "disk" (production)
VOICE_LOGGER_SOURCE=dummy

# Path used when SOURCE=dummy
VOICE_LOGGER_DUMMY_PATH=storage/app/dummy
```

When `VOICE_LOGGER_SOURCE=disk`, the app scans mounted volumes and the user selects a real drive. When `dummy`, a single "Dummy Data" option is presented pointing to `VOICE_LOGGER_DUMMY_PATH`.

---

## CSV Format

**Filename:** `log_panggilan.csv`
**No header row.** Columns in order:

| Index | Field    | Example                              |
|-------|----------|--------------------------------------|
| 0     | date     | `2026-10-25`                         |
| 1     | time     | `14:30:00`                           |
| 2     | number   | `081234567890` or `PRIVATE NUMBER`   |
| 3     | name     | `ANONIM`                             |
| 4     | filename | `20261025_143000_081234567890.WAV`   |

WAV files are in the **same directory** as the CSV.

---

## Database Schema

**Table: `call_logs`**

| Column       | Type    | Notes                                      |
|--------------|---------|--------------------------------------------|
| id           | integer | primary key, auto-increment                |
| called_at    | datetime| Combined date + time from CSV              |
| number       | string  | Phone number or `PRIVATE NUMBER`           |
| name         | string  | Caller name (e.g. `ANONIM`)               |
| filename     | string  | WAV filename                               |
| drive_path   | string  | Path of the drive this record came from    |
| created_at   | timestamp |                                          |

The `drive_path` column allows distinguishing records if the user switches drives (full replace on re-import clears old records for that drive path).

**Database:** SQLite (`database/database.sqlite`) — already the default in this project.

---

## Drive Selection

**Route:** `GET /drive/select` (auth required, no drive middleware)

- The available drives list is passed as an **Inertia prop** on page load (not fetched via AJAX)
- When `VOICE_LOGGER_SOURCE=dummy`: presents a single "Dummy Data" option
- When `VOICE_LOGGER_SOURCE=disk`: scans `/media`, `/mnt`, `/run/media` for mounted volumes and lists them
- User selects a drive → `POST /drive/select` → imports CSV into SQLite → stores path in session as `selected_drive_path` → redirects to `/dashboard`
- If the chosen drive has no `log_panggilan.csv`, import produces zero rows; dashboard shows empty state with warning banner: *"No call log found on this drive"*
- A **Switch Drive** button in the sidebar header returns user to `/drive/select` without logout

**Middleware:** `EnsureDriveSelected` — if `selected_drive_path` is absent from session, redirect to `/drive/select`. Applied to all dashboard and API routes.

---

## Dashboard Layout

```
┌──────────────────────────────────────────────────────────────┐
│  [≡ Voice Logger]  Drive: SAMSUNG_SD  [Switch Drive][Refresh]│
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────────┐  │
│  │ Today    │  │ This Week│  │ Month    │  │ Private #  │  │
│  │  12 calls│  │ 48 calls │  │ 203 calls│  │  7 calls   │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────────┘  │
│                                                              │
│  ┌────────────────────────────┐  ┌──────────────────────┐   │
│  │  Call Volume (last 7 days) │  │  Top Callers         │   │
│  │  ▇▃▅▇▂▆▇                  │  │  1. 08123...  14x    │   │
│  └────────────────────────────┘  │  2. 08987...   9x    │   │
│                                  │  3. PRIVATE    7x    │   │
│                                  └──────────────────────┘   │
│                                                              │
│  [Search number...]  [Date from] [Date to]  [🔍 Filter]     │
│                                                              │
│  ┌──────┬──────────┬─────────────────┬──────┬────────────┐  │
│  │ Date │ Time     │ Number          │ Name │ Recording  │  │
│  ├──────┼──────────┼─────────────────┼──────┼────────────┤  │
│  │ Oct25│ 14:30:00 │ 081234567890    │ ANON │ ▶ Play     │  │
│  │ Oct25│ 15:45:12 │ PRIVATE NUMBER  │ ANON │ ▶ Play     │  │
│  └──────┴──────────┴─────────────────┴──────┴────────────┘  │
│                     [< Prev]  Page 1  [Next >]               │
└──────────────────────────────────────────────────────────────┘
```

Clicking **▶ Play** expands an inline audio player row beneath the call row (no page navigation).

**Refresh** re-imports the CSV from the currently selected drive path into SQLite (full replace for that drive path), then reloads the dashboard.

---

## Routes

| Method | Path                  | Controller                    | Middleware                    |
|--------|-----------------------|-------------------------------|-------------------------------|
| GET    | `/drive/select`       | `DriveController@index`       | auth                          |
| POST   | `/drive/select`       | `DriveController@store`       | auth                          |
| POST   | `/drive/refresh`      | `DriveController@refresh`     | auth, drive.selected          |
| GET    | `/dashboard`          | `DashboardController@index`   | auth, drive.selected          |
| GET    | `/api/calls`          | `CallLogController@index`     | auth, drive.selected          |
| GET    | `/api/stats`          | `CallLogController@stats`     | auth, drive.selected          |
| GET    | `/recordings/{file}`  | `RecordingController@stream`  | auth, drive.selected          |

---

## Backend Services

### `CsvImportService` (`app/Services/CsvImportService.php`)

Responsible for reading the CSV and inserting rows into `call_logs`.

```
import(string $drivePath): int
  → deletes existing call_logs rows where drive_path = $drivePath
  → reads {drivePath}/log_panggilan.csv
  → parses each row into: called_at (date+time), number, name, filename, drive_path
  → bulk-inserts into call_logs
  → returns row count imported
```

### `DriveService` (`app/Services/DriveService.php`)

```
getAvailableDrives(): array
  → when SOURCE=dummy: returns [['label' => 'Dummy Data', 'path' => config('voice-logger.dummy_path')]]
  → when SOURCE=disk: scans /media, /mnt, /run/media and returns mounted volumes
getActivePath(Request $request): ?string
  → reads session key 'selected_drive_path'
```

### `EnsureDriveSelected` middleware (`app/Http/Middleware/EnsureDriveSelected.php`)

Checks `session('selected_drive_path')`. If absent, redirects to `/drive/select`.

### `RecordingController` (`app/Http/Controllers/RecordingController.php`)

- Validates `{filename}` matches `/^[A-Za-z0-9_\-]+\.WAV$/` (no path traversal; allows digits, letters, underscores, hyphens)
- Resolves full path as `{selected_drive_path}/{filename}`
- Streams file with `Content-Type: audio/wav`
- Returns 404 if file doesn't exist

### `CallLogController` (`app/Http/Controllers/CallLogController.php`)

- `index` — queries `call_logs` filtered by `drive_path` (session), optional `date_from`, `date_to`, `number` (partial match). Returns paginated results.
- `stats` — queries `call_logs` for today/week/month totals, private count, top callers, volume by day.

---

## Frontend Components

```
resources/js/pages/
  drive/select.tsx                          ← drive picker page
  dashboard.tsx                             ← replaces existing empty dashboard

resources/js/components/
  calls/call-log-table.tsx                  ← paginated table with filters
  calls/audio-player.tsx                    ← inline expandable WAV player
  stats/stats-bar.tsx                       ← 4 summary stat cards
  stats/call-volume-chart.tsx               ← bar chart (last 7 days)
  stats/top-callers.tsx                     ← ranked caller list
  drive/drive-switcher.tsx                  ← header: Switch Drive + Refresh buttons
```

---

## Dummy Data

```
storage/app/dummy/
  log_panggilan.csv          ← ~20 rows spanning multiple days, including PRIVATE NUMBER entries
  20261025_143000_081234567890.WAV   ← minimal 1-second silent WAV committed to the repo
```

The dummy WAV file is a real (but silent) WAV committed directly to the repository so tests and manual verification work without any generation step.

---

## NativePHP Compatibility Notes

- SQLite is the database — no external DB server required. Works perfectly in a packaged desktop app.
- WAV file streaming uses the local filesystem path from session — works offline, no CDN or cloud storage needed.
- Drive scanning (`/media`, `/mnt`, `/run/media`) will need a Windows equivalent (`DriveInfo` or reading drive letters) when packaging for Windows. This is deferred to the NativePHP packaging phase; the `DriveService` interface is designed to make this swap easy.
- The `VOICE_LOGGER_SOURCE` env var can be baked into the NativePHP build config.

---

## Testing

All tests run with `VOICE_LOGGER_SOURCE=dummy`.

```
tests/Feature/Drive/DriveSelectionTest.php
  - authenticated user sees drive list
  - selecting valid drive triggers CSV import and stores path in session
  - redirects to dashboard after successful selection
  - unauthenticated user redirected to login
  - EnsureDriveSelected redirects to /drive/select when no drive in session

tests/Feature/Drive/DriveRefreshTest.php
  - refresh re-imports CSV and returns updated row count
  - refresh requires drive to be selected

tests/Feature/Calls/CallLogTest.php
  - returns call_logs rows with correct fields after import
  - filters by date range
  - filters by phone number (partial match)
  - returns empty when drive has no CSV (zero rows imported)

tests/Feature/Calls/StatsTest.php
  - returns correct today/week/month totals
  - returns private number count
  - returns top callers list
  - returns call volume grouped by day

tests/Feature/Recordings/RecordingStreamTest.php
  - streams WAV file successfully
  - returns 404 for missing file
  - rejects filename with path traversal (..)
```

---

## Verification

1. Run `composer run dev` to start the app
2. Log in → should redirect to `/drive/select`
3. Select "Dummy Data" → CSV imported into SQLite → redirected to `/dashboard`
4. Verify stats bar shows counts, chart renders, top callers list populated
5. Search/filter call log table
6. Click ▶ Play on a row → inline audio player appears and plays the WAV
7. Click "Switch Drive" → returns to drive selection without logout
8. Click "Refresh" → re-imports CSV, dashboard reloads with fresh data
9. Run `php artisan test --compact` — all tests pass

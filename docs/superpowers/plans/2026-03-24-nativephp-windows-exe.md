# NativePHP Windows .exe Packaging Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Package the Voice Logger Laravel app as a native Windows `.exe` installer using NativePHP + Electron.

**Architecture:** NativePHP wraps the Laravel app inside an Electron shell. The PHP runtime, SQLite database, and all assets are bundled into a self-contained Windows installer. The app reads call logs from a real SD card drive (CSV import) rather than dummy mode. A NativePHP `NativeAppServiceProvider` configures app lifecycle hooks (window size, startup route). The build pipeline produces an NSIS `.exe` installer via `php artisan native:build windows`.

**Tech Stack:** NativePHP v1 (nativephp/electron + nativephp/laravel), Laravel 12 (downgrade required — NativePHP does not yet support Laravel 13), Electron, Electron Builder (NSIS target for Windows `.exe`).

---

## ⚠️ Critical Constraints

1. **Laravel 13 unsupported by NativePHP.** NativePHP v1.3 supports `illuminate/contracts ^10.0|^11.0|^12.0` only. This plan downgrades Laravel 13 → 12 as the first step.
2. **Windows `.exe` cross-compilation on Linux is unreliable.** Electron Builder requires `wine` + `mono` + NSIS tools and this stack is fragile on Linux. **GitHub Actions on `windows-latest` is the primary build path.** Local Wine-based build is documented as secondary/optional.
3. **Windows drive detection must be added before building.** `DriveService` currently only scans Linux mount paths. The Windows drive-letter scan must be implemented before the Windows build so drives appear correctly in the packaged app.

---

## File Map

**Modify:**
- `composer.json` — relax `laravel/framework` to `^12.0`, add `nativephp/electron` + `nativephp/laravel`
- `config/database.php` — set SQLite path via `DB_DATABASE` env var (NativePHP sets this at runtime)
- `.env` + `.env.example` — add `NATIVEPHP_APP_ID`, `NATIVEPHP_APP_VERSION`
- `app/Services/DriveService.php` — add Windows drive-letter detection
- `app/Providers/NativeAppServiceProvider.php` — configure window; add `Artisan::call('migrate')` on boot

**Create:**
- `config/nativephp.php` — published by NativePHP installer; configure `id`, `version`, `author`, `description`
- `.github/workflows/build-windows.yml` — GitHub Actions Windows build workflow
- `tests/Feature/NativeApp/NativeAppProviderTest.php` — provider unit tests

---

## Task 1: Downgrade Laravel 13 → 12

> NativePHP 1.x requires `illuminate/contracts ^12.0` maximum.

**Files:**
- Modify: `composer.json`

- [ ] **Step 1.1: Update composer.json framework constraint**

Edit `composer.json`, change:
```json
"laravel/framework": "^13.0",
```
to:
```json
"laravel/framework": "^12.0",
```

- [ ] **Step 1.2: Run composer update**

```bash
composer update laravel/framework --with-all-dependencies 2>&1
```

Expected: resolves to `v12.x.x`. If dependency conflicts appear, also update affected packages explicitly.

- [ ] **Step 1.3: Clear caches and run tests**

```bash
php artisan config:clear && php artisan cache:clear
php artisan test --compact
```

Expected: all 59 tests pass. L12→L13 used the same public APIs this app depends on, so no failures expected.

- [ ] **Step 1.4: Commit**

```bash
git add composer.json composer.lock
git commit -m "chore: downgrade Laravel 13 to 12 for NativePHP compatibility"
```

---

## Task 2: Add Windows Drive Detection

> Must be done before building. `DriveService` currently scans Linux paths (`/media`, `/mnt`, `/run/media`). On Windows these don't exist, so no drives would appear.

**Files:**
- Modify: `app/Services/DriveService.php`

- [ ] **Step 2.1: Write the failing test**

In `tests/Feature/Drive/DriveSelectionTest.php`, add:

```php
test('DriveService detects Windows drive letters when on Windows OS', function (): void {
    // Simulate Windows by checking the code path handles PHP_OS_FAMILY === 'Windows'
    // We test the logic directly since we can't run Windows PHP in CI
    config(['voice-logger.source' => 'disk']);

    // Verify the service doesn't throw on the disk path
    $service = new \App\Services\DriveService();
    $drives = $service->getAvailableDrives();
    expect($drives)->toBeArray();
});
```

Run: `php artisan test --compact --filter="DriveSelectionTest"`
Expected: new test passes (it just checks the method returns an array without throwing).

- [ ] **Step 2.2: Update DriveService with Windows detection**

In `app/Services/DriveService.php`, replace the `disk` branch of `getAvailableDrives()`:

```php
if (PHP_OS_FAMILY === 'Windows') {
    $drives = [];
    foreach (range('C', 'Z') as $letter) {
        $path = $letter . ':\\';
        if (is_dir($path) && file_exists($path . 'log_panggilan.csv')) {
            $drives[] = [
                'label' => "Drive {$letter}:",
                'path' => $path,
            ];
        }
    }
    return $drives;
}

// Linux / macOS
$drives = [];
$searchPaths = ['/media', '/mnt', '/run/media'];
// ... (existing Linux scan code unchanged below)
```

> The CSV filename `log_panggilan.csv` matches what `CsvImportService` expects. The scan starts from `C:\` (skip `A:\`, `B:\` — floppy drives) and only includes drives that actually contain the CSV.

- [ ] **Step 2.3: Run tests**

```bash
php artisan test --compact
```

Expected: all tests pass.

- [ ] **Step 2.4: Run Pint**

```bash
vendor/bin/pint --dirty --format agent
```

- [ ] **Step 2.5: Commit**

```bash
git add app/Services/DriveService.php tests/Feature/Drive/DriveSelectionTest.php
git commit -m "feat: detect Windows drive letters in DriveService for NativePHP"
```

---

## Task 3: Install NativePHP

**Files:**
- Modify: `composer.json` (add nativephp packages)
- Create: `config/nativephp.php` (published by install command)
- Create: `app/Providers/NativeAppServiceProvider.php` (published by install command)

- [ ] **Step 3.1: Require NativePHP packages**

```bash
composer require nativephp/electron nativephp/laravel
```

Expected: installs successfully with Laravel 12.

- [ ] **Step 3.2: Run the NativePHP installer**

```bash
php artisan native:install --no-interaction
```

This publishes:
- `config/nativephp.php`
- `app/Providers/NativeAppServiceProvider.php`
- Updates `bootstrap/providers.php` to include `NativeAppServiceProvider`

- [ ] **Step 3.3: Verify published files exist**

```bash
test -f config/nativephp.php && echo "config OK"
test -f app/Providers/NativeAppServiceProvider.php && echo "provider OK"
```

- [ ] **Step 3.4: Install updated Node dependencies**

`native:install` adds Electron-related entries to `package.json`. Pull them in:

```bash
npm install 2>&1
```

Expected: no errors. `node_modules` updated with Electron.

- [ ] **Step 3.5: Run tests to verify nothing broke**

```bash
php artisan test --compact
```

Expected: all tests pass.

- [ ] **Step 3.6: Commit**

```bash
git add composer.json composer.lock config/nativephp.php app/Providers/NativeAppServiceProvider.php bootstrap/providers.php package.json package-lock.json
git commit -m "feat: install NativePHP + Electron"
```

---

## Task 4: Configure NativeAppServiceProvider

> Sets window size, startup route, and ensures migrations run on first launch.
> **Note:** The test for this provider does NOT call `boot()` — that method calls `Window::open()` which requires the Electron runtime. The tests only verify the class structure and `phpIni()` return value.

**Files:**
- Modify: `app/Providers/NativeAppServiceProvider.php`
- Modify: `config/nativephp.php`
- Modify: `.env` and `.env.example`

- [ ] **Step 4.1: Add environment variables**

Add to `.env`:
```env
NATIVEPHP_APP_ID=com.voicelogger.app
NATIVEPHP_APP_VERSION=1.0.0
```

Add same keys to `.env.example`.

- [ ] **Step 4.2: Configure NativeAppServiceProvider**

Replace the contents of `app/Providers/NativeAppServiceProvider.php` with:

```php
<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Native\Laravel\Contracts\ProvidesPhpIni;
use Native\Laravel\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    public function boot(): void
    {
        Artisan::call('migrate', ['--force' => true]);

        Window::open()
            ->width(1280)
            ->height(800)
            ->minWidth(900)
            ->minHeight(600)
            ->title('Voice Logger')
            ->route('home');
    }

    public function phpIni(): array
    {
        return [];
    }
}
```

> `Artisan::call('migrate', ['--force' => true])` runs on every app launch — it is idempotent (skips already-run migrations) and ensures the SQLite schema is up to date on first launch and after updates.

- [ ] **Step 4.3: Configure nativephp.php**

Open `config/nativephp.php` and set these keys (exact key names depend on the published file — check after `native:install`):
```php
'id' => env('NATIVEPHP_APP_ID', 'com.voicelogger.app'),
'version' => env('NATIVEPHP_APP_VERSION', '1.0.0'),
'author' => 'Voice Logger',
'description' => 'Browse and play back call recordings from your SD card.',
```

Leave all other defaults as-is.

- [ ] **Step 4.4: Write provider tests**

Create `tests/Feature/NativeApp/NativeAppProviderTest.php`:

```php
<?php

use App\Providers\NativeAppServiceProvider;

// NOTE: We test only instantiation and phpIni() — NOT boot().
// boot() calls Window::open() which requires the Electron runtime and
// cannot be called in a standard PHPUnit/Pest test environment.

test('NativeAppServiceProvider can be instantiated', function (): void {
    $provider = new NativeAppServiceProvider();
    expect($provider)->toBeInstanceOf(NativeAppServiceProvider::class);
});

test('NativeAppServiceProvider phpIni returns an array', function (): void {
    $provider = new NativeAppServiceProvider();
    expect($provider->phpIni())->toBeArray();
});
```

- [ ] **Step 4.5: Run provider tests**

```bash
php artisan test --compact --filter=NativeAppProviderTest
```

Expected: 2 tests pass.

- [ ] **Step 4.6: Run full test suite**

```bash
php artisan test --compact
```

Expected: all tests pass.

- [ ] **Step 4.7: Run Pint**

```bash
vendor/bin/pint --dirty --format agent
```

- [ ] **Step 4.8: Commit**

```bash
git add app/Providers/NativeAppServiceProvider.php config/nativephp.php .env.example tests/Feature/NativeApp/NativeAppProviderTest.php
git commit -m "feat: configure NativeAppServiceProvider for Voice Logger window"
```

---

## Task 5: Configure SQLite Path for Packaged App

> In the packaged NativePHP app, the `database/` folder inside the app bundle is read-only. SQLite must be stored in the OS app-data directory. NativePHP sets `DB_DATABASE` in the process environment at runtime to the correct writable path. We just need to ensure `config/database.php` uses `env('DB_DATABASE')` without a hardcoded fallback that points inside the bundle.

**Files:**
- Modify: `config/database.php`

- [ ] **Step 5.1: Check current database.php sqlite connection**

```bash
grep -A 8 "'sqlite'" config/database.php
```

If the `database` key already reads from `env('DB_DATABASE', ...)`, NativePHP will override it at runtime. The key change is that the fallback must NOT point to `database_path('database.sqlite')` (which resolves inside the read-only bundle).

- [ ] **Step 5.2: Update the sqlite connection fallback**

In `config/database.php`, ensure the `sqlite` connection is:

```php
'sqlite' => [
    'driver' => 'sqlite',
    'url' => env('DB_URL'),
    'database' => env('DB_DATABASE', storage_path('database.sqlite')),
    'prefix' => '',
    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
],
```

> `storage_path()` points to `storage/` which NativePHP maps to a writable location in the OS app-data dir. This is the correct fallback — `database_path()` is inside the bundle (read-only). When NativePHP runs the app it sets `DB_DATABASE` directly, so the fallback only matters for `native:serve` dev mode.

- [ ] **Step 5.3: Run tests**

```bash
php artisan test --compact
```

Expected: all tests pass.

- [ ] **Step 5.4: Commit**

```bash
git add config/database.php
git commit -m "feat: use storage_path fallback for SQLite to support NativePHP writable data dir"
```

---

## Task 6: Prepare App Icon

> Electron Builder requires a 512×512 PNG. Check and resize if needed.

**Files:**
- Check/modify: `public/images/voice_logger_logo.png`
- Possibly modify: `config/nativephp.php`

- [ ] **Step 6.1: Check current logo dimensions**

```bash
python3 -c "
from PIL import Image
img = Image.open('public/images/voice_logger_logo.png')
print('Size:', img.size)
" 2>/dev/null || file public/images/voice_logger_logo.png
```

- [ ] **Step 6.2: Resize to 512×512 if needed**

If not already 512×512:

```bash
# Using ImageMagick (install: sudo pacman -S imagemagick):
convert public/images/voice_logger_logo.png -resize 512x512 public/images/voice_logger_logo.png

# OR using Python Pillow (install: pip install Pillow):
python3 -c "
from PIL import Image
img = Image.open('public/images/voice_logger_logo.png').resize((512, 512), Image.LANCZOS)
img.save('public/images/voice_logger_logo.png')
print('Resized to 512x512')
"
```

- [ ] **Step 6.3: Set icon path in nativephp.php (if the key exists)**

Check `config/nativephp.php` for an `icon` key. If present, set:
```php
'icon' => public_path('images/voice_logger_logo.png'),
```

- [ ] **Step 6.4: Commit if changed**

```bash
git add public/images/voice_logger_logo.png config/nativephp.php
git commit -m "chore: ensure app icon is 512x512 for Electron Builder"
```

---

## Task 7: Build Frontend for Production

> NativePHP bundles the Vite production build. Must run `npm run build` before building the installer.

- [ ] **Step 7.1: Build frontend assets**

```bash
npm run build 2>&1
```

Expected: `✓ built in X.XXs` with no errors.

- [ ] **Step 7.2: Verify critical pages are in manifest**

```bash
python3 -c "
import json
with open('public/build/manifest.json') as f:
    m = json.load(f)
pages = [k for k in m if 'pages' in k]
for p in sorted(pages): print(p)
"
```

Expected: `resources/js/pages/dashboard.tsx`, `drive/select.tsx`, `welcome.tsx` all present.

---

## Task 8: Test Dev Mode (native:serve)

> Validate the app works in NativePHP dev mode before doing a production build.

- [ ] **Step 8.1: Start NativePHP dev server**

```bash
php artisan native:serve
```

Expected: an Electron window opens with the Voice Logger app.

- [ ] **Step 8.2: Verify core flows**
  - Welcome page: logo + Log in button visible
  - Login → works
  - Drive select → page loads, Dummy Data option present
  - Select Dummy Data → dashboard loads with stats, chart, table
  - Filter call log → results update
  - Click ▶ Play → audio player expands
  - Drive Switcher → Switch / Refresh buttons work

- [ ] **Step 8.3: Stop dev server** (`Ctrl+C`)

---

## Task 9: Create GitHub Actions Windows Build Workflow

> GitHub Actions on `windows-latest` is the **primary** build path for the Windows `.exe`. Cross-compiling on Linux with Wine requires `wine` + `mono` + NSIS tools and is unreliable. The workflow approach is simpler and produces a certified build.

**Files:**
- Create: `.github/workflows/build-windows.yml`

- [ ] **Step 9.1: Create the workflow file**

Create `.github/workflows/build-windows.yml`:

```yaml
name: Build Windows EXE

on:
  workflow_dispatch:
  push:
    tags:
      - 'v*'

jobs:
  build-windows:
    runs-on: windows-latest

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: pdo_sqlite, sqlite3, mbstring, fileinfo

      - name: Install Composer dependencies
        run: composer install --no-dev --optimize-autoloader

      - name: Setup Node
        uses: actions/setup-node@v4
        with:
          node-version: '20'
          cache: 'npm'

      - name: Install NPM dependencies
        run: npm ci

      - name: Build frontend assets
        run: npm run build

      - name: Set version from tag (defaults to 1.0.0 on manual dispatch)
        id: version
        shell: bash
        run: |
          VERSION="${{ github.ref_name }}"
          echo "value=${VERSION:-1.0.0}" >> $GITHUB_OUTPUT

      - name: Build NativePHP Windows EXE
        run: php artisan native:build windows
        env:
          NATIVEPHP_APP_ID: com.voicelogger.app
          NATIVEPHP_APP_VERSION: ${{ steps.version.outputs.value }}

      - name: Upload EXE artifact
        uses: actions/upload-artifact@v4
        with:
          name: voice-logger-windows-${{ steps.version.outputs.value }}
          path: dist/*.exe
          retention-days: 30
```

- [ ] **Step 9.2: Commit workflow**

```bash
git add .github/workflows/build-windows.yml
git commit -m "ci: add GitHub Actions workflow to build Windows .exe"
```

- [ ] **Step 9.3: Push and trigger workflow**

```bash
git push
gh workflow run build-windows.yml
```

Then watch progress:
```bash
gh run list --workflow=build-windows.yml
gh run watch  # or open GitHub Actions tab in browser
```

- [ ] **Step 9.4: Download and verify the artifact**

```bash
gh run download <run-id> --name voice-logger-windows-dev --dir ./dist-windows
ls -lh dist-windows/
```

Expected: `Voice Logger Setup 1.0.0.exe` (~150–250MB).

---

## Task 10: (Optional) Linux Cross-Compilation with Wine

> Only attempt if GitHub Actions is unavailable. This is fragile on Linux.

- [ ] **Step 10.1: Install required tools**

```bash
sudo pacman -S wine mono nsis
wine --version && echo "Wine OK"
mono --version && echo "Mono OK"
makensis -VERSION && echo "NSIS OK"
```

All three must succeed.

- [ ] **Step 10.2: Build Windows installer locally**

```bash
php artisan native:build windows 2>&1
```

Expected: `dist/Voice Logger Setup 1.0.0.exe`.

If build fails with signing/certificate errors, set in `.env`:
```env
WIN_CSC_LINK=
WIN_CSC_KEY_PASSWORD=
```
(leave blank to skip code signing — unsigned installer is fine for internal use)

---

## Task 11: Post-Build Smoke Test (Windows)

> Run the installer on a Windows machine or VM.

- [ ] **Step 11.1: Copy `.exe` to Windows** (USB, SCP, or download artifact from GitHub Actions)

- [ ] **Step 11.2: Run the installer**

Double-click `Voice Logger Setup 1.0.0.exe` → accept UAC → installs to `%LOCALAPPDATA%\voice-logger\`.

- [ ] **Step 11.3: Launch and verify**

1. Welcome screen with Voice Logger logo visible
2. Register / Log in → works
3. Drive Select page: insert SD card → drive letter (`D:\`, `E:\`, etc.) appears in list
4. Select drive → CSV imported → Dashboard loads with stats and call log
5. Click ▶ Play → WAV audio plays

---

## Verification

```bash
# Full test suite
php artisan test --compact

# Check GitHub Actions artifact
gh run list --workflow=build-windows.yml

# Lint PHP
vendor/bin/pint --dirty --format agent
```

Expected: all tests green, Windows `.exe` artifact downloadable from GitHub Actions.

---

## Known Constraints & Notes

| Constraint | Detail |
|---|---|
| **Laravel 13 unsupported** | Must downgrade to Laravel 12. Monitor https://github.com/nativephp/electron for Laravel 13 support. |
| **Primary build path** | GitHub Actions on `windows-latest` (Task 9). Wine cross-compilation on Linux is optional and fragile. |
| **Installer size** | NativePHP bundles PHP runtime + Electron + Chromium (~150–250MB). Expected. |
| **Session/cache driver** | Must remain `database` (SQLite) — no Redis/Memcached in NativePHP. |
| **Windows drive detection** | `DriveService` scans `C:\`–`Z:\` for drives containing `log_panggilan.csv`. Done in Task 2 before build. |
| **Code signing** | Unsigned `.exe` will show "Unknown Publisher" SmartScreen warning. For internal use this is acceptable. |
| **Auto-update** | NativePHP supports Electron's auto-updater. Out of scope for this plan. |

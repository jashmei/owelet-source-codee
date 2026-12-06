<?php

namespace App\Services;

use App\Exceptions\HandoffExportException;
use App\Models\ClaudeAccount;
use App\Models\SessionHandoff;
use FilesystemIterator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;
use ZipArchive;

/**
 * Builds the handoff ZIP in storage/app/handoffs (never inside public/, so it cannot be fetched by URL).
 *
 * What goes in: only files from an allow-list of project folders and file types, minus anything that looks
 * like a secret; every text is passed through a redactor; customer data is reduced to anonymous ids and totals.
 * What never goes in: .env files, keys, certificates, databases, logs, vendor, node_modules, storage, symlinks.
 * Conversation history is included only when the app was given it (notes file or $notes['conversation']).
 *
 * The ZIP is built under a temporary name, re-opened and checked, then renamed - a half-written ZIP is never
 * left under a real name. It restores nothing about Claude's private chat state; it carries exported context and
 * resume instructions only.
 */
class ClaudeContextExporter
{
    public const MAX_FILE_BYTES  = 200000;     // one project file
    public const MAX_TOTAL_BYTES = 15000000;   // all project files together
    public const MAX_FILES       = 600;
    public const MAX_NOTE_BYTES  = 200000;     // one notes field / the conversation
    public const MAX_TX_ROWS     = 100;

    private const ROOT_DIRS = ['app', 'config', 'routes', 'database/migrations', 'database/seeders', 'database/factories',
        'resources/views', 'resources/js', 'resources/css', 'tests', 'docs'];

    private const ROOT_FILES = ['README.md', 'CLAUDE.md', 'AGENTS.md', 'PHASES.md', 'PROGRESS.md', 'PROJECT_PROGRESS.md',
        'DEPLOYMENT.md', 'composer.json', 'package.json', 'phpunit.xml', 'vite.config.js', '.env.example', '.env.production.example'];

    private const ALLOWED_EXT = ['php', 'md', 'json', 'js', 'css', 'txt', 'xml', 'yml', 'yaml'];

    private const SAFE_ENV_EXAMPLES = ['.env.example', '.env.production.example'];

    private const BLOCKED_DIRS = ['vendor', 'node_modules', '.git', 'storage', '.ssh', '.aws', 'bootstrap/cache', 'public'];

    private const BLOCKED_EXT = ['pem', 'key', 'p12', 'pfx', 'crt', 'cer', 'sqlite', 'sqlite3', 'db', 'sql', 'log', 'zip', 'gz', 'tar', 'bak'];

    private const BLOCKED_NAMES = ['auth.json', '.npmrc', '.htpasswd', '.netrc', 'id_rsa', 'id_ed25519'];

    private string $base;
    private string $outDir;

    public function __construct(private LedgerService $ledger, ?string $basePath = null, ?string $outputDir = null)
    {
        $this->base   = rtrim($basePath ?? base_path(), '/\\');
        $this->outDir = rtrim($outputDir ?? storage_path('app/handoffs'), '/\\');
    }

    public function directory(): string
    {
        return $this->outDir;
    }

    /** Full path of a handoff's ZIP, or null when the file is missing or the stored name is not a plain file name. */
    public function path(SessionHandoff $handoff): ?string
    {
        $name = (string) $handoff->zip_filename;
        if ($name === '' || basename($name) !== $name || !str_ends_with($name, '.zip')) {
            return null;
        }
        $path = $this->outDir . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public function latestReady(ClaudeAccount $account): ?SessionHandoff
    {
        return $account->handoffs()->where('status', SessionHandoff::STATUS_READY)->orderByDesc('id')->get()
            ->first(fn (SessionHandoff $h) => $this->path($h) !== null);
    }

    public function ensureHandoff(ClaudeAccount $account, array $notes = [], bool $force = false): SessionHandoff
    {
        return Cache::lock('claude-handoff-export:' . $account->id, 180)->block(60, function () use ($account, $notes, $force) {
            $account = $account->fresh() ?? throw new HandoffExportException('Claude account no longer exists.');

            if (!$force && ($existing = $this->latestReady($account)) && $existing->token_count_at_export >= $this->neededTokens($account)) {
                return $existing;
            }

            return $this->build($account, $notes + $this->loadNotes());
        });
    }

    /** An export made at or after this many tokens already covers the current state. */
    private function neededTokens(ClaudeAccount $account): int
    {
        $used = (int) $account->used_tokens;
        if ($account->quota_limit <= 0) {
            return $used;
        }
        $threshold = (int) ceil($account->quota_limit * ClaudeTokenMonitor::thresholdPercent() / 100);

        return min($threshold, $used);
    }

    /* ------------------------------------------------------------------ build */

    public function build(ClaudeAccount $account, array $notes = []): SessionHandoff
    {
        $this->prepareDirectory();

        $tmp   = $this->outDir . DIRECTORY_SEPARATOR . '.building-' . bin2hex(random_bytes(6)) . '.zip';
        $final = null;

        try {
            $secrets = $this->knownSecrets();
            [$files, $skipped] = $this->collectFiles($secrets);
            $notes   = $this->cleanNotes($notes, $secrets);

            $entries = [];
            $entries['01_project_overview.md']     = $this->overviewMd();
            $entries['02_status_and_next_steps.md'] = $this->statusMd($notes);
            $entries['03_database_schema.md']      = $this->schemaMd();
            $entries['04_pending_transactions.md'] = $this->transactionsMd();
            $entries['05_issues_and_testing.md']   = $this->issuesMd($notes);
            if (($notes['conversation'] ?? '') !== '') {
                $entries['conversation_history.md'] = "# Conversation history supplied to the app\n\n" . $notes['conversation'] . "\n";
            }
            foreach ($files as $rel => $content) {
                $entries['project_files/' . $rel] = $content;
            }
            $entries['summary_context.md'] = $this->summaryMd($account, $notes, array_keys($files));
            $entries['manifest.json']      = $this->manifestJson($account, $entries, $skipped);

            $this->writeZip($tmp, $entries);
            $this->verifyZip($tmp, array_keys($entries));

            $final = $this->outDir . DIRECTORY_SEPARATOR . sprintf('owelet_handoff_%d_%s_%s.zip', $account->id, now()->format('Ymd_His'), bin2hex(random_bytes(4)));
            if (!@rename($tmp, $final)) {
                throw new HandoffExportException('Could not store the handoff ZIP.');
            }

            try {
                return SessionHandoff::create([
                    'claude_account_id'     => $account->id,
                    'zip_filename'          => basename($final),
                    'token_count_at_export' => (int) $account->used_tokens,
                    'status'                => SessionHandoff::STATUS_READY,
                ]);
            } catch (Throwable $e) {
                @unlink($final);
                throw new HandoffExportException('Could not record the handoff.', 0, $e);
            }
        } catch (HandoffExportException $e) {
            @unlink($tmp);
            throw $e;
        } catch (Throwable $e) {
            @unlink($tmp);
            Log::error('Handoff export failed.', ['claude_account_id' => $account->id, 'error' => get_class($e)]);
            throw new HandoffExportException('The handoff ZIP could not be built.', 0, $e);
        }
    }

    private function prepareDirectory(): void
    {
        if (!is_dir($this->outDir) && !@mkdir($this->outDir, 0775, true) && !is_dir($this->outDir)) {
            throw new HandoffExportException('The handoff folder could not be created.');
        }
        if (!is_writable($this->outDir)) {
            throw new HandoffExportException('The handoff folder is not writable.');
        }
    }

    private function writeZip(string $path, array $entries): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new HandoffExportException('Could not create the ZIP file.');
        }
        foreach ($entries as $name => $content) {
            if (!$zip->addFromString($name, (string) $content)) {
                $zip->close();
                throw new HandoffExportException('Could not add a file to the ZIP.');
            }
        }
        if (!$zip->close()) {
            throw new HandoffExportException('Could not finish writing the ZIP (disk full?).');
        }
    }

    /** Re-opens the finished ZIP and checks every expected entry is there. */
    private function verifyZip(string $path, array $expected): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true || $zip->numFiles !== count($expected)) {
            throw new HandoffExportException('The finished ZIP failed its check.');
        }
        foreach ($expected as $name) {
            if ($zip->locateName($name) === false) {
                $zip->close();
                throw new HandoffExportException('The finished ZIP failed its check.');
            }
        }
        $zip->close();
    }

    /* ------------------------------------------------------------------ files */

    /** @return array{0: array<string,string>, 1: array<string,string>}  [relative path => redacted text], [path => reason skipped] */
    private function collectFiles(array $secrets): array
    {
        $baseReal = realpath($this->base);
        $files = $skipped = [];
        if ($baseReal === false) {
            return [$files, ['(project)' => 'project folder not found']];
        }

        $candidates = [];
        foreach (self::ROOT_FILES as $name) {
            $candidates[$name] = $baseReal . DIRECTORY_SEPARATOR . $name;
        }
        foreach (self::ROOT_DIRS as $dir) {
            $full = $baseReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (!is_dir($full) || is_link($full)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $info) {
                $candidates[ltrim(str_replace('\\', '/', substr($info->getPathname(), strlen($baseReal))), '/')] = $info->getPathname();
            }
        }
        ksort($candidates);

        $total = 0;
        foreach ($candidates as $rel => $path) {
            if (!is_file($path)) {
                continue;   // missing optional files are simply not included
            }
            if (is_link($path)) {
                $skipped[$rel] = 'symlink';
                continue;
            }
            $real = realpath($path);
            if ($real === false || !str_starts_with($real, $baseReal . DIRECTORY_SEPARATOR)) {
                $skipped[$rel] = 'outside project';
                continue;
            }
            if (!preg_match('#^[A-Za-z0-9._/\-]+$#', $rel) || strlen($rel) > 180) {
                $skipped[$rel] = 'unusual file name';   // would be refused by the importer, so never exported
                continue;
            }
            if (self::isSensitivePath($rel)) {
                $skipped[$rel] = 'sensitive file';
                continue;
            }
            if (!in_array(strtolower(pathinfo($rel, PATHINFO_EXTENSION)), self::ALLOWED_EXT, true) && !in_array(basename($rel), self::SAFE_ENV_EXAMPLES, true)) {
                $skipped[$rel] = 'file type not allowed';
                continue;
            }
            $size = filesize($real);
            if ($size === false || $size > self::MAX_FILE_BYTES) {
                $skipped[$rel] = 'too large';
                continue;
            }
            if (count($files) >= self::MAX_FILES || $total + $size > self::MAX_TOTAL_BYTES) {
                $skipped[$rel] = 'export size limit';
                continue;
            }
            $text = @file_get_contents($real);
            if ($text === false || str_contains($text, "\0")) {
                $skipped[$rel] = 'unreadable or binary';
                continue;
            }

            $files[$rel] = in_array(basename($rel), self::SAFE_ENV_EXAMPLES, true)
                ? self::redactEnvFile($text, $secrets)
                : self::redact($text, $secrets);
            $total += $size;
        }

        return [$files, $skipped];
    }

    /** True for any path that must never be exported (relative path, forward slashes). */
    public static function isSensitivePath(string $rel): bool
    {
        $rel  = strtolower(str_replace('\\', '/', $rel));
        $name = basename($rel);

        if (str_starts_with($name, '.env') && !in_array($name, self::SAFE_ENV_EXAMPLES, true)) {
            return true;
        }
        if (in_array($name, self::BLOCKED_NAMES, true) || in_array(pathinfo($name, PATHINFO_EXTENSION), self::BLOCKED_EXT, true)) {
            return true;
        }
        if (preg_match('/(secret|credential|private[_-]?key|id_rsa|id_ed25519)/', $name)) {
            return true;
        }
        foreach (self::BLOCKED_DIRS as $dir) {
            if ($rel === $dir || str_starts_with($rel, $dir . '/') || str_contains($rel, '/' . $dir . '/')) {
                return true;
            }
        }

        return false;
    }

    /* ------------------------------------------------------------------ redaction */

    /** Plain-text API keys of every registered account, so they are blanked even if they appear somewhere odd. */
    private function knownSecrets(): array
    {
        $out = [];
        try {
            foreach (ClaudeAccount::query()->get() as $a) {
                $key = (string) $a->api_key;
                if (strlen($key) >= 8) {
                    $out[] = $key;
                }
            }
        } catch (Throwable) {
            // an unreadable key just means nothing extra to blank; pattern redaction still runs
        }

        return $out;
    }

    public static function redact(string $text, array $secrets = []): string
    {
        foreach ($secrets as $secret) {
            $text = str_replace($secret, '[REDACTED_API_KEY]', $text);
        }
        $patterns = [
            '/-----BEGIN [A-Z ]*PRIVATE KEY-----.*?-----END [A-Z ]*PRIVATE KEY-----/s' => '[REDACTED_PRIVATE_KEY]',
            '/\bsk-ant-[A-Za-z0-9_\-]{8,}/'                                               => '[REDACTED_API_KEY]',
            '/\bsk-[A-Za-z0-9_\-]{20,}/'                                                  => '[REDACTED_API_KEY]',
            '/\bAKIA[0-9A-Z]{16}\b/'                                                      => '[REDACTED_AWS_KEY]',
            '/(Bearer\s+)[A-Za-z0-9._\-]{16,}/i'                                          => '$1[REDACTED_TOKEN]',
        ];

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $text);
    }

    /** For .env.example style files: keep the setting names, blank the value of anything that sounds secret. */
    public static function redactEnvFile(string $text, array $secrets = []): string
    {
        $text = (string) preg_replace(
            '/^(\s*[A-Z0-9_]*(?:KEY|SECRET|PASSWORD|PASSWD|TOKEN|PRIVATE|CREDENTIAL|DSN)[A-Z0-9_]*\s*=)[ \t]*[^\r\n#]+/m',
            '$1[REDACTED]',
            $text
        );

        return self::redact($text, $secrets);
    }

    /* ------------------------------------------------------------------ notes */

    public function loadNotes(): array
    {
        $path = storage_path('app/handoff_notes.json');
        if (!is_file($path) || filesize($path) > 1000000) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    private function cleanNotes(array $notes, array $secrets): array
    {
        $str = fn ($v) => is_string($v) ? self::redact(mb_substr($v, 0, self::MAX_NOTE_BYTES), $secrets) : '';
        $list = fn ($v) => is_array($v) ? array_values(array_filter(array_map(fn ($x) => is_string($x) ? $str($x) : '', array_slice($v, 0, 100)), fn ($x) => $x !== '')) : [];

        return [
            'current_task'     => $str($notes['current_task'] ?? ''),
            'next_steps'       => $list($notes['next_steps'] ?? []),
            'completed_phases' => $list($notes['completed_phases'] ?? []),
            'pending_phases'   => $list($notes['pending_phases'] ?? []),
            'issues'           => $list($notes['issues'] ?? []),
            'testing_status'   => $str($notes['testing_status'] ?? ''),
            'conversation'     => $str($notes['conversation'] ?? ''),
        ];
    }

    /* ------------------------------------------------------------------ generated documents */

    private function overviewMd(): string
    {
        $md  = "# Project overview\n\n";
        $md .= "- Application: " . config('app.name', 'OweLet') . " (a small-store utang / credit ledger with POS and SMS reminders)\n";
        $md .= "- Framework: Laravel " . app()->version() . ", PHP " . PHP_VERSION . "\n";
        $md .= "- Database: " . config('database.default') . "; queue: " . config('queue.default') . "; cache: " . config('cache.default') . "\n";
        $md .= "- Layers: Controllers (app/Http/Controllers) -> Form Requests -> Services (app/Services, app/Services/Sms) -> Eloquent models (app/Models); Blade views with hand-written CSS (public/css/style.css); strict CSP (no inline JavaScript).\n";
        $md .= "- Balances and interest are computed (InterestCalculator / LedgerService), never stored.\n";
        $md .= "- Single owner login (username + password); no roles.\n\n";
        $md .= "Read `project_files/README.md`, `project_files/PROJECT_PROGRESS.md` and `project_files/docs/` for the full picture. Source is under `project_files/`.\n";

        return $md;
    }

    private function statusMd(array $notes): string
    {
        $none = "_Not supplied to the app. Check `project_files/PROJECT_PROGRESS.md` and `project_files/PROGRESS.md`._\n";
        $list = fn (array $items) => $items === [] ? $none : implode("\n", array_map(fn ($i) => '- ' . $i, $items)) . "\n";

        return "# Implementation status and next steps\n\n"
            . "## Current task\n" . ($notes['current_task'] !== '' ? $notes['current_task'] . "\n" : $none)
            . "\n## Completed phases\n" . $list($notes['completed_phases'])
            . "\n## Pending phases\n" . $list($notes['pending_phases'])
            . "\n## Next exact steps\n" . $list($notes['next_steps']);
    }

    private function issuesMd(array $notes): string
    {
        $none = "_Not supplied to the app._\n";

        return "# Errors, unresolved issues and testing status\n\n"
            . "## Unresolved issues\n" . ($notes['issues'] === [] ? $none : implode("\n", array_map(fn ($i) => '- ' . $i, $notes['issues'])) . "\n")
            . "\n## Testing status\n" . ($notes['testing_status'] !== '' ? $notes['testing_status'] . "\n" : $none);
    }

    private function schemaMd(): string
    {
        $md = "# Database schema summary\n\nStructure only - no row data.\n";
        try {
            $tables = collect(Schema::getTables())->pluck('name')->sort()->values();
            foreach ($tables as $table) {
                $md .= "\n## {$table}\n";
                foreach (Schema::getColumns($table) as $c) {
                    $md .= "- `{$c['name']}` {$c['type']}" . (!empty($c['nullable']) ? ' NULL' : '') . "\n";
                }
                foreach (Schema::getIndexes($table) as $i) {
                    $md .= '- index `' . $i['name'] . '` (' . implode(', ', $i['columns']) . ')' . (!empty($i['unique']) ? ' UNIQUE' : '') . (!empty($i['primary']) ? ' PRIMARY' : '') . "\n";
                }
                foreach (Schema::getForeignKeys($table) as $f) {
                    $md .= '- foreign key (' . implode(', ', $f['columns']) . ') -> ' . $f['foreign_table'] . '(' . implode(', ', $f['foreign_columns']) . ")\n";
                }
            }
        } catch (Throwable) {
            $md .= "\n_Schema summary unavailable (database could not be read). See `project_files/database/migrations/`._\n";
        }

        return $md;
    }

    /** Open utang reduced to anonymous ids, amounts and dates: no names, phones, addresses or notes. */
    private function transactionsMd(): string
    {
        $md = "# Pending client transactions (summary)\n\nCustomer names, phone numbers, addresses and notes are deliberately left out. `C<n>` is the customer id, `U<n>` the utang id.\n\n";
        try {
            $open = $this->ledger->open()->sortBy('due_date')->values();
        } catch (Throwable) {
            return $md . "_Unavailable (database could not be read)._\n";
        }

        $overdue = $open->filter(fn ($r) => $r->status === 'overdue');
        $md .= sprintf("- Open utang records: %d (total balance %s)\n- Overdue: %d (balance %s)\n- Customers with a balance: %d\n\n",
            $open->count(), number_format((float) $open->sum('balance'), 2),
            $overdue->count(), number_format((float) $overdue->sum('balance'), 2),
            $open->pluck('customer_id')->unique()->count());

        if ($open->isEmpty()) {
            return $md . "_No open utang._\n";
        }
        $md .= "| Utang | Customer | Balance | Due date | Status |\n|---|---|---:|---|---|\n";
        foreach ($open->take(self::MAX_TX_ROWS) as $r) {
            $md .= sprintf("| U%d | C%d | %s | %s | %s |\n", $r->id, $r->customer_id, number_format((float) $r->balance, 2), substr((string) $r->due_date, 0, 10), $r->status);
        }
        if ($open->count() > self::MAX_TX_ROWS) {
            $md .= "\n_... and " . ($open->count() - self::MAX_TX_ROWS) . " more not listed._\n";
        }

        return $md;
    }

    private function summaryMd(ClaudeAccount $account, array $notes, array $includedFiles): string
    {
        $next = $notes['next_steps'] !== [] ? implode("\n", array_map(fn ($s, $i) => ($i + 1) . '. ' . $s, $notes['next_steps'], array_keys($notes['next_steps']))) : '(none supplied - read 02_status_and_next_steps.md and project_files/PROJECT_PROGRESS.md, then ask me what to do next)';

        return "# Resume prompt - OweLet (Laravel)\n\n"
            . "_Exported " . now()->toDateTimeString() . " (" . config('app.timezone') . ") from Claude account \"{$account->account_name}\"; API tokens tracked at export: {$account->used_tokens}" . ($account->quota_limit > 0 ? " of {$account->quota_limit}" : '') . ".  (API usage through OweLet only - not claude.ai subscription usage.)_\n\n"
            . "## How to use this\n"
            . "Paste this file into a new Claude chat and attach the ZIP. **This restores exported project context only. It does not restore the previous chat's private memory or state.** Anything not in these files was not exported.\n\n"
            . "## Task\n"
            . "You are an expert Laravel developer continuing work on my existing `utang_laravel` (OweLet) project. Read these files first, in order: `02_status_and_next_steps.md`, `01_project_overview.md`, `03_database_schema.md`, `05_issues_and_testing.md`, then `project_files/PROJECT_PROGRESS.md`, `project_files/CLAUDE.md`, and the code relevant to the next step.\n\n"
            . "## Current task\n" . ($notes['current_task'] !== '' ? $notes['current_task'] : '(not supplied)') . "\n\n"
            . "## Next exact steps\n{$next}\n\n"
            . "## Rules\n"
            . "- Analyze the existing files before changing anything; do NOT rebuild the project; do not touch unrelated features, tables, UI or business logic.\n"
            . "- Follow the existing coding style; migrations are additive and guarded; keep the CSP (no inline JS).\n"
            . "- Work in small phases; give complete files; never claim something works unless it was run and tested.\n"
            . "- Never ask for or output secrets. `.env`, API keys and customer personal data are intentionally not in this ZIP.\n"
            . "- Customer data here is anonymized (see `04_pending_transactions.md`).\n\n"
            . "## Contents\n"
            . "- `01_`-`05_` generated summaries; `conversation_history.md` only if the app was given a conversation; `manifest.json` lists every file with a SHA-256.\n"
            . "- `project_files/` - " . count($includedFiles) . " source/doc files (secrets redacted).\n\n"
            . "## First reply\nConfirm what you understood in a few lines, list any gaps you noticed, then wait for my go-ahead before editing.\n";
    }

    private function manifestJson(ClaudeAccount $account, array $entries, array $skipped): string
    {
        $files = [];
        foreach ($entries as $name => $content) {
            $files[] = ['path' => $name, 'bytes' => strlen((string) $content), 'sha256' => hash('sha256', (string) $content)];
        }

        return json_encode([
            'format'          => 1,
            'generated_at'    => now()->toIso8601String(),
            'account_name'    => $account->account_name,
            'tokens_at_export' => (int) $account->used_tokens,
            'note'            => 'Exported context and resume instructions only. Does not restore Claude private conversation state. Contains no .env, API keys or passwords.',
            'files'           => $files,
            'skipped'         => $skipped,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}

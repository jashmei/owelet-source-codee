<?php

namespace App\Services;

use App\Exceptions\HandoffImportException;
use App\Models\ClaudeAccount;
use App\Models\SessionHandoff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use ZipArchive;

/**
 * Safely reads a handoff ZIP and stores its context.
 *
 * inspect(): strict, read-only checks. Nothing is written anywhere. A ZIP is accepted only if every entry has a
 * plain relative name (no "..", absolute paths, backslashes or symlinks), an allowed place and file type, is not a
 * secret-looking file, is listed in manifest.json with a matching SHA-256, and contains nothing that looks like a key.
 *
 * store(): never uses ZipArchive::extractTo(). Files are written one by one from memory into
 * storage/app/handoff_imports/<handoff id>/ only (never into app/, config/, .env or the database), PHP files get a
 * ".txt" suffix so they can never be run, and the whole step is all-or-nothing.
 */
class ClaudeHandoffImporter
{
    public const MAX_ENTRIES     = 700;
    public const MAX_ENTRY_BYTES = 250000;
    public const MAX_TOTAL_BYTES = 20000000;

    private const TOP_LEVEL = ['manifest.json', 'summary_context.md', '01_project_overview.md', '02_status_and_next_steps.md',
        '03_database_schema.md', '04_pending_transactions.md', '05_issues_and_testing.md', 'conversation_history.md'];

    private const ALLOWED_EXT = ['php', 'md', 'json', 'js', 'css', 'txt', 'xml', 'yml', 'yaml'];

    private const SAFE_ENV_EXAMPLES = ['.env.example', '.env.production.example'];

    private string $importsDir;

    public function __construct(private ClaudeContextExporter $exporter, ?string $importsDir = null)
    {
        $this->importsDir = rtrim($importsDir ?? storage_path('app/handoff_imports'), '/\\');
    }

    public function importsDirectory(): string
    {
        return $this->importsDir;
    }

    public function inspect(string $path): array
    {
        if (!is_file($path) || ($h = @fopen($path, 'rb')) === false) {
            throw new HandoffImportException('The uploaded file could not be read.');
        }
        $magic = fread($h, 4);
        fclose($h);
        if ($magic !== "PK\x03\x04") {
            throw new HandoffImportException('That file is not a valid ZIP.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true) {
            throw new HandoffImportException('That ZIP is damaged or not a valid ZIP.');
        }

        try {
            if ($zip->numFiles < 2 || $zip->numFiles > self::MAX_ENTRIES) {
                throw new HandoffImportException('That ZIP does not look like an OweLet handoff (wrong number of files).');
            }

            $entries = [];
            $seen = [];
            $declared = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                if ($st === false) {
                    throw new HandoffImportException('That ZIP is damaged.');
                }
                $name = (string) $st['name'];
                $this->checkName($name);

                if (str_ends_with($name, '/')) {
                    throw new HandoffImportException('Unexpected folder entry in the ZIP.');
                }
                if (isset($seen[strtolower($name)])) {
                    throw new HandoffImportException('The ZIP contains the same file twice.');
                }
                $seen[strtolower($name)] = true;

                $zip->getExternalAttributesIndex($i, $opsys, $attr);
                if ($opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000)) {
                    throw new HandoffImportException('The ZIP contains a link, which is not allowed.');
                }
                $this->checkAllowed($name);

                $declared += (int) $st['size'];
                if ((int) $st['size'] > self::MAX_ENTRY_BYTES || $declared > self::MAX_TOTAL_BYTES) {
                    throw new HandoffImportException('The ZIP is too big when unpacked.');
                }

                // Read at most one byte past the limit, so a lying size in the ZIP cannot make us load more.
                $content = $zip->getFromIndex($i, self::MAX_ENTRY_BYTES + 1);
                if ($content === false || strlen($content) > self::MAX_ENTRY_BYTES || str_contains($content, "\0")) {
                    throw new HandoffImportException('A file in the ZIP is too big, unreadable or not text.');
                }
                if (ClaudeContextExporter::redact($content) !== $content) {
                    throw new HandoffImportException('The ZIP contains something that looks like a secret key, so it was refused.');
                }
                $entries[$name] = $content;
            }
        } finally {
            $zip->close();
        }

        return ['entries' => $entries, 'manifest' => $this->checkManifest($entries)];
    }

    public function store(string $uploadedPath, array $inspection, string $accountName, string $apiKey, int $quota = 0): SessionHandoff
    {
        $handoffDir = $this->exporter->directory();
        $zipName = sprintf('imported_%s_%s.zip', now()->format('Ymd_His'), bin2hex(random_bytes(4)));
        $zipPath = $handoffDir . DIRECTORY_SEPARATOR . $zipName;
        $tmpDir  = $this->importsDir . DIRECTORY_SEPARATOR . '.tmp-' . bin2hex(random_bytes(6));

        try {
            foreach ([$handoffDir, $this->importsDir] as $dir) {
                if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new HandoffImportException('The import folder could not be created.');
                }
            }
            if (!@copy($uploadedPath, $zipPath)) {
                throw new HandoffImportException('The ZIP could not be stored.');
            }
            @chmod($zipPath, 0640);

            $this->writeEntries($tmpDir, $inspection['entries']);

            return DB::transaction(function () use ($accountName, $apiKey, $quota, $zipName, $inspection, $tmpDir) {
                $account = ClaudeAccount::create([
                    'account_name' => $accountName,
                    'api_key'      => $apiKey,
                    'quota_limit'  => max(0, $quota),
                    'used_tokens'  => 0,
                    'status'       => ClaudeAccount::STATUS_ACTIVE,
                ]);
                $handoff = SessionHandoff::create([
                    'claude_account_id'     => $account->id,
                    'zip_filename'          => $zipName,
                    'token_count_at_export' => max(0, (int) ($inspection['manifest']['tokens_at_export'] ?? 0)),
                    'status'                => SessionHandoff::STATUS_IMPORTED,
                ]);
                if (!@rename($tmpDir, $this->importsDir . DIRECTORY_SEPARATOR . $handoff->id)) {
                    throw new HandoffImportException('The imported context could not be saved.');
                }

                return $handoff;
            });
        } catch (Throwable $e) {
            $this->removeDir($tmpDir);
            @unlink($zipPath);
            if ($e instanceof HandoffImportException) {
                throw $e;
            }
            Log::error('Handoff import failed.', ['error' => get_class($e)]);   // never the message: it could echo the key
            throw new HandoffImportException('The handoff could not be imported.', 0, $e);
        }
    }

    /** Text of summary_context.md for a stored handoff ZIP, or null. */
    public function resumePrompt(SessionHandoff $handoff): ?string
    {
        $path = $this->exporter->path($handoff);
        if ($path === null) {
            return null;
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }
        $text = $zip->getFromName('summary_context.md', self::MAX_ENTRY_BYTES + 1);
        $zip->close();

        return ($text === false || strlen($text) > self::MAX_ENTRY_BYTES) ? null : $text;
    }

    /* ------------------------------------------------------------------ checks */

    private function checkName(string $name): void
    {
        $bad = $name === '' || strlen($name) > 200 || !preg_match('#^[A-Za-z0-9._/\-]+$#', $name) || str_starts_with($name, '/');
        if (!$bad) {
            foreach (explode('/', rtrim($name, '/')) as $part) {
                if ($part === '' || $part === '.' || $part === '..') {
                    $bad = true;
                    break;
                }
            }
        }
        if ($bad) {
            throw new HandoffImportException('The ZIP contains an unsafe file name, so it was refused.');
        }
    }

    private function checkAllowed(string $name): void
    {
        if (in_array($name, self::TOP_LEVEL, true)) {
            return;
        }
        if (!str_starts_with($name, 'project_files/')) {
            throw new HandoffImportException('The ZIP contains a file that does not belong in a handoff.');
        }
        $rel = substr($name, strlen('project_files/'));
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        $isEnvExample = in_array(basename($rel), self::SAFE_ENV_EXAMPLES, true);

        if (ClaudeContextExporter::isSensitivePath($rel) || (!in_array($ext, self::ALLOWED_EXT, true) && !$isEnvExample)) {
            throw new HandoffImportException('The ZIP contains a file type that is not allowed.');
        }
    }

    private function checkManifest(array $entries): array
    {
        foreach (['manifest.json', 'summary_context.md'] as $required) {
            if (!isset($entries[$required])) {
                throw new HandoffImportException('That ZIP is not an OweLet handoff (missing ' . $required . ').');
            }
        }
        $manifest = json_decode($entries['manifest.json'], true);
        if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1 || !is_array($manifest['files'] ?? null)) {
            throw new HandoffImportException('The handoff manifest is missing or not understood.');
        }

        $listed = [];
        foreach ($manifest['files'] as $f) {
            if (!is_array($f) || !is_string($f['path'] ?? null) || !is_string($f['sha256'] ?? null)) {
                throw new HandoffImportException('The handoff manifest is damaged.');
            }
            $listed[$f['path']] = $f['sha256'];
        }
        foreach ($entries as $name => $content) {
            if ($name === 'manifest.json') {
                continue;
            }
            if (!isset($listed[$name])) {
                throw new HandoffImportException('The ZIP contains a file that is not in its manifest, so it was refused.');
            }
            if (!hash_equals($listed[$name], hash('sha256', $content))) {
                throw new HandoffImportException('A file in the ZIP was changed after it was exported, so it was refused.');
            }
        }
        foreach (array_keys($listed) as $name) {
            if (!isset($entries[$name])) {
                throw new HandoffImportException('The ZIP is missing a file its manifest lists.');
            }
        }

        return $manifest;
    }

    /* ------------------------------------------------------------------ writing */

    private function writeEntries(string $dir, array $entries): void
    {
        if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new HandoffImportException('The import folder could not be created.');
        }
        $root = realpath($dir);

        foreach ($entries as $name => $content) {
            // PHP source becomes plain text so nothing imported can ever be executed.
            $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name) . (str_ends_with(strtolower($name), '.php') ? '.txt' : '');
            $parent = dirname($target);
            if (!is_dir($parent) && !@mkdir($parent, 0775, true) && !is_dir($parent)) {
                throw new HandoffImportException('The import folder could not be created.');
            }
            $realParent = realpath($parent);
            if ($realParent === false || ($realParent !== $root && !str_starts_with($realParent, $root . DIRECTORY_SEPARATOR))) {
                throw new HandoffImportException('The ZIP tried to write outside the import folder.');
            }
            if (@file_put_contents($target, $content, LOCK_EX) === false) {
                throw new HandoffImportException('A file could not be written (disk full?).');
            }
            @chmod($target, 0640);
        }
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir) || is_link($dir)) {
            return;
        }
        foreach (array_diff(scandir($dir) ?: [], ['.', '..']) as $f) {
            $p = $dir . DIRECTORY_SEPARATOR . $f;
            (is_dir($p) && !is_link($p)) ? $this->removeDir($p) : @unlink($p);
        }
        @rmdir($dir);
    }
}

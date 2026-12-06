<?php

namespace App\Http\Controllers;

use App\Exceptions\HandoffExportException;
use App\Exceptions\HandoffImportException;
use App\Http\Requests\ImportHandoffRequest;
use App\Models\ClaudeAccount;
use App\Models\SessionHandoff;
use App\Services\ClaudeApiClient;
use App\Services\ClaudeContextExporter;
use App\Services\ClaudeHandoffImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Claude handoff: download a progress ZIP, or import one and register the next Claude API account.
 *
 * Importing restores the exported project context and resume prompt only - it does not restore Claude's private
 * conversation state. The API key is encrypted by the model and is never returned, flashed or logged here.
 * Flash keys read by the dashboard card: claude_handoff_success / claude_handoff_error.
 */
class ClaudeHandoffController extends Controller
{
    public function exportHandoff(Request $request, ClaudeContextExporter $exporter): Response|RedirectResponse|JsonResponse
    {
        Gate::authorize('manage', ClaudeAccount::class);

        $account = ClaudeAccount::current();
        if (!$account) {
            return $this->fail($request, 'No Claude account is set up yet, so there is nothing to export.');
        }

        try {
            $handoff = $exporter->ensureHandoff($account, [], $request->boolean('fresh'));
            $path = $exporter->path($handoff);
            if ($path === null) {
                throw new HandoffExportException('The handoff file could not be found.');
            }
        } catch (HandoffExportException $e) {
            return $this->fail($request, $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Handoff export failed in controller.', ['error' => get_class($e)]);
            return $this->fail($request, 'The handoff ZIP could not be created. Please try again.');
        }

        return response()->download($path, $handoff->zip_filename, ['Content-Type' => 'application/zip']);
    }

    public function importHandoff(ImportHandoffRequest $request, ClaudeHandoffImporter $importer, ClaudeApiClient $client): RedirectResponse|JsonResponse
    {
        Gate::authorize('manage', ClaudeAccount::class);

        $file   = $request->file('handoff_zip');
        $apiKey = (string) $request->input('api_key');

        try {
            // 1. Read-only safety checks. Nothing is stored yet.
            $inspection = $importer->inspect($file->getRealPath());

            // 2. The new key must be accepted by the Claude API before anything is saved. "Could not tell" is NOT a pass.
            $check = $client->validateKey($apiKey);
            if ($check['valid'] !== true) {
                return $this->fail($request, $check['valid'] === false
                    ? 'The Claude API rejected that API key. Nothing was imported.'
                    : $check['reason'] . ' Nothing was imported; please try again.');
            }

            // 3. Save: account (key encrypted), handoff record, context files.
            $handoff = $importer->store($file->getRealPath(), $inspection, (string) $request->input('account_name'), $apiKey, (int) $request->input('quota_limit', 0));
        } catch (HandoffImportException $e) {
            return $this->fail($request, $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Handoff import failed in controller.', ['error' => get_class($e)]);
            return $this->fail($request, 'The handoff could not be imported.');
        }

        $message = 'Handoff imported. The project context and resume prompt are saved; Claude\'s private chat memory is not restored.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'resume_url' => route('claude.handoff.resume', $handoff)]);
        }

        return redirect()->route('dashboard')->with('claude_handoff_success', $message)->with('claude_handoff_resume', $handoff->id);
    }

    /** Download summary_context.md (the resume prompt) from a stored handoff ZIP. */
    public function resumePrompt(SessionHandoff $handoff, ClaudeHandoffImporter $importer): Response
    {
        Gate::authorize('manage', ClaudeAccount::class);

        $text = $importer->resumePrompt($handoff);
        abort_if($text === null, 404);

        return response($text, 200, [
            'Content-Type'        => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="summary_context.md"',
        ]);
    }

    private function fail(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return back()->with('claude_handoff_error', $message);
    }
}

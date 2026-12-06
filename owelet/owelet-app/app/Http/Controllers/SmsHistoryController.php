<?php

namespace App\Http\Controllers;

use App\Models\SmsLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SmsHistoryController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $f = $this->filters($request);

        if ($request->query('export') === 'csv') {
            return $this->csv($f);
        }

        $query = $this->query($f);

        // Totals for the whole filtered list (not just this page).
        $byStatus = (clone $query)->reorder()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $sent = (clone $query)->reorder()->where('status', SmsLog::SENT)
            ->get(['id', 'sent_at', 'created_at', 'method', 'sender_label', 'segments', 'unit_cost']);

        $texts       = (int) $sent->sum('segments');
        $cost        = round((float) $sent->sum(fn (SmsLog $l) => $l->estimatedCost() ?? 0), 2);
        $unknownCost = $sent->filter(fn (SmsLog $l) => $l->unit_cost === null)->count();

        $logs = $query->with(['customer', 'utang'])->paginate(25)->withQueryString();

        return view('sms.history', $f + [
            'logs'        => $logs,
            'byStatus'    => $byStatus,
            'total'       => (int) $byStatus->sum(),
            'texts'       => $texts,
            'cost'        => $cost,
            'unknownCost' => $unknownCost,
            'statuses'    => SmsLog::STATUSES,
            'hasFilter'   => ($f['status'] !== '' || $f['from'] !== '' || $f['to'] !== '' || $f['q'] !== ''),
        ]);
    }

    /** @return array{status:string, from:string, to:string, q:string} */
    private function filters(Request $request): array
    {
        $status = (string) $request->query('status', '');
        $from   = trim((string) $request->query('from', ''));
        $to     = trim((string) $request->query('to', ''));

        $from = is_valid_date($from) ? $from : '';
        $to   = is_valid_date($to) ? $to : '';
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];   // typed in the wrong order
        }

        return [
            'status' => array_key_exists($status, SmsLog::STATUSES) ? $status : '',
            'from'   => $from,
            'to'     => $to,
            'q'      => mb_substr(trim((string) $request->query('q', '')), 0, 60),
        ];
    }

    private function query(array $f)
    {
        $query = SmsLog::query();

        if ($f['status'] !== '') {
            $query->where('status', $f['status']);
        }
        if ($f['from'] !== '') {
            $query->where('created_at', '>=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $query->where('created_at', '<', date_offset(1, $f['to']) . ' 00:00:00');
        }
        if ($f['q'] !== '') {
            $like = '%' . like_escape($f['q']) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw("phone LIKE ? ESCAPE '!'", [$like])
                  ->orWhereHas('customer', fn ($c) => $c->whereRaw("full_name LIKE ? ESCAPE '!'", [$like]));
            });
        }

        return $query->orderByDesc('id');
    }

    private function csv(array $f): StreamedResponse
    {
        $name = 'owelet-sms-history-' . today_string() . '.csv';

        return response()->streamDownload(function () use ($f) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel shows the peso signs and accents correctly
            fputcsv($out, ['Date', 'Customer', 'Phone', 'Status', 'Sent from', 'Texts used', 'Estimated cost (PHP)', 'Attempts', 'Reason', 'Message']);

            $this->query($f)->with('customer')->chunkById(500, function ($rows) use ($out) {
                foreach ($rows as $l) {
                    fputcsv($out, array_map([$this, 'safeCell'], [
                        $l->created_at?->format('Y-m-d H:i'),
                        $l->customer?->full_name,
                        $l->phone,
                        $l->status_label,
                        $l->sender_display ?? '',
                        $l->status === SmsLog::SENT ? $l->segments : '',
                        $l->status === SmsLog::SENT ? ($l->estimatedCost() ?? '') : '',
                        $l->attempts,
                        $l->failure_reason ?: $l->status_note,
                        $l->message,
                    ]));
                }
            });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A cell that starts with = + - @ could run as a formula when opened in Excel, so it gets a leading apostrophe. */
    private function safeCell($value): string
    {
        $value = (string) ($value ?? '');

        return ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) ? "'" . $value : $value;
    }
}

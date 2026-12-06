<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Push\PushNotifier;
use App\Services\Push\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Phone alerts: the settings page, saving a phone's subscription, a test alert, and the link an outside timer opens. */
class PushController extends Controller
{
    public function __construct(private readonly WebPush $push, private readonly PushNotifier $notifier)
    {
    }

    /** The secret in the timer link: PUSH_CRON_TOKEN if set, otherwise made from APP_KEY so nothing has to be configured. */
    public static function cronToken(): string
    {
        $token = (string) config('push.cron_token');

        return $token !== '' ? $token : substr(hash_hmac('sha256', 'owelet-push-cron', (string) config('app.key')), 0, 40);
    }

    public function page(Request $request): View
    {
        $user = $request->user();
        $ready = $this->notifier->ready();

        $devices = $ready ? DB::table('push_subscriptions')->where('user_id', $user->id)->count() : 0;
        $selfTest = null;
        if ($user->isAdmin() && $ready) {
            try {
                $selfTest = $this->push->selfTest();
            } catch (\Throwable) {
                $selfTest = false;
            }
        }

        return view('account.notifications', [
            'ready'    => $ready,
            'devices'  => $devices,
            'isAdmin'  => $user->isAdmin(),
            'cronUrl'  => $user->isAdmin() ? url('/push/cron/' . self::cronToken()) . '?i=1' : null,
            'selfTest' => $selfTest,
            'hour'     => (int) config('push.overdue_hour', 8),
        ]);
    }

    public function key(): JsonResponse
    {
        if (!$this->notifier->ready()) {
            return response()->json(['error' => 'Phone alerts are not set up on the server yet.'], 503);
        }

        return response()->json(['key' => $this->push->publicKey()]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        if (!$this->notifier->ready()) {
            return response()->json(['error' => 'Phone alerts are not set up on the server yet.'], 503);
        }

        $data = $request->validate([
            'endpoint'    => ['required', 'string', 'max:2000', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth'   => ['required', 'string', 'max:255'],
        ]);

        $hash = hash('sha256', $data['endpoint']);
        $now = now();
        $values = [
            'user_id'    => $request->user()->id,       // a phone that switches accounts follows the new one
            'endpoint'   => $data['endpoint'],
            'p256dh'     => $data['keys']['p256dh'],
            'auth'       => $data['keys']['auth'],
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'updated_at' => $now,
        ];

        if (DB::table('push_subscriptions')->where('endpoint_hash', $hash)->exists()) {
            DB::table('push_subscriptions')->where('endpoint_hash', $hash)->update($values);
        } else {
            DB::table('push_subscriptions')->insert($values + ['endpoint_hash' => $hash, 'created_at' => $now]);
        }

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $endpoint = (string) $request->input('endpoint', '');
        if ($endpoint !== '' && $this->notifier->ready()) {
            DB::table('push_subscriptions')
                ->where('user_id', $request->user()->id)
                ->where('endpoint_hash', hash('sha256', $endpoint))
                ->delete();
        }

        return response()->json(['ok' => true]);
    }

    public function test(Request $request): JsonResponse
    {
        $delivered = $this->notifier->toUser($request->user()->id, [
            'title' => 'Owelet test alert',
            'body'  => 'Phone alerts are working. You will be told about overdue utang here.',
            'url'   => route('dashboard', [], false),
            'tag'   => 'owelet-test',
        ]);

        return response()->json(['delivered' => $delivered]);
    }

    /** Opened by an outside timer (e.g. cron-job.org) because the free host has no cron. Safe to open as often as you like. */
    public function cron(string $token): Response
    {
        if (!hash_equals(self::cronToken(), $token)) {
            abort(404);
        }

        $tally = $this->notifier->overdueForAll();

        return response(json_encode(['ok' => true, 'result' => $tally]), 200, ['Content-Type' => 'application/json']);
    }
}

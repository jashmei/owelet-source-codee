<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The first-time app guide: remembers that this person has finished (or skipped) it. */
class TutorialController extends Controller
{
    public function complete(Request $request): JsonResponse
    {
        $request->user()->markTutorialDone();

        return response()->json(['ok' => true]);
    }
}

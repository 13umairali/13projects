<?php
// Dahiinn P1.S3 ID-0027 LOCKED R8

namespace App\Http\Controllers;

use App\Models\Language;
use App\Services\AssistantService;
use App\Services\FeatureService;
use App\Services\OptionService;
use App\Support\T;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The floating help assistant. Switchable in Settings (and by plan); the question is cleaned before it leaves the server. */
class AssistantController extends Controller
{
    public function ask(Request $request, AssistantService $assistant)
    {
        $ctx = app(TenantContext::class);
        $on = $ctx->accountId() !== null
            && app(OptionService::class)->on('ai_assistant')
            && app(FeatureService::class)->accountInfo($ctx->accountId())['ai'];
        if (!$on) {
            return response()->json(['answer' => 'The help assistant is switched off for your hotel.', 'links' => [], 'source' => 'off'], 403);
        }

        $d = $request->validate(['question' => ['required', 'string', 'min:2', 'max:600']]);
        $language = (string) (Language::query()->where('code', T::locale())->value('name') ?: 'English');

        return response()->json($assistant->ask(Auth::user(), $d['question'], $language));
    }
}

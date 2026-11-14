<?php

namespace App\Services;

use App\Models\User;
use App\Support\MailDomains;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Gives users who signed in with a mailbox on ANOTHER domain (see
 * ExternalMailLogin) the same 12-word recovery phrase that main-domain users
 * get when they register -- shown once, right after their first login.
 *
 * Website: the phrase is only SAVED once the person ticks "I've saved my
 * recovery phrase" (RecoveryPhraseController::confirm). If they close the
 * page first, nothing was saved and a new phrase is offered at the next login,
 * so nobody ends up with a phrase they never saw.
 *
 * Mobile API: the phrase is returned (and saved) only when the app sends
 * recovery_phrase_supported=true, i.e. when it is able to display it.
 *
 * Users who already have a phrase (every main-domain user) are never touched.
 */
class ExternalRecoveryPhrase
{
    public function __construct(private readonly RecoveryPhrase $phrases) {}

    public function needed(User $user): bool
    {
        return $user->username
            && ! $user->is_admin
            && $user->status === 'active'
            && ! $user->recovery_phrase_hash
            && MailDomains::isExternalAddress((string) $user->email);
    }

    /**
     * Website: put the phrase in the session and send the person to the
     * existing "save your recovery phrase" page, then on to $next.
     */
    public function stage(Request $request, User $user, string $next): ?RedirectResponse
    {
        if (! $this->needed($user)) {
            return null;
        }

        $words = $this->phrases->generate((int) config('dahify.recovery.words', 12));

        $request->session()->put('recovery_phrase', $words);
        $request->session()->put('recovery_phrase_pending_hash', $this->phrases->hash($words));
        $request->session()->put('recovery_phrase_context', 'issued');
        $request->session()->put('recovery_phrase_next', $next);

        return redirect()->route('recovery-phrase.show');
    }

    /**
     * Mobile API: generate, save and return the words (null when not needed).
     *
     * @return list<string>|null
     */
    public function issueNow(User $user): ?array
    {
        if (! $this->needed($user)) {
            return null;
        }

        $words = $this->phrases->generate((int) config('dahify.recovery.words', 12));
        $user->forceFill(['recovery_phrase_hash' => $this->phrases->hash($words)])->save();

        return $words;
    }
}

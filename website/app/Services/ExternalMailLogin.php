<?php

namespace App\Services;

use App\Mailbox\MailboxCredentials;
use App\Models\EmailAccount;
use App\Models\User;
use App\Support\MailDomains;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Login (only) for mailboxes on OTHER domains hosted in the same CyberPanel.
 *
 * Registration stays on the main domain. A person who already owns
 * "ali@otherdomain.com" in CyberPanel can sign in to the website and the
 * mobile app with that address and password. The first time they do, the same
 * things registration creates for a main-domain user are created for them:
 * the user row, a default workspace + plan, and the built-in IMAP/SMTP
 * connection. After that every feature behaves as it does for main-domain users.
 *
 * CyberPanel is the single source of truth for these passwords: the password
 * is always checked against e_users, never against the app's own copy, so a
 * password changed in CyberPanel/Roundcube/a phone mail app takes effect here
 * immediately and the old one stops working.
 */
class ExternalMailLogin
{
    public function __construct(
        private readonly CyberPanelMailbox $mailbox,
        private readonly DefaultWorkspaceProvisioner $workspaces,
        private readonly EmailAccountProvisioner $emailAccounts,
        private readonly MailboxCredentials $credentials,
    ) {}

    /** Full lower-case address if $login is an address on a non-main domain, else null. */
    public function normalize(string $login): ?string
    {
        $login = strtolower(trim($login));

        if (substr_count($login, '@') !== 1 || ! filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return MailDomains::isExternalAddress($login) ? $login : null;
    }

    /**
     * True when this login must be decided by CyberPanel: the feature is on,
     * the domain is allowed and hosted in CyberPanel, and that mailbox exists.
     * Never throws (a CyberPanel DB problem simply means "not claimed").
     */
    public function claims(string $login): bool
    {
        if (! config('dahify.external.enabled')) {
            return false;
        }

        $email = $this->normalize($login);
        if ($email === null) {
            return false;
        }

        $domain = (string) MailDomains::domainOf($email);

        if (in_array($domain, (array) config('dahify.external.blocked_domains', []), true)) {
            return false;
        }

        $allowed = (array) config('dahify.external.allowed_domains', []);
        if ($allowed !== [] && ! in_array($domain, $allowed, true)) {
            return false;
        }

        try {
            if (! $this->mailbox->hostsDomain($domain) || ! $this->mailbox->hasMailbox($email)) {
                return false;
            }
        } catch (Throwable $e) {
            Log::warning('External mail login: CyberPanel lookup failed: '.$e->getMessage());

            return false;
        }

        // An app account on this address that is not a mailbox account (for
        // example an administrator) keeps its own normal login.
        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

        return ! ($existing && ! $existing->username);
    }

    /**
     * Verifies the password with CyberPanel and returns the (created or
     * existing) user, or null. Call only when claims() is true.
     */
    public function attempt(string $login, string $password): ?User
    {
        $email = $this->normalize($login);
        if ($email === null) {
            return null;
        }

        try {
            if (! $this->mailbox->verifyPassword($email, $password)) {
                return null;
            }
        } catch (Throwable $e) {
            Log::warning('External mail login: password check failed: '.$e->getMessage());

            return null;
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $created = false;

        if ($user) {
            if ($user->status !== 'active' || ! $user->username) {
                return null;
            }
        } else {
            [$user, $created] = $this->createUser($email, $password);
            if (! $user) {
                return null;
            }
        }

        // The webmail engine and the provisioner need the plaintext password
        // for this request (the web session / mobile app keeps it afterwards).
        $this->credentials->useForRequest($password);

        if (! $created) {
            $this->syncPassword($user, $password);
        }

        $this->provision($user);

        if ($created) {
            try {
                $user->notify(new \App\Notifications\WelcomeNotification());
            } catch (Throwable $e) {
                Log::warning('Welcome email skipped: '.$e->getMessage());
            }
        }

        return $user;
    }

    /** @return array{0: ?User, 1: bool} */
    private function createUser(string $email, string $password): array
    {
        try {
            $user = new User([
                'name' => $this->displayName($email),
                'username' => $this->handle($email),
                'email' => $email,
                'password' => $password,
                'signup_ip' => request()?->ip(),
                'referral_code' => strtoupper(Str::random(16)),
                'status' => 'active',
            ]);
            // CyberPanel already proved the person controls this mailbox.
            $user->forceFill(['email_verified_at' => now()]);
            $user->save();

            return [$user, true];
        } catch (UniqueConstraintViolationException) {
            // Two first logins at once: use the row the other request made.
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            return [$user && $user->status === 'active' && $user->username ? $user : null, false];
        }
    }

    /** CyberPanel is the master: if the password changed there, follow it. */
    private function syncPassword(User $user, string $password): void
    {
        if ($user->password && Hash::check($password, $user->password)) {
            return;
        }

        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        EmailAccount::where('user_id', $user->id)
            ->where('email', $user->email)
            ->update(['imap_password' => $password, 'smtp_password' => $password]);

        // The old password no longer opens the mailbox: sign out other devices.
        try {
            $user->tokens()->delete();
        } catch (Throwable) {
            // tokens table unavailable: not fatal
        }
    }

    /** Same follow-up the website performs after sign-up. Idempotent, never fatal. */
    private function provision(User $user): void
    {
        try {
            if (config('dahify.auto_provision_workspace', true)) {
                $workspace = $this->workspaces->ensure($user);
                if ($workspace) {
                    $this->emailAccounts->ensure($user, $workspace);
                }
            } elseif ($user->activeWorkspace) {
                $this->emailAccounts->ensure($user, $user->activeWorkspace);
            }
        } catch (Throwable $e) {
            Log::warning('External mail login: provisioning failed for user '.$user->id.': '.$e->getMessage());
        }
    }

    private function displayName(string $email): string
    {
        $local = (string) strstr($email, '@', true);
        $name = trim(preg_replace('/[._\-+]+/', ' ', $local));

        return mb_substr(Str::title($name !== '' ? $name : $local), 0, 100);
    }

    /**
     * A unique handle for chat URLs, people search and @mentions. Main-domain
     * users keep their plain username; other domains get "<local>.<domain label>"
     * ("ali@acme.com" -> "ali.acme") so "ali" on two domains never collides.
     */
    private function handle(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);
        $max = (int) config('dahify.username.max', 30);

        $clean = static function (string $s): string {
            $s = preg_replace('/[^a-z0-9._-]/', '.', strtolower($s));
            $s = preg_replace('/[._-]{2,}/', '.', $s);

            return trim($s, '._-');
        };

        $label = substr($clean(explode('.', $domain)[0]) ?: 'mail', 0, 12);
        $label = rtrim($label, '._-') ?: 'mail';
        $local = substr($clean($local) ?: 'user', 0, max(1, $max - strlen($label) - 1));
        $local = rtrim($local, '._-') ?: 'user';

        $base = $local.'.'.$label;
        $candidate = $base;
        $i = 1;

        while (User::where('username', $candidate)->exists()) {
            $suffix = (string) (++$i);
            $candidate = rtrim(substr($base, 0, $max - strlen($suffix)), '._-').$suffix;
        }

        return $candidate;
    }
}

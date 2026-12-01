<?php

namespace App\Services;

use App\Mail\EmailLoginCodeMail;
use App\Models\EmailLoginToken;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EmailLoginService
{
    public function issueFor(User $user): void
    {
        $email = mb_strtolower(trim($user->email));

        EmailLoginToken::query()
            ->where('email', $email)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $plainToken = Str::random(64);

        EmailLoginToken::query()->create([
            'email' => $email,
            'token_hash' => hash('sha256', $plainToken),
            'otp_code_hash' => hash('sha256', $otp),
            'expires_at' => now()->addMinutes(15),
        ]);

        $magicUrl = route('login.email.magic', [
            'email' => $email,
            'token' => $plainToken,
        ]);

        Mail::to($user->email)->send(new EmailLoginCodeMail(
            recipientName: $user->name,
            otpCode: $otp,
            magicUrl: $magicUrl,
            expiresInMinutes: 15,
        ));
    }

    public function verifyOtp(string $email, string $otp): ?User
    {
        $normalizedEmail = mb_strtolower(trim($email));

        /** @var EmailLoginToken|null $record */
        $record = EmailLoginToken::query()
            ->where('email', $normalizedEmail)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record || ! $record->isValid()) {
            return null;
        }

        if (! hash_equals($record->otp_code_hash, hash('sha256', trim($otp)))) {
            return null;
        }

        return $this->consumeTokenAndLoadUser($record, $normalizedEmail);
    }

    public function verifyMagicToken(string $email, string $plainToken): ?User
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $tokenHash = hash('sha256', trim($plainToken));

        /** @var EmailLoginToken|null $record */
        $record = EmailLoginToken::query()
            ->where('email', $normalizedEmail)
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record || ! $record->isValid()) {
            return null;
        }

        return $this->consumeTokenAndLoadUser($record, $normalizedEmail);
    }

    private function consumeTokenAndLoadUser(EmailLoginToken $record, string $email): ?User
    {
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            return null;
        }

        $record->update(['used_at' => now()]);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }
}

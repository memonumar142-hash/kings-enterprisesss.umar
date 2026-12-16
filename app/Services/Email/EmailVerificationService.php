<?php

namespace App\Services\Email;

use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Builds the signed verification link and sends the branded email. The
 * message only says "check your inbox" after the provider accepts the mail.
 */
class EmailVerificationService
{
    public function send(User $user, EmailService $emails): EmailLog
    {
        $url = URL::temporarySignedRoute('verification.verify', now()->addDays(3), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        return $emails->send(
            'verification',
            $user->email,
            'Verify your email address - Kings Enterprises',
            ['user' => $user, 'url' => $url, 'expiresInDays' => 3],
            null,
            ['user_id' => $user->id]
        );
    }

    public function message(EmailLog $log): string
    {
        if (in_array($log->status, ['sent', 'delivered'], true)) {
            return 'Your account is ready. Check your inbox for the verification email.';
        }

        return 'Your account is ready. The verification email is not confirmed as sent yet. Use "Resend verification email" on your account page.';
    }
}

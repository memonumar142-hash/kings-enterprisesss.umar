<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Fabric;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function toAdmins(string $type, string $title, string $message, ?string $link = null): void
    {
        AppNotification::create([
            'audience' => 'admin',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
        ]);
    }

    public function toCustomer(?User $user, string $type, string $title, string $message, ?string $link = null): void
    {
        if (! $user) {
            return;
        }

        AppNotification::create([
            'user_id' => $user->id,
            'audience' => 'customer',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
        ]);

        $this->emailIfEnabled($user, $title, $message);
    }

    public function lowStock(Fabric $fabric): void
    {
        $this->toAdmins(
            'low_stock',
            'Low fabric stock',
            $fabric->name.' is at '.$fabric->quantity.' '.$fabric->unit.' (minimum '.$fabric->min_stock.').',
            route('admin.fabrics.index', ['low' => 1])
        );
    }

    protected function emailIfEnabled(User $user, string $title, string $message): void
    {
        if (! config('kings.notifications.email_enabled') || ! $user->email) {
            return;
        }

        try {
            Mail::raw($message, function ($mail) use ($user, $title) {
                $mail->to($user->email)->subject($title);
            });
        } catch (\Throwable $exception) {
            Log::warning('Notification email failed: '.$exception->getMessage());
        }
    }
}

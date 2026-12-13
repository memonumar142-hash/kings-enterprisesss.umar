<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;

class CustomerLinker
{
    /**
     * Attach earlier guest submissions to the account when the email or phone matches.
     * Only records without an owner are linked, so records never move between customers.
     */
    public function link(User $user): void
    {
        if ($user->is_admin) {
            return;
        }

        $email = trim((string) $user->email);
        $phone = trim((string) $user->phone);

        if ($email === '' && $phone === '') {
            return;
        }

        $match = function ($query) use ($email, $phone) {
            $query->where(function ($inner) use ($email, $phone) {
                if ($email !== '') {
                    $inner->orWhere('email', $email);
                }

                if ($phone !== '') {
                    $inner->orWhere('phone', $phone);
                }
            });
        };

        foreach ([Appointment::class, Enquiry::class, Order::class, Quotation::class, Invoice::class, Measurement::class] as $model) {
            $model::query()->whereNull('user_id')->where($match)->update(['user_id' => $user->id]);
        }
    }
}

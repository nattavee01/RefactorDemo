<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** User can only edit their own order's details (OWASP A01 — IDOR fix) */
    public function update(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }

    /** User can only save shipping address of their own order (OWASP A01 — IDOR fix) */
    public function saveAddress(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }
}


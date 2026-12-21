<?php

namespace App\Support;

use App\Models\Distributor;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final class DistributorContext
{
    public static function current(): ?Distributor
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return $user->distributor;
    }

    public static function id(): ?int
    {
        return self::current()?->id;
    }
}

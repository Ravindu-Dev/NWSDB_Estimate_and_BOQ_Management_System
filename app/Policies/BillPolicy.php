<?php

namespace App\Policies;

use App\Models\Bill;
use App\Models\Estimate;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class BillPolicy
{
    public function view(User $user, Bill $bill): bool
    {
        return $user->hasPermission('bills.view') && Gate::forUser($user)->allows('view', $bill->estimate);
    }

    public function create(User $user, Estimate $estimate): bool
    {
        return $estimate->status === Estimate::DRAFT
            && $user->hasPermission('bills.create') && $user->hasPermission('bills.view')
            && Gate::forUser($user)->allows('view', $estimate);
    }

    public function update(User $user, Bill $bill): bool
    {
        return $bill->estimate->status === Estimate::DRAFT
            && $user->hasPermission('bills.update') && $this->view($user, $bill);
    }
}

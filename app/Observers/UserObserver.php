<?php

namespace App\Observers;

use App\Models\User;
use App\Services\UniFlowAiSync;

class UserObserver
{
    public function __construct(private UniFlowAiSync $sync) {}

    public function saved(User $user): void
    {
        if ($user->isStudent() && ($user->wasRecentlyCreated || $user->wasChanged('name'))) {
            $this->sync->syncStudent($user);
        }
    }

    public function deleting(User $user): void
    {
        $this->sync->deleteStudent($user);
    }
}

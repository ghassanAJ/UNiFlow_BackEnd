<?php

namespace App\Observers;

use App\Models\Enrollment;
use App\Models\User;
use App\Services\UniFlowAiSync;

class EnrollmentObserver
{
    public function __construct(private UniFlowAiSync $sync) {}

    public function saved(Enrollment $enrollment): void
    {
        $this->sync($enrollment);
    }

    public function deleted(Enrollment $enrollment): void
    {
        $this->sync($enrollment);
    }

    private function sync(Enrollment $enrollment): void
    {
        $user = User::query()->find($enrollment->user_id);

        if ($user !== null) {
            $this->sync->syncStudent($user);
        }
    }
}

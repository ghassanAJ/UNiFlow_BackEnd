<?php

namespace App\Observers;

use App\Models\Course;
use App\Services\UniFlowAiSync;

class CourseObserver
{
    public function __construct(private UniFlowAiSync $sync) {}

    public function saved(Course $course): void
    {
        $this->sync->syncCourse($course);
    }
}

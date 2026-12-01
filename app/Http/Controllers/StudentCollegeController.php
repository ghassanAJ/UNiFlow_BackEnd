<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStudentCollegeRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StudentCollegeController extends Controller
{
    public function update(UpdateStudentCollegeRequest $request, User $student): JsonResponse
    {
        if (! $student->isStudent()) {
            abort(404);
        }

        $collegeId = $request->integer('college_id');

        $hasCoursesFromAnotherCollege = $student->semesterProgramCourses()
            ->whereHas('course.specialization', function ($query) use ($collegeId) {
                $query->where('college_id', '!=', $collegeId);
            })
            ->exists();

        if ($hasCoursesFromAnotherCollege) {
            return response()->json([
                'message' => 'لا يمكن تغيير الكلية لأن البرنامج الفصلي يحوي مواد من كلية أخرى.',
            ], 422);
        }

        $student->update([
            'college_id' => $collegeId,
        ]);
        $student->studentProfile?->update([
            'college_id' => $collegeId,
        ]);
        $student->load('college');

        return response()->json([
            'student' => $student->toAuthArray(),
        ]);
    }
}

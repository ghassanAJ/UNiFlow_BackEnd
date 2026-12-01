<?php

namespace App\Http\Controllers;

use App\Http\Requests\SpecializationRequest;
use App\Models\Specialization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpecializationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'college_id' => ['sometimes', 'integer', 'exists:colleges,id'],
        ]);

        $query = Specialization::query()
            ->with('college')
            ->withCount('courses')
            ->orderBy('name');

        if ($request->filled('college_id')) {
            $query->where('college_id', $request->integer('college_id'));
        }

        return response()->json([
            'specializations' => $query->get()->map(fn (Specialization $specialization) => $specialization->toApiArray())->all(),
        ]);
    }

    public function store(SpecializationRequest $request): JsonResponse
    {
        $specialization = Specialization::query()->create($request->validated());
        $specialization->courses_count = 0;
        $specialization->load('college');

        return response()->json([
            'specialization' => $specialization->toApiArray(),
        ], 201);
    }

    public function update(SpecializationRequest $request, Specialization $specialization): JsonResponse
    {
        $specialization->update($request->validated());
        $specialization->load('college');
        $specialization->loadCount('courses');

        return response()->json([
            'specialization' => $specialization->toApiArray(),
        ]);
    }

    public function destroy(Specialization $specialization): JsonResponse
    {
        if ($specialization->courses()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف اختصاص مرتبط بمواد.',
            ], 422);
        }

        $specialization->delete();

        return response()->json([
            'message' => 'تم حذف الاختصاص.',
        ]);
    }
}

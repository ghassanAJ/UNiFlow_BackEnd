<?php

namespace App\Http\Controllers;

use App\Http\Requests\CollegeRequest;
use App\Models\College;
use Illuminate\Http\JsonResponse;

class CollegeController extends Controller
{
    public function index(): JsonResponse
    {
        $colleges = College::query()
            ->withCount(['students', 'specializations'])
            ->orderBy('name')
            ->get()
            ->map(fn (College $college) => $college->toApiArray())
            ->all();

        return response()->json([
            'colleges' => $colleges,
        ]);
    }

    public function store(CollegeRequest $request): JsonResponse
    {
        $college = College::query()->create($request->validated());
        $college->students_count = 0;
        $college->specializations_count = 0;

        return response()->json([
            'college' => $college->toApiArray(),
        ], 201);
    }

    public function update(CollegeRequest $request, College $college): JsonResponse
    {
        $college->update($request->validated());
        $college->loadCount(['students', 'specializations']);

        return response()->json([
            'college' => $college->toApiArray(),
        ]);
    }

    public function destroy(College $college): JsonResponse
    {
        if ($college->students()->exists() || $college->specializations()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف كلية مرتبطة بطلاب أو اختصاصات.',
            ], 422);
        }

        $college->delete();

        return response()->json([
            'message' => 'تم حذف الكلية.',
        ]);
    }
}

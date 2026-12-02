<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\SpecializationRequest;
use App\Models\College;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpecializationPageController extends Controller
{
    public function index(Request $request): View
    {
        $editing = $request->filled('edit')
            ? Specialization::query()->find($request->integer('edit'))
            : null;

        return view('dashboard.specializations', [
            'specializations' => Specialization::query()->with('college')->withCount('courses')->orderBy('name')->get(),
            'colleges' => College::query()->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    public function store(SpecializationRequest $request): RedirectResponse
    {
        Specialization::query()->create($request->validated());

        return redirect()->route('dashboard.specializations.index')->with('status', __('dashboard.added_specialization'));
    }

    public function update(SpecializationRequest $request, Specialization $specialization): RedirectResponse
    {
        $specialization->update($request->validated());

        return redirect()->route('dashboard.specializations.index')->with('status', __('dashboard.updated_specialization'));
    }

    public function destroy(Specialization $specialization): RedirectResponse
    {
        if ($specialization->courses()->exists()) {
            return back()->withErrors([
                'delete' => __('dashboard.specialization_blocked'),
            ]);
        }

        $specialization->delete();

        return redirect()->route('dashboard.specializations.index')->with('status', __('dashboard.deleted_specialization'));
    }
}

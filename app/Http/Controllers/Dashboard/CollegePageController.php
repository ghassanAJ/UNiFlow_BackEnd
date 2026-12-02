<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollegeRequest;
use App\Models\College;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollegePageController extends Controller
{
    public function index(Request $request): View
    {
        $editing = $request->filled('edit')
            ? College::query()->find($request->integer('edit'))
            : null;

        return view('dashboard.colleges', [
            'colleges' => College::query()->withCount(['students', 'specializations'])->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    public function store(CollegeRequest $request): RedirectResponse
    {
        College::query()->create($request->validated());

        return redirect()->route('dashboard.colleges.index')->with('status', __('dashboard.added_college'));
    }

    public function update(CollegeRequest $request, College $college): RedirectResponse
    {
        $college->update($request->validated());

        return redirect()->route('dashboard.colleges.index')->with('status', __('dashboard.updated_college'));
    }

    public function destroy(College $college): RedirectResponse
    {
        if ($college->students()->exists() || $college->specializations()->exists()) {
            return back()->withErrors([
                'delete' => __('dashboard.college_blocked'),
            ]);
        }

        $college->delete();

        return redirect()->route('dashboard.colleges.index')->with('status', __('dashboard.deleted_college'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Program;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgramPosterController extends Controller
{
    /**
     * Show the program's printable A5 poster, in the chosen language or else the business's.
     */
    public function show(Request $request, Program $program): View
    {
        $this->ensureProgramOfCurrentBusiness($request, $program);

        Gate::authorize('update', $program);

        $request->validate([
            'locale' => ['nullable', 'string', Rule::enum(Locale::class)],
        ]);

        $posterLocale = $request->enum('locale', Locale::class) ?? $program->business->default_locale;

        return view('programs.poster', [
            'program' => $program,
            'posterLocale' => $posterLocale,
            'locales' => Locale::cases(),
            'qrCode' => QrCode::inlineSvg($program->joinUrl()),
        ]);
    }
}

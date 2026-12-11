<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Requests\ProgramRequest;
use App\Models\Business;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    /**
     * List the programs of the business the user is working in, active ones first.
     */
    public function index(Request $request): Response
    {
        $business = $request->user()->currentBusiness();

        Gate::authorize('managePrograms', $business);

        $locale = Locale::from(app()->getLocale());

        return Inertia::render('programs/index', [
            'programs' => $business->programs()
                ->orderByRaw('archived_at is not null')
                ->oldest('id')
                ->get()
                ->map(fn (Program $program): array => [
                    'id' => $program->id,
                    'name' => $program->nameIn($locale),
                    'reward_text' => $program->rewardTextIn($locale),
                    'background_color' => $program->background_color,
                    'stamps_required' => $program->stamps_required,
                    'archived' => $program->isArchived(),
                ]),
        ]);
    }

    /**
     * Show the editor for a new program.
     */
    public function create(Request $request): Response
    {
        $business = $request->user()->currentBusiness();

        Gate::authorize('managePrograms', $business);

        return Inertia::render('programs/create', [
            'business' => $this->businessBranding($business),
            'defaults' => [
                'background_color' => '#1F2937',
                'stamps_required' => 10,
                'stamp_cooldown_minutes' => Program::DEFAULT_STAMP_COOLDOWN_MINUTES,
            ],
        ]);
    }

    /**
     * Create a program for the business the user is working in.
     */
    public function store(ProgramRequest $request): RedirectResponse
    {
        $program = $request->business()->programs()->create([
            ...$request->programDetails(),
            'type' => $request->validated('type'),
            'logo_path' => $request->storeImage('logo', 'programs/logos'),
            'hero_image_path' => $request->storeImage('hero_image', 'programs/heroes'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Program created.')]);

        return to_route('programs.edit', $program);
    }

    /**
     * Show the editor for a program of the business the user is working in.
     */
    public function edit(Request $request, Program $program): Response
    {
        $this->ensureProgramOfCurrentBusiness($request, $program);

        Gate::authorize('update', $program);

        return Inertia::render('programs/edit', [
            'business' => $this->businessBranding($program->business),
            'program' => [
                'id' => $program->id,
                'type' => $program->type->value,
                'name' => $this->allTranslations($program->name),
                'reward_text' => $this->allTranslations($program->reward_text),
                'background_color' => $program->background_color,
                'logo_url' => $program->logo_path === null ? null : $program->logo_url,
                'hero_image_url' => $program->hero_image_url,
                'stamps_required' => $program->stamps_required,
                'stamp_cooldown_minutes' => $program->stamp_cooldown_minutes,
                'join_url' => $program->joinUrl(),
                'archived' => $program->isArchived(),
            ],
        ]);
    }

    /**
     * Update a program of the business the user is working in.
     */
    public function update(ProgramRequest $request, Program $program): RedirectResponse
    {
        $this->ensureProgramOfCurrentBusiness($request, $program);

        Gate::authorize('update', $program);

        $previousImagePaths = [$program->logo_path, $program->hero_image_path];

        $program->fill($request->programDetails());

        if ($request->hasFile('logo')) {
            $program->logo_path = $request->storeImage('logo', 'programs/logos');
        }

        if ($request->hasFile('hero_image')) {
            $program->hero_image_path = $request->storeImage('hero_image', 'programs/heroes');
        } elseif ($request->boolean('remove_hero_image')) {
            $program->hero_image_path = null;
        }

        $program->save();

        $replacedImagePaths = array_diff(array_filter($previousImagePaths), [$program->logo_path, $program->hero_image_path]);

        if ($replacedImagePaths !== []) {
            Storage::disk('public')->delete($replacedImagePaths);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Program updated.')]);

        return to_route('programs.edit', $program);
    }

    /**
     * The business details the pass preview shows.
     *
     * @return array{name: string, logo_url: string|null}
     */
    private function businessBranding(Business $business): array
    {
        return [
            'name' => $business->name,
            'logo_url' => $business->logo_url,
        ];
    }

    /**
     * Every supported locale's translation, blank where none was entered, for the editor's fields.
     *
     * @param  array<string, string>  $translations
     * @return array<string, string>
     */
    private function allTranslations(array $translations): array
    {
        return collect(Locale::values())
            ->mapWithKeys(fn (string $locale): array => [$locale => $translations[$locale] ?? ''])
            ->all();
    }
}

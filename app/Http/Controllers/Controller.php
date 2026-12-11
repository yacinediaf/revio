<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Program;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Treat a program of another business as missing, as every dashboard page works in the current business.
     */
    protected function ensureProgramOfCurrentBusiness(Request $request, Program $program): void
    {
        abort_unless($program->business_id === $request->user()->currentBusiness()?->id, 404);
    }

    /**
     * Treat a card of another business as missing, as every dashboard page works in the current business.
     */
    protected function ensureEnrollmentOfCurrentBusiness(Request $request, Enrollment $enrollment): void
    {
        $this->ensureProgramOfCurrentBusiness($request, $enrollment->program);
    }
}

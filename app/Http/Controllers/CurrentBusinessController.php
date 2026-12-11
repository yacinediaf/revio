<?php

namespace App\Http\Controllers;

use App\Http\Requests\CurrentBusinessUpdateRequest;
use Illuminate\Http\RedirectResponse;

class CurrentBusinessController extends Controller
{
    /**
     * Switch the business the user is working in to one they belong to.
     */
    public function update(CurrentBusinessUpdateRequest $request): RedirectResponse
    {
        $request->user()->switchBusiness($request->business());

        return back();
    }
}

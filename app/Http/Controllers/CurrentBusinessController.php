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
        $user = $request->user();

        $business = $user->businesses()->find($request->integer('business_id'));

        abort_if($business === null, 403);

        $user->switchBusiness($business);

        return back();
    }
}

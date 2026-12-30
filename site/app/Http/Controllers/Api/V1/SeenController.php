<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shop\Unseen;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * The account opened the bookings, reviews or messages in the app, so their number goes back to zero.
 */
class SeenController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $section = $request->validate(['section' => ['required', Rule::in(Unseen::SECTIONS)]])['section'];
        abort_unless($request->user()->allows(Unseen::permission($section)), 403);

        Unseen::mark($request->user(), $section);

        return response()->noContent();
    }
}

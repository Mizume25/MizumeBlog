<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\StrikeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Las faltas del propio usuario, con lo que lleva de cada gravedad y sus límites */
class StrikeController extends Controller
{
    public function index(Request $request, StrikeService $strikes): Response
    {
        return Inertia::render('settings/strikes', $strikes->summary($request->user()));
    }
}

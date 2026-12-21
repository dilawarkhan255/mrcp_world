<?php

namespace App\Http\Controllers;

use App\Support\LabValues;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Normal lab values from the database (Content → Lab values): the page, and the list for the pop-up on the MCQ screens. */
class LabValuesController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('LabValues', ['groups' => LabValues::all(), 'note' => LabValues::NOTE]);
    }

    public function data(): JsonResponse
    {
        return response()->json(['groups' => LabValues::all(), 'note' => LabValues::NOTE]);
    }
}

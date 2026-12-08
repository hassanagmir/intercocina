<?php

namespace App\Http\Controllers;

use App\Actions\StoreCareerApplication;
use App\Http\Requests\StoreCareerApplicationRequest;
use App\Http\Resources\CareerApplicationResource;

class CareerApplicationController extends Controller
{
    public function store(StoreCareerApplicationRequest $request, StoreCareerApplication $action)
    {
        if ($request->filled('website')) {
            return response()->json(['message' => 'ok']);
        }

        return (new CareerApplicationResource($action->handle($request->validated(), $request->file('cv'), $request->ip())))->response()->setStatusCode(201);
    }
}

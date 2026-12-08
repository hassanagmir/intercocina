<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\QuoteRequest;
use App\Http\Requests\V1\QuoteStatusRequest;
use App\Http\Resources\V1\QuoteResource;
use App\Models\Quote;
use App\Services\QuoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class QuoteController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Quote::class);
        $data = $request->validate([
            'client_id' => 'sometimes|integer|exists:users,id',
            'status' => ['sometimes', Rule::enum(QuoteStatus::class)],
            'date_from' => 'sometimes|date_format:Y-m-d',
            'date_to' => 'sometimes|date_format:Y-m-d',
            'per_page' => 'sometimes|integer|between:1,100',
            'search' => 'sometimes|string|max:255',
        ]);
        $query = Quote::with('client')->latest('id');
        foreach (['client_id', 'status'] as $field) {
            if (isset($data[$field])) {
                $query->where($field, $data[$field]);
            }
        }
        if (isset($data['date_from'])) {
            $query->whereDate('quote_date', '>=', $data['date_from']);
        }
        if (isset($data['date_to'])) {
            $query->whereDate('quote_date', '<=', $data['date_to']);
        }
        if (isset($data['search'])) {
            $query->where('quote_number', 'like', '%'.$data['search'].'%');
        }

        return QuoteResource::collection($query->paginate($data['per_page'] ?? 15)->withQueryString());
    }

    public function show(Quote $quote): QuoteResource
    {
        Gate::authorize('view', $quote);

        return new QuoteResource($quote->load(['client', 'lines']));
    }

    public function store(QuoteRequest $request, QuoteService $service)
    {
        Gate::authorize('create', Quote::class);

        return (new QuoteResource($service->save($request->validated())))->response()->setStatusCode(201);
    }

    public function update(QuoteRequest $request, Quote $quote, QuoteService $service): QuoteResource
    {
        Gate::authorize('update', $quote);

        return new QuoteResource($service->save($request->validated(), $quote));
    }

    public function status(QuoteStatusRequest $request, Quote $quote, QuoteService $service): QuoteResource
    {
        Gate::authorize('transition', $quote);

        return new QuoteResource($service->transition($quote, QuoteStatus::from($request->validated('status'))));
    }

    public function duplicate(Quote $quote, QuoteService $service)
    {
        Gate::authorize('duplicate', $quote);

        return (new QuoteResource($service->duplicate($quote)))->response()->setStatusCode(201);
    }

    public function destroy(Quote $quote)
    {
        Gate::authorize('delete', $quote);
        $quote->delete();

        return response()->noContent();
    }
}

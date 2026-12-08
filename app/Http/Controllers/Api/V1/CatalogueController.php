<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

abstract class CatalogueController extends Controller
{
    protected string $model;

    protected string $resource;

    protected array $searchFields = [];

    protected array $filterFields = [];

    protected function query(): Builder
    {
        return ($this->model)::query();
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', $this->model);
        $request->validate(['per_page' => 'sometimes|integer|between:1,100', 'search' => 'nullable|string|max:255', 'created_from' => 'sometimes|date_format:Y-m-d', 'created_to' => 'sometimes|date_format:Y-m-d']);
        $query = $this->query();
        if ($request->filled('created_from')) {
            $query->whereDate('created_at', '>=', $request->input('created_from'));
        }
        if ($request->filled('created_to')) {
            $query->whereDate('created_at', '<=', $request->input('created_to'));
        }
        foreach ($this->filterFields as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
        if ($request->filled('search') && $this->searchFields) {
            $query->where(function (Builder $query) use ($request) {
                foreach ($this->searchFields as $field) {
                    $query->orWhere($field, 'like', '%'.addcslashes($request->input('search'), '%_\\').'%');
                }
            });
        }

        return ($this->resource)::collection($query->orderBy('id')->paginate($request->integer('per_page', 15))->withQueryString());
    }

    public function show(string $record)
    {
        $model = $this->query()->findOrFail($record);
        Gate::authorize('view', $model);

        return new ($this->resource)($model);
    }

    protected function createRecord(FormRequest $request)
    {
        Gate::authorize('create', $this->model);
        $model = ($this->model)::create($request->validated());

        return (new ($this->resource)($model->refresh()))->response()->setStatusCode(201);
    }

    protected function updateRecord(FormRequest $request, string $record)
    {
        $model = $this->query()->findOrFail($record);
        Gate::authorize('update', $model);
        $model->update($request->validated());

        return new ($this->resource)($model->refresh());
    }

    public function destroy(string $record)
    {
        $model = $this->query()->findOrFail($record);
        Gate::authorize('delete', $model);
        $model->delete();

        return response()->noContent();
    }
}

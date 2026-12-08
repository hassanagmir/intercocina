<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\ArticleCategoryRequest;
use App\Http\Resources\V1\ArticleCategoryResource;
use App\Models\ArticleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ArticleCategoryController extends CatalogueController
{
    protected string $model = ArticleCategory::class;

    protected string $resource = ArticleCategoryResource::class;

    protected array $searchFields = ['title'];

    protected array $filterFields = ['parent_id'];

    public function store(ArticleCategoryRequest $request)
    {
        return $this->createRecord($request);
    }

    public function update(ArticleCategoryRequest $request, string $record)
    {
        return $this->updateRecord($request, $record);
    }

    public function tree(): JsonResponse
    {
        Gate::authorize('viewAny', $this->model);
        $categories = $this->query()->orderBy('title')->get()->groupBy(fn ($item) => $item->parent_id ?? 'root');
        $build = function ($parent) use (&$build, $categories) {
            return ($categories[$parent] ?? collect())->map(fn ($item) => ['id' => $item->id, 'title' => $item->title, 'parent_id' => $item->parent_id, 'children' => $build($item->id)])->values();
        };

        return response()->json(['data' => $build('root')]);
    }
}

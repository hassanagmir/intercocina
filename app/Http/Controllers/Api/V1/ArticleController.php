<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\ArticleRequest;
use App\Http\Resources\V1\ArticleResource;
use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;

class ArticleController extends CatalogueController
{
    protected function query(): Builder
    {
        return parent::query()->with('tariffs');
    }

    protected string $model = Article::class;

    protected string $resource = ArticleResource::class;

    protected array $searchFields = ['reference', 'designation', 'name'];

    protected array $filterFields = ['family_id', 'category_id'];

    public function store(ArticleRequest $request)
    {
        return $this->createRecord($request);
    }

    public function update(ArticleRequest $request, string $record)
    {
        return $this->updateRecord($request, $record);
    }
}

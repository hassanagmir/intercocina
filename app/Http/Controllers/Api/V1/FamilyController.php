<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\FamilyRequest;
use App\Http\Resources\V1\FamilyResource;
use App\Models\Family;

class FamilyController extends CatalogueController
{
    protected string $model = Family::class;

    protected string $resource = FamilyResource::class;

    protected array $searchFields = ['code', 'title'];

    protected array $filterFields = [];

    public function store(FamilyRequest $request)
    {
        return $this->createRecord($request);
    }

    public function update(FamilyRequest $request, string $record)
    {
        return $this->updateRecord($request, $record);
    }
}

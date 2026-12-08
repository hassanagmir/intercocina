<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\TariffRequest;
use App\Http\Resources\V1\TariffResource;
use App\Models\Tariff;

class TariffController extends CatalogueController
{
    protected string $model = Tariff::class;

    protected string $resource = TariffResource::class;

    protected array $searchFields = ['title', 'reference', 'designation'];

    protected array $filterFields = ['type'];

    public function store(TariffRequest $request)
    {
        return $this->createRecord($request);
    }

    public function update(TariffRequest $request, string $record)
    {
        return $this->updateRecord($request, $record);
    }
}

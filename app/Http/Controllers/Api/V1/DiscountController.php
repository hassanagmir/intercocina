<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\DiscountRequest;
use App\Http\Resources\V1\DiscountResource;
use App\Models\Discount;
use Illuminate\Database\Eloquent\Builder;

class DiscountController extends CatalogueController
{
    protected string $model = Discount::class;

    protected string $resource = DiscountResource::class;

    protected array $searchFields = ['percentage'];

    protected array $filterFields = ['family_id', 'client_id'];

    public function store(DiscountRequest $request)
    {
        return $this->createRecord($request);
    }

    public function update(DiscountRequest $request, string $record)
    {
        return $this->updateRecord($request, $record);
    }

    protected function query(): Builder
    {
        return parent::query()->whereNotNull('client_id');
    }
}

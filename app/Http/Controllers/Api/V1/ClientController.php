<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\ClientRequest;
use App\Http\Resources\V1\ClientResource;
use App\Models\Client;

class ClientController extends CatalogueController
{
    protected string $model = Client::class;

    protected string $resource = ClientResource::class;

    protected array $searchFields = ['name', 'first_name', 'last_name', 'email', 'code'];

    protected array $filterFields = [];

    public function store(ClientRequest $request)
    {
        return $this->createRecord($request);
    }

    public function update(ClientRequest $request, string $record)
    {
        return $this->updateRecord($request, $record);
    }
}

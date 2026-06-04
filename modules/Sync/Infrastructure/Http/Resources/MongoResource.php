<?php

namespace Modules\Sync\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MongoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        if (isset($this->_id)) {
            $data['_id'] = $this->_id;
            unset($data['id']);
        }

        return $data;
    }
}

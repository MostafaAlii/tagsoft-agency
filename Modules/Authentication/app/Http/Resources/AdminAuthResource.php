<?php
declare(strict_types=1);
namespace Authentication\Http\Resources;

use Illuminate\Http\Request;
class AdminAuthResource extends BaseAuthUserResource {
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'type' => $this->type->value,
            'company' => $this->whenLoaded('company', fn() => [
                'id'   => $this->company->id,
                'uuid' => $this->company->uuid,
                'name' => $this->company->name,
            ]),
        ]);
    }
}

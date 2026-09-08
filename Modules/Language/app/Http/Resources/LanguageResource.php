<?php
declare(strict_types=1);
namespace Language\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Language\DTOs\LanguageDTO;
final class LanguageResource extends JsonResource {
    public function toArray(Request $request): array {
        /** @var LanguageDTO $language */
        $language = $this->resource;

        return [
            'code' => $language->code,
            'name' => $language->name,
            'native' => $language->native,
            'status' => $language->status,
            'script' => $language->script,
            'regional' => $language->regional,
        ];
    }
}
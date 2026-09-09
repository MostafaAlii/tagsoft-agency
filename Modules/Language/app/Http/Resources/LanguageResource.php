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
            'index' => $language->index,
            'code' => $language->code,
            'name' => $language->name,
            'native' => $language->native,
            'status' => $this->status ? __('language::dashboard/language.active') : __('language::dashboard/language.inactive'),
            'script' => $language->script,
            'regional' => $language->regional,
        ];
    }

    private function index(): int {
        $paginator = $this->resource->getCollection();
        return $paginator->search(
            fn (LanguageDTO $item): bool => $item === $this->resource
        );
    }
}
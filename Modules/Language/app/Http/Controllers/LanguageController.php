<?php
declare(strict_types=1);
namespace Language\Http\Controllers;
use Core\Http\Controllers\BaseController;
use Illuminate\Http\{JsonResponse, Request};
use Language\Contracts\LanguageManagerInterface;
use Language\Http\Resources\LanguageResource;
final class LanguageController extends BaseController {
    public function __construct(
        private readonly LanguageManagerInterface $languageManager,
    ) {}

    public function index(Request $request): JsonResponse {
        $perPage = min(
            $request->integer('per_page', 15),
            100
        );
        $paginator = $this->languageManager->paginate(
            perPage: $perPage,
            search: $request->input('search'),
        );
        return $this->paginatedResponse(
            paginator: $paginator,
            resourceClass: LanguageResource::class,
            message: 'Languages retrieved successfully',
        );
    }
}
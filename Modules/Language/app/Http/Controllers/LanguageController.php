<?php
declare(strict_types=1);
namespace Language\Http\Controllers;
use Core\Http\Controllers\BaseController;
use Illuminate\Http\{JsonResponse, Request};
use Language\Contracts\LanguageManagerInterface;
use Language\Http\Resources\LanguageResource;
final class LanguageController extends BaseController {
    public function __construct(private readonly LanguageManagerInterface $languageManager,) {}

    public function index(Request $request): JsonResponse {
        $perPage = min($request->integer('per_page', 15),100);
        $paginator = $this->languageManager->paginate(perPage: $perPage,search: $request->input('search'),);
        return $this->paginatedResponse(paginator: $paginator, resourceClass: LanguageResource::class, message: 'Languages retrieved successfully',);
    }

    public function active(): JsonResponse {
        return $this->successResponse(
            data: LanguageResource::collection($this->languageManager->active()),
            message: 'Active languages retrieved successfully',
        );
    }

    public function activate(Request $request): JsonResponse
    {
        \Log::info('LANGUAGE ACTIVATE CONTROLLER', [
            'locale' => $request->input('locale'),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
        ]);

        $language = $this->languageManager->activate(
            $request->string('locale')->toString()
        );

        return $this->successResponse(
            data: new LanguageResource($language),
            message: 'Language activated successfully',
        );
    }
}

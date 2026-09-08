<?php
declare(strict_types=1);
namespace Language\Http\Controllers;
use Core\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Language\Contracts\TranslationManagerInterface;
final class TranslationController extends BaseController {
    public function __construct(
        private readonly TranslationManagerInterface $translationManager,
    ) {}

    public function index(): JsonResponse {
        return $this->successResponse(
            data: $this->translationManager->current(),
            message: 'Translations retrieved successfully',
        );
    }
}
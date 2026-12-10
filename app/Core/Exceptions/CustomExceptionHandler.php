<?php
declare(strict_types=1);
namespace Core\Exceptions;
use Core\Traits\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\{HttpExceptionInterface, NotFoundHttpException};
use Tymon\JWTAuth\Exceptions\{JWTException, TokenExpiredException, TokenInvalidException};
use Throwable;
use Core\Contracts\{HasHttpStatusException, HasValidationErrors};
class CustomExceptionHandler {
    use ApiResponse;
    public function register(Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, $request): JsonResponse {
            return match (true) {
                $e instanceof TokenExpiredException => $this->errorResponse(
                    __('dashboard\exception.token_expired'),
                    null,
                    Response::HTTP_UNAUTHORIZED
                ),
                $e instanceof TokenInvalidException => $this->errorResponse(
                    __('dashboard\exception.token_invalid'),
                    null,
                    Response::HTTP_UNAUTHORIZED
                ),
                $e instanceof JWTException => $this->errorResponse(
                    __('dashboard\exception.token_not_provided'),
                    null,
                    Response::HTTP_UNAUTHORIZED
                ),
                $e instanceof ValidationException => $this->errorResponse(
                    __('dashboard\exception.validation_failed'),
                    $e->errors(),
                    Response::HTTP_UNPROCESSABLE_ENTITY
                ),
                $e instanceof AuthenticationException => $this->errorResponse(
                    __('dashboard\exception.unauthenticated_access'),
                    null,
                    Response::HTTP_UNAUTHORIZED
                ),
                $e instanceof AuthorizationException => $this->errorResponse(
                    __('dashboard\exception.action_unauthorized'),
                    null,
                    Response::HTTP_FORBIDDEN
                ),
                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => $this->errorResponse(
                    __('dashboard\exception.resource_not_found'),
                    null,
                    Response::HTTP_NOT_FOUND
                ),
                $e instanceof HasValidationErrors && $e instanceof HasHttpStatusException => $this->errorResponse(
                    $e->getMessage(),
                    $e->errors(),
                    $e->statusCode()
                ),
                $e instanceof HasHttpStatusException => $this->errorResponse(
                    $e->getMessage(),
                    null,
                    $e->statusCode()
                ),
                $e instanceof HttpExceptionInterface => $this->httpExceptionResponse($e),
                default => $this->errorResponse(
                    config('app.debug') ? $e->getMessage() : __('dashboard\exception.internal_server_error'),
                    config('app.debug') ? ['trace' => $e->getTraceAsString()] : null,
                    Response::HTTP_INTERNAL_SERVER_ERROR
                ),
            };
        });
    }

    /**
     * Laravel hands the render callback the *prepared* exception, so policy denials arrive as
     * AccessDeniedHttpException and throttling as ThrottleRequestsException. Both used to fall
     * through to the generic 500 branch.
     */
    private function httpExceptionResponse(HttpExceptionInterface $e): JsonResponse {
        $status = $e->getStatusCode();
        $message = match (true) {
            $status === Response::HTTP_FORBIDDEN => __('dashboard\exception.action_unauthorized'),
            $status === Response::HTTP_METHOD_NOT_ALLOWED => __('dashboard\exception.method_not_allowed'),
            $status === Response::HTTP_TOO_MANY_REQUESTS => __('dashboard\exception.too_many_requests'),
            $status >= 500 && !config('app.debug') => __('dashboard\exception.internal_server_error'),
            $e->getMessage() !== '' => $e->getMessage(),
            default => Response::$statusTexts[$status] ?? __('dashboard\exception.internal_server_error'),
        };
        return $this->errorResponse($message, null, $status)->withHeaders($e->getHeaders());
    }
}

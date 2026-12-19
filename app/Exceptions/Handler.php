<?php

namespace App\Exceptions;

use App\Models\Book;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return $this->renderApiException($e);
        });
    }

    /**
     * エラーを JSON で返すかどうか
     *
     * API（api/*）は Accept ヘッダーの指定がなくても常に JSON でエラーを返す。
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        return $request->is('api/*') || parent::shouldReturnJson($request, $e);
    }

    /**
     * API のエラーを日本語メッセージの JSON に変換する
     *
     * 形式は Laravel 標準の {"message": "...", "errors": {...}}（errors は 422 のときだけ）。
     * ここで扱わない例外（401・403・429 など）は null を返し、Laravel 標準の JSON に任せる。
     * 500 の詳細はレスポンスに含めず、ログにだけ記録する（記録は report() が別途行う）。
     */
    private function renderApiException(Throwable $e): ?JsonResponse
    {
        if ($e instanceof ValidationException) {
            return response()->json([
                'message' => '入力内容に誤りがあります',
                'errors' => $e->errors(),
            ], $e->status);
        }

        if ($e instanceof NotFoundHttpException) {
            return response()->json(['message' => $this->notFoundMessage($e)], JsonResponse::HTTP_NOT_FOUND);
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return response()->json(
                ['message' => '許可されていないメソッドです'],
                JsonResponse::HTTP_METHOD_NOT_ALLOWED,
                $e->getHeaders(),
            );
        }

        if ($e instanceof HttpExceptionInterface
            || $e instanceof HttpResponseException
            || $e instanceof AuthenticationException) {
            return null;
        }

        return response()->json(['message' => 'サーバーエラーが発生しました'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 404 のメッセージ（書籍が見つからない場合と、URL が存在しない場合で分ける）
     *
     * ルートモデルバインディングで見つからなかった場合、ModelNotFoundException が NotFoundHttpException に変換されて届く。
     */
    private function notFoundMessage(NotFoundHttpException $e): string
    {
        $previous = $e->getPrevious();

        if ($previous instanceof ModelNotFoundException && $previous->getModel() === Book::class) {
            return '書籍が見つかりません';
        }

        return 'ページが見つかりません';
    }
}

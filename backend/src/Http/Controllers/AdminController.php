<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AdminRecipeController;
use App\Http\Controllers\Admin\AdminSubmissionController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\HttpException;
use App\Http\Input;
use App\Support\AdminGuard;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台入口。
 *
 * 前端沿用 /api/admin.php?action=xxx 一个地址，所以这里只做两件事：
 * 1. 拦下「写操作用 GET」的请求；
 * 2. 按 action 分发给对应模块的控制器。
 *
 * 具体逻辑在 Admin\ 下的四个控制器里，按内容 / 账号 / 审核 / 页面分开。
 */
final class AdminController
{
    private const WRITE_ACTIONS = [
        'recipe-save', 'recipe-delete',
        'ingredient-save', 'ingredient-delete',
        'user-save', 'user-password', 'user-delete',
        'data-cleanup',
        'submission-approve', 'submission-reject',
    ];

    public function dispatch(Request $request, ResponseInterface $response): ResponseInterface
    {
        // 与原实现一致：先确认是管理员，再判断请求方法。
        AdminGuard::requireUser();

        $action = Input::query($request, 'action');

        if (in_array($action, self::WRITE_ACTIONS, true) && $request->getMethod() !== 'POST') {
            throw new HttpException(405, '该操作只接受 POST 请求。', [], ['Allow' => 'POST, OPTIONS']);
        }

        return match ($action) {
            'overview' => (new AdminPageController())->overview($request, $response),
            'recipes' => (new AdminPageController())->recipes($request, $response),
            'recipe' => (new AdminPageController())->recipe($request, $response),
            'ingredients' => (new AdminPageController())->ingredients($request, $response),
            'ingredient' => (new AdminPageController())->ingredient($request, $response),
            'audit' => (new AdminPageController())->audit($request, $response),
            'audit-log' => (new AdminPageController())->auditLog($request, $response),
            'data-cleanup' => (new AdminPageController())->cleanup($request, $response),

            'recipe-save' => (new AdminRecipeController())->saveRecipe($request, $response),
            'recipe-delete' => (new AdminRecipeController())->deleteRecipe($request, $response),
            'ingredient-save' => (new AdminRecipeController())->saveIngredient($request, $response),
            'ingredient-delete' => (new AdminRecipeController())->deleteIngredient($request, $response),

            'users' => (new AdminUserController())->index($request, $response),
            'user-save' => (new AdminUserController())->save($request, $response),
            'user-password' => (new AdminUserController())->resetPassword($request, $response),
            'user-delete' => (new AdminUserController())->delete($request, $response),

            'submissions' => (new AdminSubmissionController())->index($request, $response),
            'submission-approve' => (new AdminSubmissionController())->approve($request, $response),
            'submission-reject' => (new AdminSubmissionController())->reject($request, $response),

            default => throw HttpException::badRequest('未知的后台操作。'),
        };
    }
}

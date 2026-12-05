<?php

declare(strict_types=1);

/**
 * 路由表。
 *
 * 路径与旧接口一一对应（.php 后缀由 NormalizePathMiddleware 去掉），
 * 前端一行都不用改。新增接口只在这里登记，控制器里不出现 URL。
 */

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\FavoritesController;
use App\Http\Controllers\FridgeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\UploadController;
use Slim\App;

return static function (App $app): void {
    // 浏览类（只读）
    $app->get('/api/health', [CatalogController::class, 'health']);
    $app->get('/api/canteens', [CatalogController::class, 'canteens']);
    $app->get('/api/recipes', [CatalogController::class, 'recipes']);
    $app->get('/api/recipe', [CatalogController::class, 'recipe']);
    $app->get('/api/ingredients', [CatalogController::class, 'ingredients']);
    $app->get('/api/ingredient', [CatalogController::class, 'ingredient']);
    $app->get('/api/ingredient-nutrition', [CatalogController::class, 'ingredientNutrition']);
    $app->get('/api/rankings', [CatalogController::class, 'rankings']);
    $app->get('/api/recipe-batch', [CatalogController::class, 'recipeBatch']);
    $app->get('/api/fridge', [FridgeController::class, 'show']);

    // 社区互动
    $app->post('/api/recipe-view', [CommunityController::class, 'recordView']);
    $app->map(['GET', 'POST'], '/api/reviews', [CommunityController::class, 'reviews']);
    $app->map(['GET', 'POST'], '/api/meetups', [CommunityController::class, 'meetups']);

    // 账号
    $app->post('/api/auth/login', [AuthController::class, 'login']);
    $app->post('/api/auth/register', [AuthController::class, 'register']);
    $app->post('/api/auth/logout', [AuthController::class, 'logout']);
    $app->get('/api/auth/me', [AuthController::class, 'me']);
    $app->post('/api/auth/profile', [AuthController::class, 'profile']);

    // 需要登录
    $app->map(['GET', 'POST'], '/api/favorites', [FavoritesController::class, 'handle']);
    $app->map(['GET', 'POST'], '/api/menus', [MenuController::class, 'handle']);
    $app->map(['GET', 'POST'], '/api/submissions', [SubmissionController::class, 'handle']);

    // 后台：一个地址 + action 参数，与旧接口保持一致
    $app->map(['GET', 'POST'], '/api/admin', [AdminController::class, 'dispatch']);

    // 投稿配图：上传接口需登录；图片本身公开读取
    $app->post('/api/upload', [UploadController::class, 'store']);
    $app->get('/uploads/{path:.*}', [UploadController::class, 'show']);
};

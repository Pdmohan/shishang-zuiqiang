<?php

declare(strict_types=1);

/**
 * 统一入口。
 *
 * 所有接口都从这里进来，由 Slim 路由分发到控制器；
 * public/api 下不再有独立的可执行脚本。
 */

use App\ApiApp;
use App\Support\FatalHandler;

require dirname(__DIR__) . '/vendor/autoload.php';

FatalHandler::register();

ApiApp::create()->run();

<?php
declare(strict_types=1);

// // TEMP DEBUG — remove after confirming auth works
// if ($_SERVER['REQUEST_URI'] === '/backend/public/debug-token') {
//     echo json_encode([
//         'HTTP_AUTHORIZATION'          => $_SERVER['HTTP_AUTHORIZATION'] ?? 'NOT SET',
//         'REDIRECT_HTTP_AUTHORIZATION' => $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? 'NOT SET',
//         'getallheaders'               => getallheaders(),
//     ]);
//     exit();
// }

// ── Force Authorization header for XAMPP ─────────────────────────────────────
if (!isset($_SERVER['HTTP_AUTHORIZATION'])) {
    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower($k) === 'authorization') {
                $_SERVER['HTTP_AUTHORIZATION'] = $v;
                break;
            }
        }
    }
}


// ── Bootstrap ────────────────────────────────────────────────────────────────
define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/env.php';

require_once ROOT_PATH . '/middleware/CorsMiddleware.php';
CorsMiddleware::apply();

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/config/constants.php';

require_once ROOT_PATH . '/core/GlobalExceptionHandler.php';
// GlobalExceptionHandler::register();
// Replace with this to expose raw errors:
set_exception_handler(function(\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error'   => $e->getMessage(),
        'type'    => get_class($e),
        'file'    => str_replace(ROOT_PATH, '', $e->getFile()), // hide full path
        'line'    => $e->getLine(),
    ]);
    exit();
});

set_error_handler(function($severity, $message, $file, $line) {
    throw new \ErrorException($message, 0, $severity, $file, $line);
});


require_once ROOT_PATH . '/core/Router.php';
require_once ROOT_PATH . '/helpers/Response.php';
require_once ROOT_PATH . '/helpers/Validator.php';
require_once ROOT_PATH . '/helpers/IdValidator.php';
require_once ROOT_PATH . '/exceptions/AppException.php';

// ── Middleware classes (loaded for route use) ─────────────────────────────────
require_once ROOT_PATH . '/middleware/AuthMiddleware.php';
require_once ROOT_PATH . '/middleware/TenantMiddleware.php';
require_once ROOT_PATH . '/middleware/SuperAdminMiddleware.php';
require_once ROOT_PATH . '/middleware/RateLimitMiddleware.php';

// ── Controllers ───────────────────────────────────────────────────────────────
require_once ROOT_PATH . '/controllers/AuthController.php';
require_once ROOT_PATH . '/controllers/SuperAdminController.php';
require_once ROOT_PATH . '/controllers/RestaurantAdminController.php';
require_once ROOT_PATH . '/controllers/StaffController.php';
require_once ROOT_PATH . '/controllers/TableController.php';
require_once ROOT_PATH . '/controllers/MenuController.php';
require_once ROOT_PATH . '/controllers/OrderController.php';
require_once ROOT_PATH . '/controllers/KitchenController.php';
require_once ROOT_PATH . '/controllers/PaymentController.php';
require_once ROOT_PATH . '/controllers/InventoryController.php';
require_once ROOT_PATH . '/controllers/ReportController.php';

// ── Services & Repos (loaded lazily by controllers, but preload core ones) ────
require_once ROOT_PATH . '/services/AuthService.php';
require_once ROOT_PATH . '/services/ActivityLogger.php';
require_once ROOT_PATH . '/services/PlanEnforcementService.php';
require_once ROOT_PATH . '/services/OrderService.php';
require_once ROOT_PATH . '/services/InventoryService.php';
require_once ROOT_PATH . '/services/ReportService.php';
require_once ROOT_PATH . '/repositories/UserRepository.php';
require_once ROOT_PATH . '/repositories/RestaurantRepository.php';
require_once ROOT_PATH . '/repositories/TableRepository.php';
require_once ROOT_PATH . '/repositories/CategoryRepository.php';
require_once ROOT_PATH . '/repositories/MenuItemRepository.php';
require_once ROOT_PATH . '/repositories/OrderRepository.php';
require_once ROOT_PATH . '/repositories/OrderItemRepository.php';
require_once ROOT_PATH . '/repositories/PaymentRepository.php';
require_once ROOT_PATH . '/repositories/InventoryRepository.php';
require_once ROOT_PATH . '/repositories/ActivityLogRepository.php';
require_once ROOT_PATH . '/lib/JWT.php';

// ── Router ────────────────────────────────────────────────────────────────────
$router = new Router();

$auth        = [AuthMiddleware::class];
$authTenant  = [AuthMiddleware::class, TenantMiddleware::class];
$authSuper   = [AuthMiddleware::class, SuperAdminMiddleware::class];
$rate        = [RateLimitMiddleware::class];

// ────────────────────────────────────────────────────────────────────────────
// AUTH ROUTES (public)
// ────────────────────────────────────────────────────────────────────────────
$router->post('/api/auth/login',                    [AuthController::class, 'login'],               $rate);
$router->post('/api/auth/register',                 [AuthController::class, 'register'],            $rate);
$router->post('/api/auth/superadmin/setup',         [AuthController::class, 'registerSuperAdmin'],  $rate);
$router->get('/api/auth/me',                        [AuthController::class, 'me'],                  $auth);

// ────────────────────────────────────────────────────────────────────────────
// SUPERADMIN ROUTES
// ────────────────────────────────────────────────────────────────────────────
$router->get('/api/superadmin/dashboard',                       [SuperAdminController::class, 'dashboard'],           $authSuper);
$router->get('/api/superadmin/restaurants',                     [SuperAdminController::class, 'listRestaurants'],     $authSuper);
$router->get('/api/superadmin/restaurants/{id}',                [SuperAdminController::class, 'getRestaurant'],       $authSuper);
$router->post('/api/superadmin/restaurants',                    [SuperAdminController::class, 'createRestaurant'],    $authSuper);
$router->put('/api/superadmin/restaurants/{id}/toggle',         [SuperAdminController::class, 'toggleRestaurant'],   $authSuper);
$router->put('/api/superadmin/restaurants/{id}/plan',           [SuperAdminController::class, 'updatePlan'],         $authSuper);
$router->post('/api/superadmin/restaurants/{id}/reset-password',[SuperAdminController::class, 'resetAdminPassword'], $authSuper);
$router->get('/api/superadmin/activity-logs',                   [SuperAdminController::class, 'getActivityLogs'],    $authSuper);
$router->get('/api/superadmin/users',                           [SuperAdminController::class, 'listUsers'],          $authSuper);

// ────────────────────────────────────────────────────────────────────────────
// RESTAURANT ADMIN ROUTES
// ────────────────────────────────────────────────────────────────────────────
$router->get('/api/admin/dashboard',        [RestaurantAdminController::class, 'dashboard'],      $authTenant);
$router->get('/api/admin/activity-logs',    [RestaurantAdminController::class, 'getActivityLogs'],$authTenant);
$router->get('/api/admin/plan-usage',       [RestaurantAdminController::class, 'getPlanUsage'],   $authTenant);

// Staff
$router->get('/api/admin/staff',            [StaffController::class, 'index'],         $authTenant);
$router->post('/api/admin/staff',           [StaffController::class, 'store'],         $authTenant);
$router->put('/api/admin/staff/{id}',       [StaffController::class, 'update'],        $authTenant);
$router->put('/api/admin/staff/{id}/toggle',[StaffController::class, 'toggle'],        $authTenant);
$router->post('/api/admin/staff/{id}/reset-password', [StaffController::class, 'resetPassword'], $authTenant);
$router->delete('/api/admin/staff/{id}',   [StaffController::class, 'destroy'],        $authTenant);

// Tables
$router->get('/api/tables',                 [TableController::class, 'index'],          $authTenant);
$router->post('/api/tables',                [TableController::class, 'store'],          $authTenant);
$router->put('/api/tables/{id}',            [TableController::class, 'update'],         $authTenant);
$router->delete('/api/tables/{id}',         [TableController::class, 'destroy'],        $authTenant);

// Menu
$router->get('/api/menu/categories',                    [MenuController::class, 'categories'],     $authTenant);
$router->post('/api/menu/categories',                   [MenuController::class, 'storeCategory'],  $authTenant);
$router->put('/api/menu/categories/{id}',               [MenuController::class, 'updateCategory'], $authTenant);
$router->delete('/api/menu/categories/{id}',            [MenuController::class, 'destroyCategory'],$authTenant);
$router->get('/api/menu/items',                         [MenuController::class, 'items'],          $authTenant);
$router->post('/api/menu/items',                        [MenuController::class, 'storeItem'],      $authTenant);
$router->put('/api/menu/items/{id}',                    [MenuController::class, 'updateItem'],     $authTenant);
$router->put('/api/menu/items/{id}/toggle',             [MenuController::class, 'toggleItem'],     $authTenant);
$router->delete('/api/menu/items/{id}',                 [MenuController::class, 'destroyItem'],    $authTenant);

// Orders
$router->get('/api/orders',                 [OrderController::class, 'index'],          $authTenant);
$router->get('/api/orders/active',          [OrderController::class, 'active'],         $authTenant);
$router->get('/api/orders/poll',            [OrderController::class, 'poll'],           $authTenant);
$router->get('/api/orders/my',              [OrderController::class, 'myOrders'],       $authTenant);
$router->get('/api/orders/{id}',            [OrderController::class, 'show'],           $authTenant);
$router->post('/api/orders',                [OrderController::class, 'store'],          $authTenant);
$router->put('/api/orders/{id}/items',      [OrderController::class, 'updateItems'],    $authTenant);
$router->put('/api/orders/{id}/status',     [OrderController::class, 'updateStatus'],   $authTenant);

// Kitchen
$router->get('/api/kitchen/board',                      [KitchenController::class, 'board'],             $authTenant);
$router->get('/api/kitchen/poll',                       [KitchenController::class, 'poll'],              $authTenant);
$router->put('/api/kitchen/orders/{id}/status',         [KitchenController::class, 'updateOrderStatus'], $authTenant);
$router->put('/api/kitchen/items/{item_id}/status',     [KitchenController::class, 'updateItemStatus'],  $authTenant);

// Payments & Billing
$router->get('/api/billing/{order_id}/preview',         [PaymentController::class, 'billPreview'],   $authTenant);
$router->post('/api/billing/{order_id}/pay',            [PaymentController::class, 'processPayment'],$authTenant);
$router->get('/api/billing/daily-summary',              [PaymentController::class, 'dailySummary'],  $authTenant);

// Inventory
$router->get('/api/inventory',              [InventoryController::class, 'index'],      $authTenant);
$router->get('/api/inventory/low-stock',    [InventoryController::class, 'lowStock'],   $authTenant);
$router->post('/api/inventory',             [InventoryController::class, 'store'],      $authTenant);
$router->put('/api/inventory/{id}',         [InventoryController::class, 'update'],     $authTenant);
$router->put('/api/inventory/{id}/adjust',  [InventoryController::class, 'adjust'],     $authTenant);
$router->get('/api/inventory/{id}/logs',    [InventoryController::class, 'logs'],       $authTenant);
$router->delete('/api/inventory/{id}',      [InventoryController::class, 'destroy'],    $authTenant);

// Reports
$router->get('/api/reports/daily',          [ReportController::class, 'daily'],         $authTenant);
$router->get('/api/reports/weekly',         [ReportController::class, 'weekly'],        $authTenant);
$router->get('/api/reports/monthly',        [ReportController::class, 'monthly'],       $authTenant);
$router->get('/api/reports/best-selling',   [ReportController::class, 'bestSelling'],   $authTenant);
$router->get('/api/reports/staff-performance', [ReportController::class, 'staffPerformance'], $authTenant);

// ── Dispatch ──────────────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Strip ONLY the physical script directory prefix (/backend/public)
// Leave /api/... intact so it matches registered routes
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
// $scriptDir = "/backend/public"

if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uri, $scriptDir)) {
    $uri = substr($uri, strlen($scriptDir));
}

$uri = '/' . ltrim($uri, '/');

// Debug — remove after confirming it works
// error_log('METHOD: ' . $method . ' | URI: ' . $uri);

$router->dispatch($method, $uri);

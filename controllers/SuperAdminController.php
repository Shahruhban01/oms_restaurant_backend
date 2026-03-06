<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/RestaurantRepository.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../repositories/ActivityLogRepository.php';
require_once __DIR__ . '/../services/ReportService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../helpers/IdValidator.php';

class SuperAdminController extends BaseController {
    private RestaurantRepository $restaurantRepo;
    private UserRepository $userRepo;
    private ReportService $reportService;
    private ActivityLogRepository $logRepo;

    public function __construct() {
        parent::__construct();
        $this->restaurantRepo = new RestaurantRepository();
        $this->userRepo       = new UserRepository();
        $this->reportService  = new ReportService();
        $this->logRepo        = new ActivityLogRepository();
    }

    public function dashboard(array $params = []): void {
        $stats = $this->reportService->getSuperAdminDashboard();
        Response::success($stats);
    }

    public function listRestaurants(array $params = []): void {
        $restaurants = $this->restaurantRepo->findAll(false);
        Response::success($restaurants);
    }

    public function getRestaurant(array $params = []): void {
        $id         = IdValidator::validate($params['id']);
        $restaurant = $this->restaurantRepo->findById($id);
        if (!$restaurant) Response::error('Restaurant not found', 404);
        Response::success($restaurant);
    }

    public function createRestaurant(array $params = []): void {
        $body = $this->getBody();
        $this->validate($body, [
            'name'           => 'required|min:2|max:100',
            'admin_name'     => 'required|min:2|max:100',
            'admin_email'    => 'required|email',
            'admin_password' => 'required|min:8',
            'plan'           => 'required|in:free,pro_once,pro_monthly,enterprise',
        ]);

        $db = get_db();
        $db->beginTransaction();
        try {
            $restaurantId = $this->restaurantRepo->create([
                'name'       => $body['name'],
                'plan'       => $body['plan'],
                'is_active'  => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $hash   = password_hash($body['admin_password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $userId = $this->userRepo->createStaff([
                'restaurant_id' => $restaurantId,
                'name'          => $body['admin_name'],
                'email'         => strtolower($body['admin_email']),
                'password_hash' => $hash,
                'role'          => 'admin',
                'is_active'     => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            $db->commit();
            ActivityLogger::log('create_restaurant', 'restaurants', $restaurantId);
            Response::success(
                ['restaurant_id' => $restaurantId, 'admin_user_id' => $userId],
                'Restaurant created successfully',
                201
            );
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function toggleRestaurant(array $params = []): void {
        $id         = IdValidator::validate($params['id']);
        $restaurant = $this->restaurantRepo->toggleActive($id);
        ActivityLogger::log('toggle_restaurant', 'restaurants', $id, ['is_active' => $restaurant['is_active']]);
        Response::success($restaurant, 'Restaurant status updated');
    }

    public function updatePlan(array $params = []): void {
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, ['plan' => 'required|in:free,pro_once,pro_monthly,enterprise']);
        $this->restaurantRepo->updateById($id, ['plan' => $body['plan']]);
        ActivityLogger::log('update_plan', 'restaurants', $id, ['plan' => $body['plan']]);
        Response::success(null, 'Plan updated successfully');
    }

    public function resetAdminPassword(array $params = []): void {
        $restaurantId = IdValidator::validate($params['id']);
        $body         = $this->getBody();
        $this->validate($body, ['password' => 'required|min:8']);

        $db   = get_db();
        $stmt = $db->prepare(
            "SELECT id FROM users WHERE restaurant_id=? AND role='admin' AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute([$restaurantId]);
        $admin = $stmt->fetch();
        if (!$admin) Response::error('Admin user not found for this restaurant', 404);

        $hash = password_hash($body['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?")
           ->execute([$hash, $admin['id']]);

        ActivityLogger::log('reset_admin_password', 'restaurants', $restaurantId);
        Response::success(null, 'Admin password reset successfully');
    }

    public function getActivityLogs(array $params = []): void {
        $logs = $this->logRepo->findAllSystem(200);
        Response::success($logs);
    }

    public function listUsers(array $params = []): void {
        $db   = get_db();
        $stmt = $db->query(
            "SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at, r.name as restaurant_name
             FROM users u
             LEFT JOIN restaurants r ON r.id=u.restaurant_id
             WHERE u.deleted_at IS NULL AND u.role != 'superadmin'
             ORDER BY u.created_at DESC
             LIMIT 500"
        );
        Response::success($stmt->fetchAll());
    }
}

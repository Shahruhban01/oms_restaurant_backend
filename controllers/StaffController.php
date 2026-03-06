<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../services/PlanEnforcementService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../helpers/IdValidator.php';

class StaffController extends BaseController {
    private UserRepository $repo;

    public function __construct() {
        parent::__construct();
        $this->repo = new UserRepository();
    }

    public function index(array $params = []): void {
        $staff = $this->repo->findStaffByRestaurant($this->restaurantId());
        Response::success($staff);
    }

    public function store(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $body = $this->getBody();
        $this->validate($body, [
            'name'     => 'required|min:2|max:100',
            'email'    => 'required|email',
            'password' => 'required|min:6',
            'role'     => 'required|in:waiter,kitchen,cashier',
        ]);

        $plan    = $GLOBALS['tenant_plan'] ?? 'free';
        $planner = new PlanEnforcementService($this->restaurantId(), $plan);
        $planner->enforceStaffLimit();

        // Unique email within restaurant
        $db   = get_db();
        $stmt = $db->prepare(
            "SELECT id FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute([strtolower($body['email'])]);
        if ($stmt->fetch()) Response::error('Email already in use', 409);

        $hash = password_hash($body['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $id   = $this->repo->createStaff([
            'restaurant_id' => $this->restaurantId(),
            'name'          => $body['name'],
            'email'         => strtolower($body['email']),
            'password_hash' => $hash,
            'role'          => $body['role'],
            'is_active'     => 1,
            'created_by'    => $this->userId(),
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        ActivityLogger::log('create_staff', 'users', $id);
        Response::success(['id' => $id], 'Staff member created', 201);
    }

    public function update(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, [
            'name' => 'required|min:2|max:100',
            'role' => 'required|in:waiter,kitchen,cashier',
        ]);

        $staff = $this->repo->findById($id);
        if (!$staff || $staff['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Staff member not found', 404);
        }

        $this->repo->updateById($id, [
            'name'       => $body['name'],
            'role'       => $body['role'],
            'updated_by' => $this->userId(),
        ]);

        ActivityLogger::log('update_staff', 'users', $id);
        Response::success(null, 'Staff member updated');
    }

    public function toggle(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $id = IdValidator::validate($params['id']);
        $this->repo->toggleActive($id, $this->restaurantId());
        ActivityLogger::log('toggle_staff', 'users', $id);
        Response::success(null, 'Staff status updated');
    }

    public function resetPassword(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, ['password' => 'required|min:6']);

        $staff = $this->repo->findById($id);
        if (!$staff || $staff['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Staff member not found', 404);
        }

        $hash = password_hash($body['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $this->repo->resetPassword($id, $hash, $this->restaurantId());
        ActivityLogger::log('reset_staff_password', 'users', $id);
        Response::success(null, 'Password reset successfully');
    }

    public function destroy(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $id    = IdValidator::validate($params['id']);
        $staff = $this->repo->findById($id);
        if (!$staff || $staff['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Staff member not found', 404);
        }
        $this->repo->softDeleteById($id, $this->restaurantId());
        ActivityLogger::log('delete_staff', 'users', $id);
        Response::success(null, 'Staff member removed');
    }
}

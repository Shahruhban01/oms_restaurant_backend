<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/TableRepository.php';
require_once __DIR__ . '/../services/PlanEnforcementService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../helpers/IdValidator.php';

class TableController extends BaseController {
    private TableRepository $repo;

    public function __construct() {
        parent::__construct();
        $this->repo = new TableRepository();
    }

    public function index(array $params = []): void {
        $tables = $this->repo->findAllByRestaurant($this->restaurantId());
        Response::success($tables);
    }

    public function store(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $body = $this->getBody();

        $validator = Validator::make($body, [
            'table_number' => 'required|min:1|max:50', // ← was 'name', now 'table_number'
            'capacity'     => 'required|integer',
        ]);

        if ($validator->fails()) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => $validator->errors()]);
            return;
        }

        $pdo  = get_db();
        $repo = new TableRepository($pdo);

        $id = $repo->create([
            'restaurant_id' => $this->restaurantId(),
            'table_number'  => trim($body['table_number']),
            'capacity'      => (int) ($body['capacity'] ?? 0),
            'status'        => 'available',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        // ActivityLogger::log(get_db(), $this->userId(), $this->restaurantId(), 'create_table', "Created table: {$body['table_number']}");
        ActivityLogger::log('create_table', 'tables', $id);
        Response::success(['id' => $id], 'Table created', 201);
    }


    public function update(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $id   = IdValidator::validate($params['id']);
        $body = $this->getBody();
        $this->validate($body, ['capacity' => 'required|integer']);

        $table = $this->repo->findById($id);
        if (!$table) Response::error('Table not found', 404);

        $this->repo->updateById($id, [
            'capacity'   => max(1, (int) $body['capacity']),
            'updated_by' => $this->userId(),
        ]);

        ActivityLogger::log('update_table', 'tables', $id);
        Response::success(null, 'Table updated');
    }

    public function destroy(array $params = []): void {
        $this->requireRole('admin', 'superadmin');
        $id    = IdValidator::validate($params['id']);
        $table = $this->repo->findById($id);
        if (!$table) Response::error('Table not found', 404);
        if ($table['status'] === 'occupied') Response::error('Cannot delete an occupied table', 409);

        $this->repo->softDeleteById($id);
        ActivityLogger::log('delete_table', 'tables', $id);
        Response::success(null, 'Table deleted');
    }
}

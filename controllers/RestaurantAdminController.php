<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../services/ReportService.php';
require_once __DIR__ . '/../services/PlanEnforcementService.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../repositories/ActivityLogRepository.php';
require_once __DIR__ . '/../services/ActivityLogger.php';

class RestaurantAdminController extends BaseController {
    private ReportService $reportService;

    public function __construct() {
        parent::__construct();
        $this->reportService = new ReportService();
    }

    public function dashboard(array $params = []): void {
        $rid  = $this->restaurantId();
        $data = $this->reportService->getAdminDashboard($rid);

        // Add plan usage
        $plan    = $GLOBALS['tenant_plan'] ?? 'free';
        $planner = new PlanEnforcementService($rid, $plan);
        $data['plan_usage'] = $planner->getUsageStats();

        Response::success($data);
    }

    public function getActivityLogs(array $params = []): void {
        $repo = new ActivityLogRepository();
        $logs = $repo->findByRestaurant($this->restaurantId());
        Response::success($logs);
    }

    public function getPlanUsage(array $params = []): void {
        $plan    = $GLOBALS['tenant_plan'] ?? 'free';
        $planner = new PlanEnforcementService($this->restaurantId(), $plan);
        Response::success($planner->getUsageStats());
    }
}

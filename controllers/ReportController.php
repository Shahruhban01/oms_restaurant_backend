<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../services/ReportService.php';

class ReportController extends BaseController {
    private ReportService $service;

    public function __construct() {
        parent::__construct();
        $this->service = new ReportService();
    }

    public function daily(array $params = []): void {
        $this->requireRole('admin', 'cashier');
        $date = $_GET['date'] ?? date('Y-m-d');
        Response::success($this->service->getDailyRevenue($this->restaurantId(), $date));
    }

    public function weekly(array $params = []): void {
        $this->requireRole('admin');
        Response::success($this->service->getWeeklyRevenue($this->restaurantId()));
    }

    public function monthly(array $params = []): void {
        $this->requireRole('admin');
        $year  = (int)($_GET['year']  ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('m'));
        Response::success($this->service->getMonthlyRevenue($this->restaurantId(), $year, $month));
    }

    public function bestSelling(array $params = []): void {
        $this->requireRole('admin');
        $limit = min(50, max(5, (int)($_GET['limit'] ?? 10)));
        Response::success($this->service->getBestSellingItems($this->restaurantId(), $limit));
    }

    public function staffPerformance(array $params = []): void {
        $this->requireRole('admin');
        Response::success($this->service->getStaffPerformance($this->restaurantId()));
    }
}

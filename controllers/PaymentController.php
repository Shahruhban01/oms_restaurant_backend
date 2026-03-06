<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../repositories/PaymentRepository.php';
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../repositories/TableRepository.php';
require_once __DIR__ . '/../services/ActivityLogger.php';
require_once __DIR__ . '/../helpers/IdValidator.php';
require_once __DIR__ . '/../config/database.php';

class PaymentController extends BaseController {
    private PaymentRepository $payRepo;
    private OrderRepository   $orderRepo;
    private TableRepository   $tableRepo;

    public function __construct() {
        parent::__construct();
        $this->payRepo   = new PaymentRepository();
        $this->orderRepo = new OrderRepository();
        $this->tableRepo = new TableRepository();
    }

    public function billPreview(array $params = []): void {
        $this->requireRole('cashier', 'admin', 'waiter');
        $id    = IdValidator::validate($params['order_id']);
        $order = $this->orderRepo->findWithItems($id);
        if (!$order || $order['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Order not found', 404);
        }
        Response::success($order);
    }

    public function processPayment(array $params = []): void {
        $this->requireRole('cashier', 'admin');
        $id   = IdValidator::validate($params['order_id']);
        $body = $this->getBody();
        $this->validate($body, [
            'payment_method' => 'required|in:cash,card,upi,other',
        ]);

        $order = $this->orderRepo->findById($id);
        if (!$order || $order['restaurant_id'] !== $this->restaurantId()) {
            Response::error('Order not found', 404);
        }
        if ($order['payment_status'] === 'paid') {
            Response::error('Order is already paid', 409);
        }
        if ($order['status'] === 'cancelled') {
            Response::error('Cannot process payment for a cancelled order', 409);
        }

        $db = get_db();
        $db->beginTransaction();
        try {
            $paymentId = $this->payRepo->createPayment([
                'order_id'       => $id,
                'restaurant_id'  => $this->restaurantId(),
                'amount'         => $order['total'],
                'payment_method' => $body['payment_method'],
                'processed_by'   => $this->userId(),
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

            $this->orderRepo->update($id, [
                'payment_status' => 'paid',
                'status'         => $order['status'] === 'ready' ? 'served' : $order['status'],
                'updated_by'     => $this->userId(),
            ]);

            // Free the table
            $this->tableRepo->setStatus($order['table_id'], 'available');

            $db->commit();
            ActivityLogger::log('process_payment', 'payments', $paymentId, [
                'order_id' => $id,
                'amount'   => $order['total'],
                'method'   => $body['payment_method'],
            ]);

            Response::success(['payment_id' => $paymentId], 'Payment processed successfully');
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function dailySummary(array $params = []): void {
        $this->requireRole('admin', 'cashier');
        $date     = $_GET['date'] ?? date('Y-m-d');
        $payments = $this->payRepo->findByRestaurantAndDate($this->restaurantId(), $date);

        $summary = [
            'date'           => $date,
            'total_revenue'  => array_sum(array_column($payments, 'amount')),
            'order_count'    => count($payments),
            'by_method'      => [],
            'payments'       => $payments,
        ];

        foreach ($payments as $p) {
            $m = $p['payment_method'];
            $summary['by_method'][$m] = ($summary['by_method'][$m] ?? 0) + (float) $p['amount'];
        }

        Response::success($summary);
    }
}

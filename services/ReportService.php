<?php
require_once __DIR__ . '/../config/database.php';

class ReportService {
    private PDO $db;

    public function __construct() {
        $this->db = get_db();
    }

    public function getDailyRevenue(int $restaurantId, string $date): array {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) as order_count,
                COALESCE(SUM(total), 0) as revenue,
                COALESCE(SUM(tax_amount), 0) as tax_collected,
                COALESCE(SUM(discount), 0) as discounts_given
             FROM orders
             WHERE restaurant_id = ? AND DATE(created_at) = ? AND status = 'served' AND deleted_at IS NULL"
        );
        $stmt->execute([$restaurantId, $date]);
        return $stmt->fetch();
    }

    public function getWeeklyRevenue(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT
                DATE(created_at) as date,
                COUNT(*) as order_count,
                COALESCE(SUM(total), 0) as revenue
             FROM orders
             WHERE restaurant_id = ?
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
               AND status = 'served'
               AND deleted_at IS NULL
             GROUP BY DATE(created_at)
             ORDER BY date ASC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    public function getMonthlyRevenue(int $restaurantId, int $year, int $month): array {
        $stmt = $this->db->prepare(
            "SELECT
                DAY(created_at) as day,
                COUNT(*) as order_count,
                COALESCE(SUM(total), 0) as revenue
             FROM orders
             WHERE restaurant_id = ?
               AND YEAR(created_at) = ?
               AND MONTH(created_at) = ?
               AND status = 'served'
               AND deleted_at IS NULL
             GROUP BY DAY(created_at)
             ORDER BY day ASC"
        );
        $stmt->execute([$restaurantId, $year, $month]);
        return $stmt->fetchAll();
    }

    public function getBestSellingItems(int $restaurantId, int $limit = 10): array {
        $stmt = $this->db->prepare(
            "SELECT
                oi.menu_item_id,
                oi.name,
                SUM(oi.quantity) as total_sold,
                SUM(oi.total_price) as total_revenue
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE oi.restaurant_id = ? AND o.status = 'served' AND oi.deleted_at IS NULL
             GROUP BY oi.menu_item_id, oi.name
             ORDER BY total_sold DESC
             LIMIT ?"
        );
        $stmt->execute([$restaurantId, $limit]);
        return $stmt->fetchAll();
    }

    public function getStaffPerformance(int $restaurantId): array {
        $stmt = $this->db->prepare(
            "SELECT
                u.id,
                u.name,
                u.role,
                COUNT(o.id) as total_orders,
                COALESCE(SUM(o.total), 0) as total_revenue_handled,
                COUNT(CASE WHEN DATE(o.created_at) = CURDATE() THEN 1 END) as today_orders
             FROM users u
             LEFT JOIN orders o ON o.created_by = u.id AND o.status = 'served' AND o.deleted_at IS NULL
             WHERE u.restaurant_id = ? AND u.role IN ('waiter','cashier') AND u.deleted_at IS NULL
             GROUP BY u.id, u.name, u.role
             ORDER BY total_orders DESC"
        );
        $stmt->execute([$restaurantId]);
        return $stmt->fetchAll();
    }

    public function getAdminDashboard(int $restaurantId): array {
        $db = $this->db;

        $today = function(string $sql, array $params) use ($db) {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        };

        return [
            'today_orders'         => (int)   $today("SELECT COUNT(*) FROM orders WHERE restaurant_id=? AND DATE(created_at)=CURDATE() AND deleted_at IS NULL", [$restaurantId]),
            'today_revenue'        => (float)  $today("SELECT COALESCE(SUM(total),0) FROM orders WHERE restaurant_id=? AND DATE(created_at)=CURDATE() AND status='served' AND deleted_at IS NULL", [$restaurantId]),
            'active_tables'        => (int)   $today("SELECT COUNT(*) FROM tables WHERE restaurant_id=? AND status='occupied' AND deleted_at IS NULL", [$restaurantId]),
            'staff_count'          => (int)   $today("SELECT COUNT(*) FROM users WHERE restaurant_id=? AND role IN ('waiter','kitchen','cashier') AND is_active=1 AND deleted_at IS NULL", [$restaurantId]),
            'pending_kitchen_orders' => (int) $today("SELECT COUNT(*) FROM orders WHERE restaurant_id=? AND status IN ('pending','preparing') AND deleted_at IS NULL", [$restaurantId]),
            'low_stock_alerts'     => (int)   $today("SELECT COUNT(*) FROM inventory WHERE restaurant_id=? AND quantity<=low_stock_threshold AND deleted_at IS NULL", [$restaurantId]),
        ];
    }

    public function getSuperAdminDashboard(): array {
        $db = $this->db;
        $q  = fn(string $sql) => (int)(($stmt = $db->query($sql)) ? $stmt->fetchColumn() : 0);

        return [
            'total_restaurants'  => $q("SELECT COUNT(*) FROM restaurants WHERE deleted_at IS NULL"),
            'active_restaurants' => $q("SELECT COUNT(*) FROM restaurants WHERE is_active=1 AND deleted_at IS NULL"),
            'suspended_restaurants' => $q("SELECT COUNT(*) FROM restaurants WHERE is_active=0 AND deleted_at IS NULL"),
            'total_users'        => $q("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
            'total_orders'       => $q("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL"),
            'today_orders'       => $q("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE() AND deleted_at IS NULL"),
        ];
    }
}

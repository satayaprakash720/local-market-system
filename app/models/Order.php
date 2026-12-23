<?php
class Order
{
    private $db;

    public function __construct($database)
    {
        $this->db = $database;
    }

    public function getUnreadOrdersCount($farmer_id)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM orders WHERE farmer_id = ? AND is_read = 0");
        $stmt->execute([$farmer_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    public function markOrdersAsRead($farmer_id)
    {
        $stmt = $this->db->prepare("UPDATE orders SET is_read = 1 WHERE farmer_id = ?");
        $stmt->execute([$farmer_id]);
    }
}

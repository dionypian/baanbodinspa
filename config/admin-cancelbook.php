<?php
require_once 'db-connect.php';
require_once 'auto_assign.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'] ?? null;

    if (!empty($booking_id)) {
        try {
            $pdo->beginTransaction();

            // 1. ดึงวันที่จองของคิวที่จะยกเลิกเก็บไว้ก่อน
            $stmt_info = $pdo->prepare("SELECT booking_date, booking_time FROM bookings WHERE id = :id");
            $stmt_info->execute([':id' => $booking_id]);
            $booking_info = $stmt_info->fetch(PDO::FETCH_ASSOC);

            if (!$booking_info) {
                $pdo->rollBack();
                header("Location: dashboard.php?tab=queue");
                exit();
            }

            $booking_date = $booking_info['booking_date'];
            $booking_datetime = strtotime($booking_info['booking_date'] . ' ' . $booking_info['booking_time']);

            // เวลาผ่านไปแล้วไม่สามารถยกเลิกคิวได้
            if ($booking_datetime <= time()) {
                $pdo->rollBack();
                $filter_date = $_GET['filter_date'] ?? $booking_date;
                header("Location: dashboard.php?tab=queue&filter_date=" . urlencode($filter_date));
                exit();
            }

            // 2. อัปเดตสถานะเป็น cancelled และปลด staff_id ออก
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled', staff_id = NULL WHERE id = :id");
            $stmt->execute([':id' => $booking_id]);

            // 3. สั่งจัดสรรคิวของวันนั้นใหม่ทันที
            if ($booking_date) {
                rebalanceBookingsForDate($pdo, $booking_date);
            }

            $pdo->commit();

            // ดึงค่า filter_date เดิมมาด้วย เพื่อให้เมื่อกดเสร็จแล้วยังอยู่หน้าที่เลือกวันเดิมไว้
            $filter_date = $_GET['filter_date'] ?? date('Y-m-d');
            header("Location: dashboard.php?tab=queue&filter_date=" . urlencode($filter_date));
            exit();

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            die("เกิดข้อผิดพลาด: " . $e->getMessage());
        }
    } else {
        header("Location: dashboard.php?tab=queue");
        exit();
    }
}
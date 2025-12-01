<?php
require_once 'database.php';

// Migration: adjust leave_balances defaults and cap existing totals to 6 (annual leave)
// WARNING: This will change existing balances. Backup your database if needed.

// Alter table defaults
$alter_sql = "ALTER TABLE leave_balances MODIFY total_days INT DEFAULT 6, MODIFY remaining_days INT DEFAULT 6";
if ($conn->query($alter_sql) === TRUE) {
    echo "Altered leave_balances defaults to 6.<br>";
} else {
    echo "Error altering table: " . $conn->error . "<br>";
}

// Cap existing total_days to 6 where greater than 6, then recompute remaining_days = total_days - used_days (min 0)
$select_sql = "SELECT id, user_id, total_days, used_days FROM leave_balances";
$res = $conn->query($select_sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $id = (int)$row['id'];
        $total = (int)$row['total_days'];
        $used = (int)$row['used_days'];
        $new_total = $total > 6 ? 6 : $total;
        $new_remaining = $new_total - $used;
        if ($new_remaining < 0) $new_remaining = 0;

        $update_sql = "UPDATE leave_balances SET total_days = ?, remaining_days = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("iii", $new_total, $new_remaining, $id);
        $stmt->execute();
    }
    echo "Adjusted existing balances (capped to 6 where applicable).<br>";
} else {
    echo "Error reading balances: " . $conn->error . "<br>";
}

$conn->close();
?>
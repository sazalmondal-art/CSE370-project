<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function db(): mysqli {
    static $conn = null;
    if ($conn instanceof mysqli) return $conn;

    $conn = new mysqli("localhost", "root", "", "hotel_management");
    $conn->set_charset("utf8mb4");
    return $conn;
}

/**
 * Safe next-id (NO AUTO_INCREMENT in DB).
 * Only allow these known tables/PKs.
 */
function next_id(string $table): int {
    $map = [
        'users'       => 'user_id',
        'room'        => 'room_id',
        'reservation' => 'reservation_id',
        'payment'     => 'payment_id',
        'feedback'    => 'review_id',
    ];
    if (!isset($map[$table])) throw new Exception("next_id not allowed for table: $table");

    $pk = $map[$table];
    $sql = "SELECT COALESCE(MAX(`$pk`),0)+1 AS n FROM `$table`";
    $res = db()->query($sql);
    $row = $res->fetch_assoc();
    return (int)$row['n'];
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

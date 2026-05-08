<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$conn = new mysqli("127.0.0.1", "root", "", "restaurant", 3307);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => $conn->connect_error]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$table_no = $data['table_no'] ?? 'N/A';
$items    = $data['items'] ?? [];

if (empty($items)) {
    echo json_encode(["success" => false, "error" => "No items"]);
    exit;
}

foreach ($items as $item) {
    $item_name = $conn->real_escape_string($item['name']);
    $item_cat  = $conn->real_escape_string($item['cat'] ?? 'Food');
    $qty       = (int)$item['qty'];
    $price     = (int)$item['price'];

    $sql = "INSERT INTO orders (table_no, item_name, item_cat, qty, price, status)
            VALUES ('$table_no', '$item_name', '$item_cat', $qty, $price, 'Pending')";
    $conn->query($sql);
}

echo json_encode(["success" => true]);
$conn->close();
?>
<?php

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
require_once '../../lib/env.php';

function propertyVerificationResponse($status, $payload) {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$propertyNumber = trim((string) ($input['property_number'] ?? ''));
if ($propertyNumber === '') propertyVerificationResponse(422, ['status' => 'error', 'message' => 'Enter a property number.']);

try {
    $connection = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $uname, $pw, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $columns = $connection->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'property_item'");
    $columns->execute([':db' => $db]);
    $available = array_map(static function ($row) { return $row['COLUMN_NAME']; }, $columns->fetchAll());
    $candidates = ['property_number', 'property_no', 'property_item_number', 'property_item_no', 'item_number', 'item_no'];
    $numberColumn = null;
    foreach ($candidates as $candidate) if (in_array($candidate, $available, true)) { $numberColumn = $candidate; break; }
    if (!$numberColumn) propertyVerificationResponse(500, ['status' => 'error', 'message' => 'The property-number column could not be identified.']);

    $statement = $connection->prepare('SELECT * FROM `property_item` WHERE CAST(`' . str_replace('`', '``', $numberColumn) . '` AS CHAR) = :property_number LIMIT 1');
    $statement->execute([':property_number' => $propertyNumber]);
    $property = $statement->fetch();
    if (!$property) propertyVerificationResponse(404, ['status' => 'not_found', 'message' => 'No property record matched that property number.']);
    propertyVerificationResponse(200, ['status' => 'success', 'property' => $property]);
} catch (PDOException $exception) {
    error_log('Property verification lookup failed: ' . $exception->getMessage());
    propertyVerificationResponse(500, ['status' => 'error', 'message' => 'The property verification service is temporarily unavailable.']);
}

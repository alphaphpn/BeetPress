<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (
	!isset($_SESSION['d2s8wu_ustat']) ||
	!isset($_SESSION['d2s8wu_verified']) ||
	!isset($_SESSION['d2s8wu_xdel']) ||
	!isset($_SESSION['d2s8wu_ulevel'])
) {
	echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
	exit;
}

if (
	$_SESSION['d2s8wu_ustat'] != 1 ||
	$_SESSION['d2s8wu_verified'] != 1 ||
	$_SESSION['d2s8wu_xdel'] != 0 ||
	!in_array((int) $_SESSION['d2s8wu_ulevel'], [1, 2, 15, 16, 17], true)
) {
	echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
	exit;
}

require_once dirname(__DIR__, 2) . '/model/payroll/index.php';

function payroll_create_value($key)
{
	return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
}

$requiredFields = [
	'top_employee'      => 'Employee',
	'payroll_period'    => 'Period',
	'agency_lgu'        => 'Agency / LGU',
	'payroll_fund'      => 'Fund',
	'total_month'       => 'No. of Months',
	'office_head_name'  => 'Office Head Name',
	'head_position'     => 'Office Head Position',
	'accountant_name'   => 'Accountant Name',
	'accountant_position' => 'Accountant Position',
	'treasurer_name'    => 'Treasurer Name',
	'treasurer_position' => 'Treasurer Position',
	'agency_head_name'  => 'Agency Head Name',
	'agency_position'   => 'Agency Head Position',
	'cashier_name'      => 'Cashier Name',
	'cashier_position'  => 'Cashier Position',
];

$data = [];
$missingFields = [];

foreach ($requiredFields as $field => $label) {
	$value = payroll_create_value($field);
	if ($value === '') {
		$missingFields[] = $label;
		continue;
	}
	$data[$field] = $value;
}

if ($missingFields) {
	echo json_encode([
		'status' => 'error',
		'message' => 'Please enter: ' . implode(', ', $missingFields) . '.'
	]);
	exit;
}

if (!preg_match('/^[1-9][0-9]*$/', (string) $data['total_month'])) {
	echo json_encode(['status' => 'error', 'message' => 'No. of Months must be a positive number.']);
	exit;
}
$data['total_month'] = (int) $data['total_month'];
$data['office'] = payroll_create_value('office');
$data['address'] = payroll_create_value('address');
$data['responsibility_center'] = payroll_create_value('responsibility_center');
$data['account_code'] = payroll_create_value('account_code');

try {
	$payroll = new payrollCRUD();
	$record = $payroll->create_payrollCRUD($data);

	if (!$record || !is_array($record)) {
		echo json_encode(['status' => 'error', 'message' => 'Unable to save the new payroll record.']);
		exit;
	}

	echo json_encode([
		'status' => 'success',
		'message' => 'Payroll saved successfully.',
		'payroll_id' => (int) $record['payroll_id'],
		'payroll_code' => $record['payroll_code'],
		'record' => $record
	]);
} catch (RuntimeException $e) {
	echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
	error_log('Payroll create error: ' . $e->getMessage());
	echo json_encode(['status' => 'error', 'message' => 'Unable to save the new payroll record.']);
}

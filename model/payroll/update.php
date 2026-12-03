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

$payrollIdRaw = $_POST['payroll_id'] ?? null;
if ($payrollIdRaw === null || $payrollIdRaw === '' || !is_numeric($payrollIdRaw)) {
	echo json_encode(['status' => 'error', 'message' => 'Invalid payroll record.']);
	exit;
}
$payrollId = (int) $payrollIdRaw;

function payroll_post($key, $default = '')
{
	if (!isset($_POST[$key])) {
		return $default;
	}
	$value = $_POST[$key];
	if (is_string($value)) {
		return trim($value);
	}
	return $value;
}

function payroll_nullable_number($value)
{
	if ($value === '' || $value === null) {
		return null;
	}
	$normalized = str_replace(',', '', trim((string) $value));
	if ($normalized === '' || !is_numeric($normalized)) {
		return null;
	}
	return $normalized;
}

try {
	$payroll = new payrollCRUD();
	$payroll->getConnection();

	$existingStmt = $payroll->cnn->prepare('SELECT * FROM payroll_tbl WHERE payroll_id = :payroll_id LIMIT 1');
	$existingStmt->bindValue(':payroll_id', $payrollId, PDO::PARAM_INT);
	$existingStmt->execute();
	$existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

	if (!$existing) {
		echo json_encode(['status' => 'error', 'message' => 'Payroll record not found.']);
		exit;
	}

	$data = [
		// Locked fields: keep existing values.
		'payroll_code'               => $existing['payroll_code'] ?? '',
		'top_employee'               => payroll_post('top_employee', $existing['top_employee'] ?? ''),
		'payroll_period'             => payroll_post('payroll_period', $existing['payroll_period'] ?? ''),
		'agency_lgu'                 => payroll_post('agency_lgu', $existing['agency_lgu'] ?? ''),
		'payroll_fund'               => payroll_post('payroll_fund', $existing['payroll_fund'] ?? ''),
		'office'                     => payroll_post('office', $existing['office'] ?? ''),
		'address'                    => payroll_post('address', $existing['address'] ?? ''),
		'responsibility_center'      => payroll_post('responsibility_center', $existing['responsibility_center'] ?? ''),
		'account_code'               => payroll_post('account_code', $existing['account_code'] ?? ''),
		'office_head_name'           => payroll_post('office_head_name', $existing['office_head_name'] ?? ''),
		'head_position'              => payroll_post('head_position', $existing['head_position'] ?? ''),
		'head_sign_date_time'        => payroll_post('head_sign_date_time', $existing['head_sign_date_time'] ?? ''),
		'accountant_name'            => payroll_post('accountant_name', $existing['accountant_name'] ?? ''),
		'accountant_position'        => payroll_post('accountant_position', $existing['accountant_position'] ?? ''),
		'accountant_sign_date_time'  => payroll_post('accountant_sign_date_time', $existing['accountant_sign_date_time'] ?? ''),
		'treasurer_name'             => payroll_post('treasurer_name', $existing['treasurer_name'] ?? ''),
		'treasurer_position'         => payroll_post('treasurer_position', $existing['treasurer_position'] ?? ''),
		'treasurer_sign_date_time'   => payroll_post('treasurer_sign_date_time', $existing['treasurer_sign_date_time'] ?? ''),
		'agency_head_name'           => payroll_post('agency_head_name', $existing['agency_head_name'] ?? ''),
		'agency_position'            => payroll_post('agency_position', $existing['agency_position'] ?? ''),
		'agency_sign_date_time'      => payroll_post('agency_sign_date_time', $existing['agency_sign_date_time'] ?? ''),
		'cashier_name'               => payroll_post('cashier_name', $existing['cashier_name'] ?? ''),
		'cashier_position'           => payroll_post('cashier_position', $existing['cashier_position'] ?? ''),
		'cashier_sign_date_time'     => payroll_post('cashier_sign_date_time', $existing['cashier_sign_date_time'] ?? ''),
		'total_monthly'              => payroll_nullable_number(payroll_post('total_monthly', $existing['total_monthly'] ?? '')),
		'total_month'                => payroll_nullable_number(payroll_post('total_month', $existing['total_month'] ?? '')),
		'total_gross'                => payroll_nullable_number(payroll_post('total_gross', $existing['total_gross'] ?? '')),
		'total_philhealth'           => payroll_nullable_number(payroll_post('total_philhealth', $existing['total_philhealth'] ?? '')),
		'total_pagibig'              => payroll_nullable_number(payroll_post('total_pagibig', $existing['total_pagibig'] ?? '')),
		'total_sss'                  => payroll_nullable_number(payroll_post('total_sss', $existing['total_sss'] ?? '')),
		'total_ec'                   => payroll_nullable_number(payroll_post('total_ec', $existing['total_ec'] ?? '')),
		'total_net'                  => payroll_nullable_number(payroll_post('total_net', $existing['total_net'] ?? '')),
		'date_created'               => payroll_post('date_created', $existing['date_created'] ?? ''),
	];

	if ($data['date_created'] === '') {
		$data['date_created'] = $existing['date_created'] ?? null;
	}

	$requiredFields = [
		'top_employee' => 'Employee',
		'payroll_period' => 'Period',
		'agency_lgu' => 'Agency / LGU',
		'payroll_fund' => 'Fund',
		'office_head_name' => 'Office Head Name',
		'head_position' => 'Office Head Position',
		'accountant_name' => 'Accountant Name',
		'accountant_position' => 'Accountant Position',
		'treasurer_name' => 'Treasurer Name',
		'treasurer_position' => 'Treasurer Position',
		'agency_head_name' => 'Agency Head Name',
		'agency_position' => 'Agency Head Position',
		'cashier_name' => 'Cashier Name',
		'cashier_position' => 'Cashier Position',
	];
	$missingFields = [];
	foreach ($requiredFields as $field => $label) {
		if (trim((string) ($data[$field] ?? '')) === '') {
			$missingFields[] = $label;
		}
	}
	if ($missingFields) {
		echo json_encode(['status' => 'error', 'message' => 'Please enter: ' . implode(', ', $missingFields) . '.']);
		exit;
	}
	if (!preg_match('/^[1-9][0-9]*$/', (string) ($data['total_month'] ?? ''))) {
		echo json_encode(['status' => 'error', 'message' => 'No. of Months must be a positive whole number.']);
		exit;
	}
	$data['total_month'] = (int) $data['total_month'];

	$updated = $payroll->update_payrollCRUD($payrollId, $data);
	if (!$updated) {
		echo json_encode(['status' => 'error', 'message' => 'Unable to update payroll record.']);
		exit;
	}

	$refreshStmt = $payroll->cnn->prepare('SELECT * FROM payroll_tbl WHERE payroll_id = :payroll_id LIMIT 1');
	$refreshStmt->bindValue(':payroll_id', $payrollId, PDO::PARAM_INT);
	$refreshStmt->execute();
	$record = $refreshStmt->fetch(PDO::FETCH_ASSOC);

	echo json_encode([
		'status' => 'success',
		'message' => 'Payroll updated successfully.',
		'record' => $record ?: null
	]);
} catch (Throwable $e) {
	error_log('Payroll update error: ' . $e->getMessage());
	echo json_encode(['status' => 'error', 'message' => 'Unable to update payroll record.']);
}

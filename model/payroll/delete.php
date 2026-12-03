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

try {
	$payroll = new payrollCRUD();
	$deleted = $payroll->Delete_payrollCRUD($payrollId);

	if (!$deleted) {
		echo json_encode(['status' => 'error', 'message' => 'Payroll record not found or already deleted.']);
		exit;
	}

	echo json_encode([
		'status' => 'success',
		'message' => 'Payroll deleted successfully.',
		'payroll_id' => $payrollId
	]);
} catch (Throwable $e) {
	error_log('Payroll delete error: ' . $e->getMessage());
	echo json_encode(['status' => 'error', 'message' => 'Unable to delete payroll record.']);
}
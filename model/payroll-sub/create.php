<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['d2s8wu_ustat'], $_SESSION['d2s8wu_verified'], $_SESSION['d2s8wu_xdel'], $_SESSION['d2s8wu_ulevel']) ||
	$_SESSION['d2s8wu_ustat'] != 1 || $_SESSION['d2s8wu_verified'] != 1 || $_SESSION['d2s8wu_xdel'] != 0 ||
	!in_array((int) $_SESSION['d2s8wu_ulevel'], [1, 2, 15, 16, 17], true)) {
	echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); exit;
}

require_once __DIR__ . '/index.php';
$value = static function ($key) { return isset($_POST[$key]) ? trim((string) $_POST[$key]) : ''; };
$required = ['payroll_code', 'employee_id', 'employee', 'position', 'profile_id'];
foreach ($required as $field) {
	if ($value($field) === '') { echo json_encode(['status' => 'error', 'message' => 'Missing required employee information.']); exit; }
}

$number = static function ($key) use ($value) {
	$raw = str_replace(',', '', $value($key));
	return $raw === '' ? 0 : (is_numeric($raw) ? (float) $raw : null);
};
$numericFields = ['monthly_salary' => 'rate_monthly', 'no_days' => 'no_days', 'no_presents' => 'no_presents', 'rate_per_day' => 'rate_per_day', 'rate_per_minute' => 'rate_per_minute', 'tardy_minute' => 'tardy_minute', 'tardy_amount' => 'tardy_amount', 'gross' => 'gross_total', 'philhealth_amount' => 'philhealth_amount', 'pagibig_amount' => 'pagibig_amount', 'sss_amount' => 'sss_amount', 'ec_amount' => 'ec_amount'];
$data = ['payroll_code' => $value('payroll_code'), 'emlpyee_id' => $value('employee_id'), 'profile_id' => $value('profile_id'), 'employee' => $value('employee'), 'position' => $value('position'), 'no_month' => 0, 'philhealth_no' => $value('philhealth'), 'pagibig_no' => $value('pagibig'), 'sss_no' => $value('sss'), 'ec_no' => $value('tin')];
foreach ($numericFields as $input => $column) { $data[$column] = $number($input); if ($data[$column] === null) { echo json_encode(['status' => 'error', 'message' => 'Invalid numeric value.']); exit; } }
if ($data['sss_amount'] > 0) $data['ec_amount'] = 10;

try {
	$model = new payrollSubCRUD();
	if (!$model->insert_payrollSubCRUD($data)) throw new RuntimeException('Unable to save employee payroll record.');
	// Persist the salary entered in the payroll form only after the payroll row is saved.
	// This supports employees with no salary yet and intentional payroll salary overrides.
	$model->getConnection();
	$salaryUpdate = $model->cnn->prepare('UPDATE employee_tbl SET salary_amount = :salary_amount WHERE emp_idcode = :employee_id AND xdel = 0');
	$salaryUpdate->execute([
		':salary_amount' => $data['rate_monthly'],
		':employee_id' => $data['emlpyee_id'],
	]);
	// Persist contribution amounts entered in the payroll form after the payroll row is saved.
	// Do not overwrite the configured quarterly PhilHealth amount during an off-quarter payroll.
	$philhealthSchedule = strtolower(trim($value('philhealth_schedule_type')));
	$quarterMonths = ['january', 'april', 'july', 'october'];
	$payrollPeriod = strtolower($value('payroll_period'));
	$skipPhilhealthUpdate = $philhealthSchedule === 'quarterly';
	if ($skipPhilhealthUpdate) {
		$skipPhilhealthUpdate = false;
		foreach ($quarterMonths as $month) {
			if (strpos($payrollPeriod, $month) !== false) { $skipPhilhealthUpdate = true; break; }
		}
		$skipPhilhealthUpdate = !$skipPhilhealthUpdate;
	}
	$contributionUpdates = [
		'pagibig' => $data['pagibig_amount'],
		'sss' => $data['sss_amount'],
	];
	if (!$skipPhilhealthUpdate) $contributionUpdates['philhealth'] = $data['philhealth_amount'];
	$contributionUpdate = $model->cnn->prepare('UPDATE id_type_person_tbl SET amount = :amount WHERE profileid = :profile_id AND emp_idcode = :employee_id AND LOWER(TRIM(idtype)) = :idtype');
	foreach ($contributionUpdates as $idType => $amount) {
		$contributionUpdate->execute([
			':amount' => $amount,
			':profile_id' => $data['profile_id'],
			':employee_id' => $data['emlpyee_id'],
			':idtype' => $idType === 'pagibig' ? 'pagibig' : $idType,
		]);
		if ($idType === 'pagibig') {
			$contributionUpdate->execute([
				':amount' => $amount,
				':profile_id' => $data['profile_id'],
				':employee_id' => $data['emlpyee_id'],
				':idtype' => 'pag-ibig',
			]);
		}
	}
	$totals = $model->syncPayrollTotals($data['payroll_code']);
	$recordStatement = $model->cnn->prepare('SELECT * FROM payroll_sub_tbl WHERE payroll_code=:payroll_code AND emlpyee_id=:emlpyee_id ORDER BY payroll_sub_id DESC LIMIT 1');
	$recordStatement->execute([':payroll_code' => $data['payroll_code'], ':emlpyee_id' => $data['emlpyee_id']]);
	$record = $recordStatement->fetch(PDO::FETCH_ASSOC) ?: null;
	echo json_encode(['status' => 'success', 'message' => 'Employee added to payroll.', 'totals' => $totals, 'record' => $record]);
	} catch (Throwable $e) {
	error_log('Payroll sub create error: ' . $e->getMessage());
	echo json_encode(['status' => 'error', 'message' => 'Unable to save employee payroll record: ' . $e->getMessage()]);
}

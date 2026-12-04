	<?php
		include_once "model/payroll/index.php";

		$payrollIdRaw = $_GET['id'] ?? null;
		$payrollId = (is_scalar($payrollIdRaw) && ctype_digit((string) $payrollIdRaw) && (int) $payrollIdRaw > 0)
			? (int) $payrollIdRaw
			: null;
		$payrollRecord = null;
		$payrollSubRecords = [];
		$payrollEmployees = [];
		$payrollPageError = '';

		if ($payrollId) {
			try {
				$payrollModel = new payrollCRUD();
				$payrollModel->getConnection();
				$payrollStatement = $payrollModel->cnn->prepare(
					'SELECT * FROM payroll_tbl WHERE payroll_id = :payroll_id LIMIT 1'
				);
				$payrollStatement->bindValue(':payroll_id', $payrollId, PDO::PARAM_INT);
				$payrollStatement->execute();
				$payrollRecord = $payrollStatement->fetch(PDO::FETCH_ASSOC) ?: null;
				if (!$payrollRecord) {
					$payrollPageError = 'The selected payroll record was not found.';
				} else {
					try {
						require_once "model/payroll-sub/index.php";
						$payrollSubModel = new payrollSubCRUD();
						$payrollSubRecords = $payrollSubModel->listByPayrollCode($payrollRecord['payroll_code'] ?? '');
						$payrollTotals = $payrollSubModel->syncPayrollTotals($payrollRecord['payroll_code'] ?? '');
						foreach (['total_monthly', 'total_gross', 'total_philhealth', 'total_pagibig', 'total_sss', 'total_ec', 'total_net'] as $totalField) {
							if (array_key_exists($totalField, $payrollTotals)) {
								$payrollRecord[$totalField] = $payrollTotals[$totalField];
							}
						}
					} catch (Throwable $exception) {
						error_log('Payroll employee list load error: ' . $exception->getMessage());
						$payrollPageError = 'Payroll loaded, but the employee list could not be loaded.';
					}
					try {
						require_once "model/employee/index.php";
						$employeeModel = new employeeAcct();
						$payrollEmployees = $employeeModel->fn_employeeToPayroll();
					} catch (Throwable $exception) {
						error_log('Payroll employee picker load error: ' . $exception->getMessage());
					}
				}
			} catch (Throwable $exception) {
				error_log('Payroll page load error: ' . $exception->getMessage());
				$payrollPageError = 'Unable to load the selected payroll record.';
			}
		} else {
			$payrollPageError = 'A valid Payroll ID is required.';
		}

		$payrollValue = static function ($key, $default = '—') use (&$payrollRecord) {
			$value = $payrollRecord[$key] ?? '';
			return $value === '' || $value === null ? $default : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
		};
		$payrollMoney = static function ($key) use (&$payrollRecord) {
			$value = $payrollRecord[$key] ?? null;
			return $value === null || $value === '' ? '₱ 0.00' : '₱ ' . number_format((float) $value, 2);
		};
		$payrollDate = static function ($value) {
			if (!$value || $value === '0000-00-00') return '—';
			$timestamp = strtotime((string) $value);
			return $timestamp ? date('M j, Y', $timestamp) : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
		};
	?>
	<div class="container-fluid">
		<div class="pt-3">
			<div class="card">
				<div class="card-header">
					<h5 class="card-title mb-0">Payroll <?php echo $payrollValue('payroll_code'); ?></h5>
					<small class="text-muted" id="payrollDetailModalSubtitle"><?php echo $payrollValue('payroll_period'); ?></small>
					<hr>
					<?php if ($payrollPageError): ?><div class="alert alert-danger mb-3"><?php echo htmlspecialchars($payrollPageError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
					<h6 class="fw-bold border-bottom pb-2 mb-3">Payroll Information</h6>

					<div class="row g-3 mb-4">
						<div class="col-sm-6">
							<small class="text-muted d-block">Payroll ID</small>
							<span id="detailPayrollId"><?php echo $payrollValue('payroll_id'); ?></span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Payroll Code</small>
							<span id="detailPayrollCode"><?php echo $payrollValue('payroll_code'); ?></span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Employee</small>
							<span id="detailEmployee"><?php echo $payrollValue('top_employee'); ?></span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Period</small>
							<span id="detailPayrollPeriod"><?php echo $payrollValue('payroll_period'); ?></span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Fund</small>
							<span id="detailPayrollFund"><?php echo $payrollValue('payroll_fund'); ?></span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Agency / LGU</small>
							<span id="detailAgencyLgu"><?php echo $payrollValue('agency_lgu'); ?></span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Date Created</small>
							<span id="detailDateCreated"><?php echo $payrollDate($payrollRecord['date_created'] ?? null); ?></span>
						</div>
					</div>
				</div>
				<div class="card-body">
					<!-- List of Employee in the Payroll -->
					<div class="d-flex justify-content-end mb-3">
						<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#payrollAddEmployeeModal">
							<i class="fas fa-user-plus me-1"></i>Add Employee
						</button>
					</div>
					<div class="table-responsive">
						<table id="listRecView" class="table table-dark table-striped table-hover">
							<thead id="remSortH">
								<tr>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th></th>
									<th></th>
									<th></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
									<th class="remove-dropdown"></th>
								</tr>
							</thead>

							<thead id="theadtitle">
								<tr>
									<th>No.</th>
									<th class="sticky-col">Employee</th>
									<th>Position</th>
									<th>Monthly Salary</th>
									<th>#Days</th>
									<th>Days Present</th>
									<th>Per day</th>
									<th>Per Minute</th>
									<th>Tardy Minute</th>
									<th>Tardy Amount</th>
									<th>Gross</th>
									<th>PhilHealth</th>
									<th>Pag-Ibig</th>
									<th>SSS</th>
									<th>EC</th>
									<th>NET Amount</th>
									<th>PhilHealth No.</th>
									<th>Pag-Ibig No.</th>
									<th>SSS No.</th>
									<th>Action</th>
								</tr>
							</thead>

							<tbody>
								<?php foreach ($payrollSubRecords as $index => $employeePayroll): ?>
									<?php
										$subEscape = static function ($value) {
											return htmlspecialchars((string) ($value ?? '—'), ENT_QUOTES, 'UTF-8');
										};
										$subMoney = static function ($value) {
											return '₱ ' . number_format((float) ($value ?? 0), 2);
										};
										$subNet = (float) ($employeePayroll['gross_total'] ?? 0)
											- (float) ($employeePayroll['philhealth_amount'] ?? 0)
											- (float) ($employeePayroll['pagibig_amount'] ?? 0)
											- (float) ($employeePayroll['sss_amount'] ?? 0)
											- (float) ($employeePayroll['ec_amount'] ?? 0);
										$employeePayroll['net_amount'] = $subNet;
										$employeePayroll['payroll_code'] = $payrollRecord['payroll_code'] ?? '';
										$subJson = htmlspecialchars(json_encode($employeePayroll, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
									?>
									<tr>
										<td><?php echo $index + 1; ?></td>
										<td class="sticky-col"><?php echo $subEscape($employeePayroll['employee'] ?? ''); ?></td>
										<td><?php echo $subEscape($employeePayroll['position'] ?? ''); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['rate_monthly'] ?? 0); ?></td>
										<td><?php echo $subEscape($employeePayroll['no_days'] ?? 0); ?></td>
										<td><?php echo $subEscape($employeePayroll['no_presents'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['rate_per_day'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['rate_per_minute'] ?? 0); ?></td>
										<td><?php echo $subEscape($employeePayroll['tardy_minute'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['tardy_amount'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['gross_total'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['philhealth_amount'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['pagibig_amount'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['sss_amount'] ?? 0); ?></td>
										<td class="text-end text-nowrap"><?php echo $subMoney($employeePayroll['ec_amount'] ?? 0); ?></td>
										<td class="text-end text-nowrap fw-semibold"><?php echo $subMoney($subNet); ?></td>
										<td><?php echo $subEscape($employeePayroll['philhealth_no'] ?? ''); ?></td>
										<td><?php echo $subEscape($employeePayroll['pagibig_no'] ?? ''); ?></td>
										<td><?php echo $subEscape($employeePayroll['sss_no'] ?? ''); ?></td>
										<td class="text-nowrap">
											<div class="d-flex gap-1 justify-content-center">
														<button type="button" class="btn btn-sm btn-outline-primary" onclick="editPayrollEmployee(this)" data-payroll="<?php echo $subJson; ?>">
													<i class="fas fa-edit me-1"></i>Edit
												</button>
														<button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePayrollEmployee(this)" data-payroll-id="<?php echo (int)($employeePayroll['payroll_sub_id'] ?? 0); ?>" data-payroll-code="<?php echo $subEscape($payrollRecord['payroll_code'] ?? ''); ?>">
													<i class="fas fa-trash me-1"></i>Delete
												</button>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>

							<tfoot>
								<tr>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td></td>
									<td></td>
									<td></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
									<td class="remove-dropdown"></td>
								</tr>
							</tfoot>
						</table>
					</div>
				</div>
				<div class="card-footer">
					<h6 class="fw-bold border-bottom pb-2 mb-3">Totals</h6>
					<div class="row g-3 mb-4">
						<div class="col-sm-4">
							<small class="text-muted d-block">Monthly Total</small>
							<span id="detailTotalMonthly"><?php echo $payrollMoney('total_monthly'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">No. of Months</small>
							<span id="detailTotalMonth"><?php echo $payrollValue('total_month'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">Gross</small>
							<span id="detailTotalGross"><?php echo $payrollMoney('total_gross'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">PhilHealth</small>
							<span id="detailTotalPhilhealth"><?php echo $payrollMoney('total_philhealth'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">Pag-IBIG</small>
							<span id="detailTotalPagibig"><?php echo $payrollMoney('total_pagibig'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">SSS</small>
							<span id="detailTotalSss"><?php echo $payrollMoney('total_sss'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">EC</small>
							<span id="detailTotalEc"><?php echo $payrollMoney('total_ec'); ?></span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">Net</small>
							<span id="detailTotalNet" class="fw-bold"><?php echo $payrollMoney('total_net'); ?></span>
						</div>
					</div>
					<h6 class="fw-bold border-bottom pb-2 mb-3">Signatories</h6>
					<div class="table-responsive">
						<table class="table table-sm table-bordered mb-0">
							<thead class="table-light">
								<tr>
									<th>Role</th>
									<th>Name</th>
									<th>Position</th>
									<th>Signed At</th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<td>Office Head</td>
									<td id="detailOfficeHeadName"><?php echo $payrollValue('office_head_name'); ?></td>
									<td id="detailOfficeHeadPosition"><?php echo $payrollValue('head_position'); ?></td>
									<td id="detailOfficeHeadSignedAt"><?php echo $payrollValue('head_sign_date_time'); ?></td>
								</tr>
								<tr>
									<td>Accountant</td>
									<td id="detailAccountantName"><?php echo $payrollValue('accountant_name'); ?></td>
									<td id="detailAccountantPosition"><?php echo $payrollValue('accountant_position'); ?></td>
									<td id="detailAccountantSignedAt"><?php echo $payrollValue('accountant_sign_date_time'); ?></td>
								</tr>
								<tr>
									<td>Treasurer</td>
									<td id="detailTreasurerName"><?php echo $payrollValue('treasurer_name'); ?></td>
									<td id="detailTreasurerPosition"><?php echo $payrollValue('treasurer_position'); ?></td>
									<td id="detailTreasurerSignedAt"><?php echo $payrollValue('treasurer_sign_date_time'); ?></td>
								</tr>
								<tr>
									<td>Agency Head</td>
									<td id="detailAgencyHeadName"><?php echo $payrollValue('agency_head_name'); ?></td>
									<td id="detailAgencyHeadPosition"><?php echo $payrollValue('agency_position'); ?></td>
									<td id="detailAgencyHeadSignedAt"><?php echo $payrollValue('agency_sign_date_time'); ?></td>
								</tr>
								<tr>
									<td>Cashier</td>
									<td id="detailCashierName"><?php echo $payrollValue('cashier_name'); ?></td>
									<td id="detailCashierPosition"><?php echo $payrollValue('cashier_position'); ?></td>
									<td id="detailCashierSignedAt"><?php echo $payrollValue('cashier_sign_date_time'); ?></td>
								</tr>
							</tbody>
						</table>
					</div>
					<hr>

					<div class="d-flex justify-content-end mb-3">
						<a href="#" type="button" class="btn btn-primary" onclick="printPayrollPreview(event)">
							<i class="fas fa-print"></i> Print Preview
						</a>
						<a href="#" type="button" class="btn btn-secondary ms-2" onclick="printObligationPreviewFromButton(event)">
							<i class="fas fa-file-invoice"></i> OBR
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="modal fade text-dark" id="payrollEditEmployeeModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><form id="payrollEditEmployeeForm"><div class="modal-header"><h5 class="modal-title">Edit Payroll Employee</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div id="payrollEditSubAlert"></div><input type="hidden" name="payroll_sub_id" id="edit_sub_id"><input type="hidden" name="payroll_code" id="edit_sub_code"><div class="row g-3 mb-3"><?php foreach ([['employee_id','Employee ID'],['profile_id','Profile ID'],['employee','Employee Name'],['position','Designation'],['philhealth','PhilHealth'],['pagibig','Pag-Ibig'],['sss','SSS'],['tin','TIN']] as $field): ?><div class="col-md-3"><label class="form-label"><?php echo $field[1]; ?></label><input type="text" class="form-control" name="<?php echo $field[0]; ?>" id="edit_sub_<?php echo $field[0]; ?>" <?php echo in_array($field[0], ['employee_id','profile_id'], true) ? 'readonly' : ''; ?> <?php echo in_array($field[0], ['employee','position'], true) ? 'required' : ''; ?>></div><?php endforeach; ?></div><div class="row g-3"><?php foreach ([['monthly_salary','Monthly Salary'],['no_days','#Days'],['no_presents','Days Present'],['rate_per_day','Rate Per Day'],['rate_per_minute','Rate Per Minute'],['tardy_minute','Tardy Minute'],['tardy_amount','Tardy Amount'],['gross','Gross'],['philhealth_amount','PhilHealth Amount'],['pagibig_amount','Pag-Ibig Amount'],['sss_amount','SSS Amount'],['ec_amount','EC Amount'],['net_amount','NET Amount']] as $field): ?><div class="col-md-3"><label class="form-label"><?php echo $field[1]; ?></label><input type="number" step="0.000001" class="form-control edit-sub-calc" name="<?php echo $field[0]; ?>" id="edit_sub_<?php echo $field[0]; ?>" <?php echo in_array($field[0], ['rate_per_day','rate_per_minute','tardy_amount','gross','net_amount'], true) ? 'readonly' : ''; ?>></div><?php endforeach; ?></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Changes</button></div></form></div></div></div>

	<div class="modal fade text-dark" id="payrollAddEmployeeModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-fullscreen-lg-down modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header"><h5 class="modal-title">Add Employee to Payroll</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
				<div class="modal-body">
					<div id="payrollSubAlert"></div>
					<div class="table-responsive mb-4">
						<table id="payrollEmployeePickerTable" class="table table-striped table-hover table-sm align-middle w-100">
							<thead><tr><th>Employee ID</th><th>Employee Name</th><th>Designation</th><th>Profile ID</th><th>Salary Amount</th><th>PhilHealth</th><th>Pag-Ibig</th><th>SSS</th><th>TIN</th><th>Action</th></tr></thead>
							<tbody>
							<?php foreach ($payrollEmployees as $employee): ?>
								<?php $employeeJson = htmlspecialchars(json_encode($employee, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
								<tr><td><?php echo htmlspecialchars((string) ($employee['employee_id'] ?? '')); ?></td><td><?php echo htmlspecialchars((string) ($employee['employee_full_name'] ?? '')); ?></td><td><?php echo htmlspecialchars((string) ($employee['designation'] ?? '')); ?></td><td><?php echo htmlspecialchars((string) ($employee['profile_id'] ?? '')); ?></td><td><?php echo number_format((float) ($employee['salary_amount'] ?? 0), 2); ?></td><td><?php echo htmlspecialchars((string) ($employee['philhealth'] ?? '')); ?></td><td><?php echo htmlspecialchars((string) ($employee['pagibig'] ?? '')); ?></td><td><?php echo htmlspecialchars((string) ($employee['sss'] ?? '')); ?></td><td><?php echo htmlspecialchars((string) ($employee['tin'] ?? '')); ?></td><td><button type="button" class="btn btn-sm btn-primary select-payroll-employee" data-employee="<?php echo $employeeJson; ?>">Select</button></td></tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<form id="payrollSubForm">
						<input type="hidden" name="payroll_code" value="<?php echo $payrollValue('payroll_code', ''); ?>">
						<input type="hidden" name="payroll_period" value="<?php echo $payrollValue('payroll_period', ''); ?>">
						<input type="hidden" name="philhealth_schedule_type" id="sub_philhealth_schedule_type">
						<div class="row g-3 mb-3">
							<?php foreach ([['employee_id','Employee ID'],['employee','Employee Name'],['position','Designation'],['profile_id','Profile ID'],['philhealth','PhilHealth'],['pagibig','Pag-Ibig'],['sss','SSS'],['tin','TIN']] as $field): ?><div class="col-md-3"><label class="form-label"><?php echo $field[1]; ?></label><input type="text" class="form-control" name="<?php echo $field[0]; ?>" id="sub_<?php echo $field[0]; ?>" readonly></div><?php endforeach; ?>
						</div>
						<div class="row g-3">
							<div class="col-md-3"><label class="form-label">Monthly Salary</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="monthly_salary" id="sub_monthly_salary" required></div>
							<div class="col-md-2"><label class="form-label">#Days</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="no_days" id="sub_no_days" required></div>
							<div class="col-md-2"><label class="form-label">Days Present</label><input type="number" min="0" step="1" class="form-control calc-input" name="no_presents" id="sub_no_presents" required></div>
							<div class="col-md-3"><label class="form-label">Rate Per Day</label><input type="number" step="0.0001" class="form-control" name="rate_per_day" id="sub_rate_per_day" readonly></div>
							<div class="col-md-3"><label class="form-label">Rate Per Minute</label><input type="number" step="0.000001" class="form-control" name="rate_per_minute" id="sub_rate_per_minute" readonly></div>
							<div class="col-md-2"><label class="form-label">Tardy Minute</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="tardy_minute" id="sub_tardy_minute"></div>
							<div class="col-md-3"><label class="form-label">Tardy Amount</label><input type="number" step="0.01" class="form-control" name="tardy_amount" id="sub_tardy_amount" readonly></div>
							<div class="col-md-3"><label class="form-label">Gross</label><input type="number" step="0.01" class="form-control" name="gross" id="sub_gross" readonly></div>
							<div class="col-md-3"><label class="form-label">PhilHealth Amount</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="philhealth_amount" id="sub_philhealth_amount"></div>
							<div class="col-md-3"><label class="form-label">Pag-Ibig Amount</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="pagibig_amount" id="sub_pagibig_amount"></div>
							<div class="col-md-3"><label class="form-label">SSS Amount</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="sss_amount" id="sub_sss_amount"></div>
							<div class="col-md-3"><label class="form-label">EC Amount</label><input type="number" min="0" step="0.01" class="form-control calc-input" name="ec_amount" id="sub_ec_amount"></div>
							<div class="col-md-3"><label class="form-label">NET Amount</label><input type="number" step="0.01" class="form-control" name="net_amount" id="sub_net_amount" readonly></div>
						</div>
						<div class="d-flex justify-content-end mt-4"><button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i>Save Employee</button></div>
					</form>
				</div>
			</div>
		</div>
	</div>

	<script>
		const payrollPrintData = <?php echo json_encode(['main' => $payrollRecord ?: [], 'employees' => $payrollSubRecords], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE); ?>;
		const payrollPeriodText = <?php echo json_encode((string) ($payrollRecord['payroll_period'] ?? ''), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
		function philhealthAmountForPayroll(employee) {
			const schedule = String(employee.philhealth_schedule_type || '').trim().toLowerCase();
			if (schedule === 'quarterly' && !/(january|april|july|october)/i.test(payrollPeriodText)) return 0;
			return Number(employee.philhealth_amount || 0);
		}
		function printPayrollPreview(event) {
			event.preventDefault();
			const main = payrollPrintData.main || {};
			let employees = payrollPrintData.employees || [];
			if ($.fn.dataTable.isDataTable('#listRecView')) {
				const table = $('#listRecView').DataTable();
				const numeric = value => Number(String(value ?? '').replace(/[^0-9.-]/g, '')) || 0;
				employees = table.rows({ search: 'applied', order: 'current', page: 'current' }).nodes().toArray().map(function (row) {
					const cells = $(row).children('td');
					return {
						employee: cells.eq(1).text().trim(), position: cells.eq(2).text().trim(), rate_monthly: numeric(cells.eq(3).text()), no_days: numeric(cells.eq(4).text()),
						no_presents: numeric(cells.eq(5).text()), rate_per_day: numeric(cells.eq(6).text()), rate_per_minute: numeric(cells.eq(7).text()), tardy_minute: numeric(cells.eq(8).text()), tardy_amount: numeric(cells.eq(9).text()),
						gross_total: numeric(cells.eq(10).text()), philhealth_amount: numeric(cells.eq(11).text()), pagibig_amount: numeric(cells.eq(12).text()), sss_amount: numeric(cells.eq(13).text()), ec_amount: numeric(cells.eq(14).text()),
						philhealth_no: cells.eq(16).text().trim(), pagibig_no: cells.eq(17).text().trim(), sss_no: cells.eq(18).text().trim()
					};
				});
			}
			const printTotals = employees.reduce(function (totals, row) {
				totals.total_monthly += Number(row.rate_monthly || 0); totals.total_gross += Number(row.gross_total || 0); totals.total_philhealth += Number(row.philhealth_amount || 0);
				totals.total_pagibig += Number(row.pagibig_amount || 0); totals.total_sss += Number(row.sss_amount || 0); totals.total_ec += Number(row.ec_amount || 0); return totals;
			}, {total_monthly: 0, total_gross: 0, total_philhealth: 0, total_pagibig: 0, total_sss: 0, total_ec: 0});
			printTotals.total_net = printTotals.total_gross - printTotals.total_philhealth - printTotals.total_pagibig - printTotals.total_sss - printTotals.total_ec;
			const esc = value => String(value ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
			const upper = value => String(value ?? '').toUpperCase();
			const money = value => Number(value || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
			const net = row => Number(row.gross_total || 0) - Number(row.philhealth_amount || 0) - Number(row.pagibig_amount || 0) - Number(row.sss_amount || 0) - Number(row.ec_amount || 0);
			const rows = employees.map((row, index) => '<tr><td>'+(index+1)+'</td><td>'+esc(upper(row.employee))+'</td><td>'+esc(upper(row.position))+'</td><td>'+money(row.rate_monthly)+'</td><td>'+esc(row.no_days)+'</td><td>'+esc(row.no_presents || '')+'</td><td>'+money(row.rate_per_day)+'</td><td>'+money(row.rate_per_minute)+'</td><td>'+esc(row.tardy_minute)+'</td><td>'+money(row.tardy_amount)+'</td><td>'+money(row.gross_total)+'</td><td>'+money(row.philhealth_amount)+'</td><td>'+money(row.pagibig_amount)+'</td><td>'+money(row.sss_amount)+'</td><td>'+money(row.ec_amount)+'</td><td>'+money(net(row))+'</td><td>'+esc(row.pagibig_no)+'</td><td>'+esc(row.sss_no)+'</td><td>'+esc(row.philhealth_no)+'</td></tr>').join('');
			const w = window.open('', '_blank'); if (!w) { alert('Please allow pop-ups to open Print Preview.'); return; }
			const logoUrl = <?php echo json_encode(($domainhome ?? '') . '/assets/media/favicon.png'); ?>;
			const subtotal = '<tr class="subtotal"><td colspan="3" style="text-align:right">Sub-Total:</td><td>'+money(printTotals.total_monthly)+'</td><td colspan="6"></td><td>'+money(printTotals.total_gross)+'</td><td>'+money(printTotals.total_philhealth)+'</td><td>'+money(printTotals.total_pagibig)+'</td><td>'+money(printTotals.total_sss)+'</td><td>'+money(printTotals.total_ec)+'</td><td>'+money(printTotals.total_net)+'</td><td colspan="3"></td></tr>';
			w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Payroll '+esc(main.payroll_code)+'</title><style>@page{size:landscape;margin:10mm}*{box-sizing:border-box}body{font-family:Arial,sans-serif;font-size:9px;color:#111;margin:0}.header{text-align:center;border-bottom:3px solid #111;padding-bottom:5px;position:relative;min-height:55px}.header-logo{position:absolute;left:18%;top:0;width:48px;height:48px;object-fit:contain}.header h1{font-size:14px;margin:0}.header p{margin:2px 0}.title{text-align:center;font-weight:bold;font-size:13px;margin:7px 0 1px}.meta{margin:5px 0}.meta strong{margin-right:35px}.ack{font-size:9px;margin:5px 0}table{width:100%;border-collapse:collapse;table-layout:auto}th,td{border:1px solid #111;padding:3px 2px;text-align:center;vertical-align:middle;overflow:visible;white-space:nowrap}th{font-weight:bold;background:#f3f3f3}td:nth-child(2),td:nth-child(3){text-align:left;white-space:normal;overflow-wrap:anywhere}th:nth-child(2){width:13%}th:nth-child(3){width:9%}.subtotal td{font-weight:bold}.signatures{display:flex;justify-content:space-between;margin-top:20px;gap:18px}.signature{width:19%;min-height:70px}.signature .line{border-top:1px solid #111;margin-top:35px;padding-top:4px;font-weight:bold}.signature small{display:block;margin-top:3px}.nothing{text-align:center;font-style:italic}</style></head><body><div class="header"><img class="header-logo" src="'+esc(logoUrl)+'" alt="Province logo"><p>Republic of the Philippines</p><h1>PROVINCE OF ZAMBOANGA SIBUGAY</h1><p>PAYROLL</p></div><div class="title">SALARY OF CONTRACT OF SERVICES</div><div class="title" style="font-size:10px;font-weight:normal">For the period '+esc(main.payroll_period)+'</div><div class="meta">Agency / LGU: <strong>'+esc(main.agency_lgu)+'</strong> Fund: <strong>'+esc(main.payroll_fund)+'</strong></div><div class="ack">We acknowledge receipt of cash shown opposite our name as full compensation for services rendered for the period covered.</div><table><thead><tr><th>No.</th><th>EMPLOYEE NAME</th><th>DESIGNATION</th><th>Monthly Salary</th><th>No. of Days</th><th>Days Present</th><th>Per day</th><th>Per Minute</th><th>Tardy / U.time<br>(Minutes)</th><th>Tardy / U.time<br>Amount</th><th>Gross<br>Total</th><th>PhilHealth</th><th>Pag-Ibig</th><th>SSS</th><th>EC</th><th>Net<br>Amt.</th><th>Pag-Ibig</th><th>SSS</th><th>PhilHealth</th></tr></thead><tbody>'+ (rows || '<tr><td colspan="19" class="nothing">*** Nothing follows ***</td></tr>') +'</tbody><tfoot>'+subtotal+'</tfoot></table><div class="signatures"><div class="signature">CERTIFIED services have been duly rendered as stated.<div class="line">'+esc(main.office_head_name)+'</div><small>'+esc(main.head_position)+'</small><small>Date: __________</small></div><div class="signature">CERTIFIED as to completeness of supporting documents.<div class="line">'+esc(main.accountant_name)+'</div><small>'+esc(main.accountant_position)+'</small><small>Date: __________</small></div><div class="signature">THIS IS TO CERTIFY that funds is available to defray the aforesaid obligation<div class="line">'+esc(main.treasurer_name)+'</div><small>'+esc(main.treasurer_position)+'</small><small>Date: __________</small></div><div class="signature">APPROVED BY:<div class="line">'+esc(main.agency_head_name)+'</div><small>'+esc(main.agency_position)+'</small><small>Date: __________</small></div><div class="signature">Certified each employee has been fully paid<div class="line">'+esc(main.cashier_name)+'</div><small>'+esc(main.cashier_position)+'</small><small>Date: __________</small></div></div><script>window.onload=function(){window.print();};<\/script></body></html>');
			w.document.close();
		}
		function printObligationPreviewFromButton(event) {
			event.preventDefault();
			const logoUrl = <?php echo json_encode(($domainhome ?? '') . '/assets/media/favicon.png'); ?>;
			printObligationPreview(payrollPrintData.main || {}, logoUrl);
		}
		function printObligationPreview(main, logoUrl) {
			const esc = value => String(value ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
			const amount = Number(main.total_gross || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
			const w = window.open('', '_blank'); if (!w) return;
			w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Obligation Request '+esc(main.payroll_code)+'</title><style>@page{size:portrait;margin:12mm}*{box-sizing:border-box}body{font-family:Arial,sans-serif;font-size:11px;color:#111;margin:0}.obr{border:2px solid #111}.header{height:125px;border-bottom:2px solid #111;position:relative;text-align:center;padding:18px 5px 5px}.logo{position:absolute;left:20px;top:17px;width:82px;height:82px;object-fit:contain}.header p{margin:2px 0}.header .republic{font-family:Georgia,serif;font-style:italic;font-size:16px}.header h1{font-size:17px;margin:5px 0}.header .address{font-size:13px}.title-row{display:grid;grid-template-columns:60% 40%;height:76px;border-bottom:2px solid #111}.title{font-size:25px;font-weight:bold;display:flex;align-items:center;justify-content:center;border-right:2px solid #111}.no-date div{height:38px;padding:7px;border-bottom:1px solid #111}.no-date div:last-child{border-bottom:0}.line{display:grid;grid-template-columns:120px 1fr;border-bottom:1px solid #111;min-height:29px}.line label{padding:5px;border-right:1px solid #111}.line strong{padding:5px}.columns{display:grid;grid-template-columns:120px 1fr 100px 125px 150px;border-bottom:2px solid #111}.columns>div{border-right:1px solid #111;padding:6px;text-align:center;font-weight:bold}.columns>div:last-child{border-right:0}.detail{display:grid;grid-template-columns:120px 1fr 100px 125px 150px;min-height:410px;border-bottom:2px solid #111}.detail>div{border-right:1px solid #111;padding:12px 8px}.detail>div:last-child{border-right:0;position:relative}.amount-bottom{position:absolute;bottom:10px;left:8px;right:8px;text-align:right;font-weight:bold;border-top:1px solid #111;padding-top:5px}.particulars{line-height:1.45}.certs{display:grid;grid-template-columns:1fr 1fr}.cert{min-height:245px;border-right:1px solid #111}.cert:last-child{border-right:0}.cert h3{font-size:15px;margin:0;padding:7px;border-bottom:1px solid #111}.cert p{margin:12px 12px;line-height:1.5;text-align:center}.sign{margin-top:55px;padding:0 10px}.sign div{margin:14px 0;border-bottom:1px solid #111;min-height:20px}.sign label{display:inline-block;width:85px}.sign strong{display:inline-block;text-align:center;width:calc(100% - 90px)}</style></head><body><div class="obr"><div class="header"><img class="logo" src="'+esc(logoUrl)+'" alt="Province logo"><p class="republic">Republic of the Philippines</p><p>Region IX</p><h1>PROVINCE OF ZAMBOANGA SIBUGAY</h1><p class="address">Capitol Site, Ipil Heights, Ipil, Zamboanga Sibugay</p></div><div class="title-row"><div class="title">OBLIGATION REQUEST</div><div class="no-date"><div>No.</div><div>Date: '+esc(main.date_created || '')+'</div></div></div><div class="line"><label>Payee/Office</label><strong>'+esc(main.top_employee)+'</strong></div><div class="line"><label>Office :</label><strong>'+esc(main.office)+'</strong></div><div class="line"><label>Address :</label><strong>'+esc(main.address)+'</strong></div><div class="columns"><div>Responsibility<br>Center</div><div>Particulars</div><div>F.P.P.</div><div>Account<br>Code</div><div>Amount</div></div><div class="detail"><div style="text-align:center">'+esc(main.responsibility_center)+'</div><div class="particulars">To payment of Contract of Services for the month of '+esc(main.payroll_period)+'. As per supporting papers hereto attached in the amount of...</div><div></div><div style="text-align:center">'+esc(main.account_code)+'</div><div style="text-align:right;font-weight:bold">'+amount+'<div class="amount-bottom">'+amount+'</div></div></div><div class="certs"><div class="cert"><h3>A. Certified</h3><p>Charges to appropriation/allotment necessary,<br>lawful and under my direct supervision<br>Supporting documents valid, proper and legal</p><div class="sign"><div><label>Signature:</label></div><div><label>Printed Name:</label><strong>'+esc(main.agency_head_name)+'</strong></div><div><label>Position:</label><strong>'+esc(main.agency_position)+'</strong></div><div><label>Date:</label></div></div></div><div class="cert"><h3>B. Certified</h3><p>Existence of available appropriation</p><div class="sign"><div><label>Signature:</label></div><div><label>Printed Name:</label><strong>ROSANA T. PALALON</strong></div><div><label>Position:</label><strong>Provincial Budget Officer</strong></div><div><label>Date:</label></div></div></div></div></div><script>window.onload=function(){window.print();};<\/script></body></html>');
			w.document.close();
		}
		$(function () {
			const payrollEmployeeTable = $('#listRecView').DataTable({
				searching: true,
				paging: true,
				pageLength: 10,
				lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, 'All']],
				order: [],
				language: { emptyTable: 'No employees added to this payroll.', zeroRecords: 'No matching employees found.' }
			});
			const picker = $('#payrollEmployeePickerTable').DataTable({ searching: true, pageLength: 10, order: [[1, 'asc']] });
			function applyPayrollTotals(totals) {
				if (!totals) return;
				['total_monthly','total_gross','total_philhealth','total_pagibig','total_sss','total_ec','total_net'].forEach(function (key) {
					const target = document.getElementById('detail' + key.replace(/(^|_)([a-z])/g, function (_, __, c) { return c.toUpperCase(); }));
					if (target) target.textContent = '₱ ' + Number(totals[key] || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
				});
			}
			function payrollTableEscape(value) { return String(value ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
			function appendPayrollEmployeeRow(record) {
				if (!record || !$.fn.dataTable.isDataTable('#listRecView')) return;
				const table = $('#listRecView').DataTable();
				const money = value => '₱ ' + Number(value || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
				const net = Number(record.gross_total || 0) - Number(record.philhealth_amount || 0) - Number(record.pagibig_amount || 0) - Number(record.sss_amount || 0) - Number(record.ec_amount || 0);
				const json = payrollTableEscape(JSON.stringify(record));
				table.row.add([
				table.rows().count() + 1, payrollTableEscape(record.employee), payrollTableEscape(record.position), money(record.rate_monthly), payrollTableEscape(record.no_days), payrollTableEscape(record.no_presents), money(record.rate_per_day), money(record.rate_per_minute), payrollTableEscape(record.tardy_minute), money(record.tardy_amount), money(record.gross_total), money(record.philhealth_amount), money(record.pagibig_amount), money(record.sss_amount), money(record.ec_amount), money(net), payrollTableEscape(record.philhealth_no), payrollTableEscape(record.pagibig_no), payrollTableEscape(record.sss_no), '<button type="button" class="btn btn-sm btn-outline-primary" onclick="editPayrollEmployee(this)" data-payroll="' + json + '"><i class="fas fa-edit"></i></button> <button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePayrollEmployee(this)" data-payroll-id="' + payrollTableEscape(record.payroll_sub_id) + '" data-payroll-code="' + payrollTableEscape(record.payroll_code) + '"><i class="fas fa-trash"></i></button>'
				]).draw(false);
			}
			window.editPayrollEmployee = function (button) {
				const data = JSON.parse(button.dataset.payroll || '{}');
				const selectedValues = { id: data.payroll_sub_id, code: data.payroll_code, employee_id: data.emlpyee_id, profile_id: data.profile_id, employee: data.employee, position: data.position, philhealth: data.philhealth_no, pagibig: data.pagibig_no, sss: data.sss_no, tin: data.ec_no, monthly_salary: data.rate_monthly, no_days: data.no_days, no_presents: data.no_presents, rate_per_day: data.rate_per_day, rate_per_minute: data.rate_per_minute, tardy_minute: data.tardy_minute, tardy_amount: data.tardy_amount, gross: data.gross_total, philhealth_amount: data.philhealth_amount, pagibig_amount: data.pagibig_amount, sss_amount: data.sss_amount, ec_amount: data.ec_amount, net_amount: data.net_amount };
				Object.keys(selectedValues).forEach(function (key) { const input = document.getElementById('edit_sub_' + key); if (input) input.value = selectedValues[key] ?? ''; });
				document.getElementById('edit_sub_id').value = data.payroll_sub_id || '';
				document.getElementById('edit_sub_code').value = data.payroll_code || '';
				bootstrap.Modal.getOrCreateInstance(document.getElementById('payrollEditEmployeeModal')).show();
			};
			window.deletePayrollEmployee = async function (button) {
				if (!confirm('Delete this employee from the payroll? This action cannot be undone.')) return;
				const body = new URLSearchParams({ payroll_sub_id: button.dataset.payrollId || '', payroll_code: button.dataset.payrollCode || '' });
				const response = await fetch('model/payroll-sub/delete.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: body });
				const result = await response.json(); if (result.status === 'success') { applyPayrollTotals(result.totals); button.closest('tr').remove(); } else alert(result.message || 'Unable to delete employee.');
			};
			$('.edit-sub-calc').on('input', function () { const s=parseFloat($('#edit_sub_monthly_salary').val())||0,d=parseFloat($('#edit_sub_no_days').val())||0,t=parseFloat($('#edit_sub_tardy_minute').val())||0,pd=d?s/d:0,pm=pd/8/60,ta=pm*t; $('#edit_sub_rate_per_day').val(pd.toFixed(4));$('#edit_sub_rate_per_minute').val(pm.toFixed(6));$('#edit_sub_tardy_amount').val(ta.toFixed(2));$('#edit_sub_gross').val((s-ta).toFixed(2));const ded=['philhealth_amount','pagibig_amount','sss_amount','ec_amount'].reduce((a,k)=>a+(parseFloat($('#edit_sub_'+k).val())||0),0);$('#edit_sub_net_amount').val((s-ded).toFixed(2)); });
			$('#payrollEditEmployeeForm').on('submit', async function (event) { event.preventDefault(); if (!this.checkValidity()) { this.reportValidity(); return; } const response=await fetch('model/payroll-sub/update.php',{method:'POST',body:new FormData(this)}); const result=await response.json(); if(result.status==='success') { applyPayrollTotals(result.totals); bootstrap.Modal.getInstance(document.getElementById('payrollEditEmployeeModal')).hide(); } else $('#payrollEditSubAlert').html('<div class="alert alert-danger">'+result.message+'</div>'); });
			$('#payrollEmployeePickerTable tbody').on('click', '.select-payroll-employee', function () {
				const employee = JSON.parse(this.dataset.employee || '{}');
				const selectedValues = {
					employee_id: employee.employee_id,
					employee: employee.employee_full_name,
					position: employee.designation,
					profile_id: employee.profile_id,
								monthly_salary: employee.salary_amount,
					philhealth: employee.philhealth,
								philhealth_amount: philhealthAmountForPayroll(employee),
									philhealth_schedule_type: employee.philhealth_schedule_type,
					pagibig: employee.pagibig,
									pagibig_amount: employee.pagibig_amount,
					sss: employee.sss,
									sss_amount: employee.sss_amount,
					tin: employee.tin
				};
				Object.keys(selectedValues).forEach(function (key) {
					const input = document.getElementById('sub_' + key);
					if (input) input.value = selectedValues[key] ?? '';
				});
				$('#sub_sss_amount').trigger('input');
				$('#payrollSubAlert').html('<div class="alert alert-info py-2">Employee selected. Complete the payroll details below.</div>');
			});
			$('.calc-input').on('input', function () {
				const salary = parseFloat($('#sub_monthly_salary').val()) || 0, days = parseFloat($('#sub_no_days').val()) || 0, tardy = parseFloat($('#sub_tardy_minute').val()) || 0;
				const perDay = days > 0 ? salary / days : 0, perMinute = perDay / 8 / 60, tardyAmount = perMinute * tardy, gross = salary - tardyAmount;
				$('#sub_rate_per_day').val(perDay.toFixed(4)); $('#sub_rate_per_minute').val(perMinute.toFixed(6)); $('#sub_tardy_amount').val(tardyAmount.toFixed(2)); $('#sub_gross').val(gross.toFixed(2));
				const deductions = ['philhealth_amount','pagibig_amount','sss_amount','ec_amount'].reduce((sum, key) => sum + (parseFloat($('#sub_' + key).val()) || 0), 0);
				$('#sub_net_amount').val((salary - deductions).toFixed(2));
			});
							$('#sub_sss_amount').on('input', function () {
								if ((parseFloat(this.value) || 0) > 0 && !(parseFloat($('#sub_ec_amount').val()) > 0)) $('#sub_ec_amount').val('10.00');
								$('.calc-input').first().trigger('input');
							});
			$('#payrollSubForm').on('submit', async function (event) {
				event.preventDefault();
				if (!this.checkValidity() || !$('#sub_employee_id').val()) { this.reportValidity(); if (!$('#sub_employee_id').val()) $('#payrollSubAlert').html('<div class="alert alert-danger">Select an employee first.</div>'); return; }
				try {
					const response = await fetch('model/payroll-sub/create.php', { method: 'POST', body: new FormData(this) });
					const result = await response.json();
					if (result.status === 'success') { applyPayrollTotals(result.totals); appendPayrollEmployeeRow(result.record); $('#payrollSubAlert').html('<div class="alert alert-success">Employee saved successfully.</div>'); bootstrap.Modal.getInstance(document.getElementById('payrollAddEmployeeModal')).hide(); } else $('#payrollSubAlert').html('<div class="alert alert-danger">' + (result.message || 'Unable to save employee.') + '</div>');
				} catch (error) {
					$('#payrollSubAlert').html('<div class="alert alert-danger">Unable to save employee. Check the server/database connection.</div>');
				}
			});
		});
	</script>

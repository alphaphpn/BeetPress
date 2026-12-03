<?php
	include_once "model/payroll/index.php";

	$payrollList = new payrollCRUD();
	$payrollList->list_payrollCRUD();

	$payrollRecords = [];
	$payrollCount = count($payrollList->list_payroll_id);

	for ($i = 0; $i < $payrollCount; $i++) {
		$payrollRecords[] = [
			'payroll_id'                 => $payrollList->list_payroll_id[$i] ?? '',
			'payroll_code'               => $payrollList->list_payroll_code[$i] ?? '',
			'top_employee'               => $payrollList->list_top_employee[$i] ?? '',
			'payroll_period'             => $payrollList->list_payroll_period[$i] ?? '',
			'agency_lgu'                 => $payrollList->list_agency_lgu[$i] ?? '',
			'payroll_fund'               => $payrollList->list_payroll_fund[$i] ?? '',
			'office'                     => $payrollList->list_office[$i] ?? '',
			'address'                    => $payrollList->list_address[$i] ?? '',
			'responsibility_center'      => $payrollList->list_responsibility_center[$i] ?? '',
			'account_code'               => $payrollList->list_account_code[$i] ?? '',
			'office_head_name'           => $payrollList->list_office_head_name[$i] ?? '',
			'head_position'              => $payrollList->list_head_position[$i] ?? '',
			'head_sign_date_time'        => $payrollList->list_head_sign_date_time[$i] ?? '',
			'accountant_name'            => $payrollList->list_accountant_name[$i] ?? '',
			'accountant_position'        => $payrollList->list_accountant_position[$i] ?? '',
			'accountant_sign_date_time'  => $payrollList->list_accountant_sign_date_time[$i] ?? '',
			'treasurer_name'             => $payrollList->list_treasurer_name[$i] ?? '',
			'treasurer_position'         => $payrollList->list_treasurer_position[$i] ?? '',
			'treasurer_sign_date_time'   => $payrollList->list_treasurer_sign_date_time[$i] ?? '',
			'agency_head_name'           => $payrollList->list_agency_head_name[$i] ?? '',
			'agency_position'            => $payrollList->list_agency_position[$i] ?? '',
			'agency_sign_date_time'      => $payrollList->list_agency_sign_date_time[$i] ?? '',
			'cashier_name'               => $payrollList->list_cashier_name[$i] ?? '',
			'cashier_position'           => $payrollList->list_cashier_position[$i] ?? '',
			'cashier_sign_date_time'     => $payrollList->list_cashier_sign_date_time[$i] ?? '',
			'total_monthly'              => $payrollList->list_total_monthly[$i] ?? '',
			'total_month'                => $payrollList->list_total_month[$i] ?? '',
			'total_gross'                => $payrollList->list_total_gross[$i] ?? '',
			'total_philhealth'           => $payrollList->list_total_philhealth[$i] ?? '',
			'total_pagibig'              => $payrollList->list_total_pagibig[$i] ?? '',
			'total_sss'                  => $payrollList->list_total_sss[$i] ?? '',
			'total_ec'                   => $payrollList->list_total_ec[$i] ?? '',
			'total_net'                  => $payrollList->list_total_net[$i] ?? '',
			'date_created'               => $payrollList->list_date_created[$i] ?? '',
		];
	}

	$payrollEscape = function ($value) {
		return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
	};

	$payrollMoney = function ($value) {
		if ($value === null || $value === '' || $value === false) {
			return '—';
		}
		return '₱ ' . number_format((float) $value, 2);
	};

	$payrollDate = function ($value) {
		if (empty($value) || $value === '0000-00-00') {
			return '—';
		}
		$timestamp = strtotime($value);
		return $timestamp ? date('M j, Y', $timestamp) : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	};

	$payrollTotalGross = 0;
	$payrollTotalNet = 0;
	foreach ($payrollRecords as $payrollRecord) {
		$payrollTotalGross += (float) ($payrollRecord['total_gross'] ?? 0);
		$payrollTotalNet += (float) ($payrollRecord['total_net'] ?? 0);
	}

	// Reuse previously entered payroll values as suggestions for the new-record form.
	$payrollDatalistFields = [
		'list_topemployee'          => 'top_employee',
		'list_agency_lgu'           => 'agency_lgu',
		'list_payroll_fund'         => 'payroll_fund',
		'list_office'               => 'office',
		'list_address'              => 'address',
		'list_responsibility_center'=> 'responsibility_center',
		'list_account_code'         => 'account_code',
		'list_office_head_name'     => 'office_head_name',
		'list_office_head_position' => 'head_position',
		'list_accountant_name'      => 'accountant_name',
		'list_accountant_position'  => 'accountant_position',
		'list_treasurer_name'       => 'treasurer_name',
		'list_treasurer_position'   => 'treasurer_position',
		'list_agency_head_name'     => 'agency_head_name',
		'list_agency_head_position' => 'agency_position',
		'list_cashier_name'         => 'cashier_name',
		'list_cashier_position'     => 'cashier_position',
	];
	$payrollDatalistOptions = [];
	foreach ($payrollDatalistFields as $datalistId => $recordField) {
		$values = array_map('trim', array_column($payrollRecords, $recordField));
		$values = array_values(array_unique(array_filter($values, static function ($value) {
			return $value !== '';
		})));
		sort($values, SORT_NATURAL | SORT_FLAG_CASE);
		$payrollDatalistOptions[$datalistId] = $values;
	}

	$previousPayrollMonth = (new DateTimeImmutable('first day of this month'))->modify('-1 month');
	$previousPayrollPeriod = $previousPayrollMonth->format('F 1 - t, Y');
?>

	<style>
		/* Forms wrap the modal sections, so make each form the scroll container. */
		.payroll-form-modal .modal-content > form {
			display: flex;
			flex-direction: column;
			flex: 1 1 auto;
			min-height: 0;
			max-height: 100%;
		}

		.payroll-form-modal .modal-body {
			overflow-x: auto;
			overflow-y: auto;
			min-height: 0;
		}
	</style>

	<div class="container-fluid">
		<div class="pt-3">
			<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
				<span class="badge bg-primary"><i class="fas fa-list me-1"></i><?php echo $payrollCount; ?> record<?php echo $payrollCount === 1 ? '' : 's'; ?></span>
				<span class="badge bg-success"><i class="fas fa-arrow-up me-1"></i>Total Gross: <?php echo $payrollMoney($payrollTotalGross); ?></span>
				<span class="badge bg-info text-dark"><i class="fas fa-hand-holding-usd me-1"></i>Total Net: <?php echo $payrollMoney($payrollTotalNet); ?></span>
			</div>

			<div class="table-responsive">
				<table id="listRecView" class="table table-dark table-striped table-hover align-middle">
					<thead id="remSortH">
						<tr>
							<th class="remove-dropdown"></th>
							<th class="remove-dropdown"></th>
							<th class="remove-dropdown"></th>
							<th class="remove-dropdown"></th>
							<th></th>
							<th></th>
							<th class="remove-dropdown"></th>
							<th class="remove-dropdown"></th>
							<th class="remove-dropdown"></th>
							<th class="remove-dropdown" data-orderable="false"></th>
						</tr>
					</thead>

					<thead id="theadtitle">
						<tr>
							<th>No.</th>
							<th>Payroll ID</th>
							<th class="sticky-col">Employee</th>
							<th>Agency / LGU</th>
							<th>Period</th>
							<th>Fund</th>
							<th>Gross</th>
							<th>Net</th>
							<th>Date Created</th>
							<th>Action</th>
						</tr>
					</thead>

					<tbody>
						<?php if ($payrollCount > 0): ?>
							<?php foreach ($payrollRecords as $index => $payroll): ?>
								<?php
									$payrollId = (int) ($payroll['payroll_id'] ?? 0);
									$payrollCode = trim((string) ($payroll['payroll_code'] ?? ''));
									$payrollJson = htmlspecialchars(json_encode($payroll, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');
								?>
								<tr>
									<td><?php echo $index + 1; ?></td>
									<td class="text-nowrap" data-order="<?php echo $payrollEscape($payrollCode !== '' ? $payrollCode : $payrollId); ?>">
										<?php if ($payrollCode !== ''): ?>
											<span class="fw-semibold"><?php echo $payrollEscape($payrollCode); ?></span>
										<?php else: ?>
											<span class="text-muted">—</span>
										<?php endif; ?>
										<?php if ($payrollId > 0): ?>
											<br><small class="text-muted">#<?php echo $payrollId; ?></small>
										<?php endif; ?>
									</td>
									<td class="text-nowrap sticky-col">
										<?php if (trim((string) ($payroll['top_employee'] ?? '')) !== ''): ?>
											<?php echo $payrollEscape($payroll['top_employee']); ?>
										<?php else: ?>
											<span class="text-muted">—</span>
										<?php endif; ?>
									</td>
									<td class="text-nowrap"><?php echo $payrollEscape($payroll['agency_lgu']); ?></td>
									<td class="text-nowrap"><?php echo $payrollEscape($payroll['payroll_period']); ?></td>
									<td class="text-nowrap"><?php echo $payrollEscape($payroll['payroll_fund']); ?></td>
									<td class="text-end text-nowrap" data-order="<?php echo $payrollEscape($payroll['total_gross']); ?>"><?php echo $payrollMoney($payroll['total_gross']); ?></td>
									<td class="text-end text-nowrap fw-semibold" data-order="<?php echo $payrollEscape($payroll['total_net']); ?>"><?php echo $payrollMoney($payroll['total_net']); ?></td>
									<td class="text-nowrap" data-order="<?php echo $payrollEscape($payroll['date_created']); ?>"><?php echo $payrollDate($payroll['date_created']); ?></td>
									<td class="text-nowrap">
										<div class="d-flex gap-1 justify-content-center">
											<a href="payroll?id=<?php echo trim($payrollId); ?>" type="button" class="btn btn-sm btn-primary">
												Generate
											</a>
											<button type="button" class="btn btn-sm btn-outline-info" onclick="showPayrollDetails(this)" data-payroll="<?php echo $payrollJson; ?>">
												<i class="fas fa-eye me-1"></i>View
											</button>
											<button type="button" class="btn btn-sm btn-outline-primary" onclick="editPayrollDetails(this)" data-payroll="<?php echo $payrollJson; ?>">
												<i class="fas fa-edit me-1"></i>Edit
											</button>
											<button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePayrollDetails(this)" data-payroll-id="<?php echo $payrollId; ?>" data-payroll-code="<?php echo $payrollEscape($payrollCode); ?>">
												<i class="fas fa-trash me-1"></i>Delete
											</button>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>

					<tfoot>
						<tr>
							<td class="remove-dropdown"></td>
							<td class="remove-dropdown"></td>
							<td class="remove-dropdown"></td>
							<td class="remove-dropdown"></td>
							<td></td>
							<td></td>
							<td class="remove-dropdown"></td>
							<td class="remove-dropdown"></td>
							<td class="remove-dropdown"></td>
							<td class="remove-dropdown"></td>
						</tr>
					</tfoot>
				</table>
			</div>
		</div>
	</div>

	<div class="modal fade text-dark" id="payrollDetailModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<div>
						<h5 class="modal-title mb-0" id="payrollDetailModalTitle">Payroll Details</h5>
						<small class="text-muted" id="payrollDetailModalSubtitle"></small>
					</div>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>

				<div class="modal-body">
					<h6 class="fw-bold border-bottom pb-2 mb-3">Payroll Information</h6>
					<div class="row g-3 mb-4">
						<div class="col-sm-6">
							<small class="text-muted d-block">Payroll ID</small>
							<span id="detailPayrollId">—</span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Payroll Code</small>
							<span id="detailPayrollCode">—</span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Employee</small>
							<span id="detailEmployee">—</span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Period</small>
							<span id="detailPayrollPeriod">—</span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Fund</small>
							<span id="detailPayrollFund">—</span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Agency / LGU</small>
							<span id="detailAgencyLgu">—</span>
						</div>
						<div class="col-sm-6">
							<small class="text-muted d-block">Date Created</small>
							<span id="detailDateCreated">—</span>
						</div>
					</div>

					<div class="row g-3 mb-4"><div class="col-sm-6"><small class="text-muted d-block">Office</small><span id="detailOffice">—</span></div><div class="col-sm-6"><small class="text-muted d-block">Address</small><span id="detailAddress">—</span></div><div class="col-sm-6"><small class="text-muted d-block">Responsibility Center</small><span id="detailResponsibilityCenter">—</span></div><div class="col-sm-6"><small class="text-muted d-block">Account Code</small><span id="detailAccountCode">—</span></div></div>
					<h6 class="fw-bold border-bottom pb-2 mb-3">Totals</h6>
					<div class="row g-3 mb-4">
						<div class="col-sm-4">
							<small class="text-muted d-block">Monthly Total</small>
							<span id="detailTotalMonthly">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">No. of Months</small>
							<span id="detailTotalMonth">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">Gross</small>
							<span id="detailTotalGross">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">PhilHealth</small>
							<span id="detailTotalPhilhealth">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">Pag-IBIG</small>
							<span id="detailTotalPagibig">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">SSS</small>
							<span id="detailTotalSss">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">EC</small>
							<span id="detailTotalEc">—</span>
						</div>
						<div class="col-sm-4">
							<small class="text-muted d-block">Net</small>
							<span id="detailTotalNet" class="fw-bold">—</span>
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
									<td id="detailOfficeHeadName">—</td>
									<td id="detailOfficeHeadPosition">—</td>
									<td id="detailOfficeHeadSignedAt">—</td>
								</tr>
								<tr>
									<td>Accountant</td>
									<td id="detailAccountantName">—</td>
									<td id="detailAccountantPosition">—</td>
									<td id="detailAccountantSignedAt">—</td>
								</tr>
								<tr>
									<td>Treasurer</td>
									<td id="detailTreasurerName">—</td>
									<td id="detailTreasurerPosition">—</td>
									<td id="detailTreasurerSignedAt">—</td>
								</tr>
								<tr>
									<td>Agency Head</td>
									<td id="detailAgencyHeadName">—</td>
									<td id="detailAgencyHeadPosition">—</td>
									<td id="detailAgencyHeadSignedAt">—</td>
								</tr>
								<tr>
									<td>Cashier</td>
									<td id="detailCashierName">—</td>
									<td id="detailCashierPosition">—</td>
									<td id="detailCashierSignedAt">—</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>

	<div class="modal fade text-dark payroll-form-modal" id="payrollEditModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<form id="payrollEditForm">
					<div class="modal-header">
						<div>
							<h5 class="modal-title mb-0">Edit Payroll</h5>
							<small class="text-muted" id="payrollEditSubtitle">Update payroll details</small>
						</div>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>

					<div class="modal-body">
						<div id="payrollEditAlert"></div>

						<h6 class="fw-bold border-bottom pb-2 mb-3">Payroll Information</h6>
						<div class="row g-3 mb-4">
							<div class="col-md-4">
								<label class="form-label">Payroll ID</label>
								<input type="text" class="form-control" id="editPayrollIdDisplay" readonly>
								<input type="hidden" name="payroll_id" id="editPayrollId">
							</div>
							<div class="col-md-4">
								<label class="form-label">Payroll Code</label>
								<input type="text" class="form-control" id="editPayrollCode" readonly>
							</div>
							<div class="col-md-4">
								<label class="form-label">Date Created</label>
								<input type="date" class="form-control" name="date_created" id="editDateCreated">
							</div>
							<div class="col-md-6">
								<label class="form-label">Employee <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="top_employee" id="editTopEmployee" list="list_topemployee" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Period <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="payroll_period" id="editPayrollPeriod" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Agency / LGU <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="agency_lgu" id="editAgencyLgu" list="list_agency_lgu" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Fund <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="payroll_fund" id="editPayrollFund" list="list_payroll_fund" required>
							</div>
							<div class="col-md-6"><label class="form-label">Office</label><input type="text" class="form-control" name="office" id="editOffice" list="list_office"></div>
							<div class="col-md-6"><label class="form-label">Address</label><input type="text" class="form-control" name="address" id="editAddress" list="list_address"></div>
							<div class="col-md-6"><label class="form-label">Responsibility Center</label><input type="text" class="form-control" name="responsibility_center" id="editResponsibilityCenter" list="list_responsibility_center"></div>
							<div class="col-md-6"><label class="form-label">Account Code</label><input type="text" class="form-control" name="account_code" id="editAccountCode" list="list_account_code"></div>
						</div>

						<h6 class="fw-bold border-bottom pb-2 mb-3">Totals</h6>
						<div class="row g-3 mb-4">
							<div class="col-md-3">
								<label class="form-label">Monthly Total</label>
								<input type="number" step="0.01" class="form-control" name="total_monthly" id="editTotalMonthly">
							</div>
							<div class="col-md-3">
								<label class="form-label">No. of Months <span class="text-danger">*</span></label>
								<input type="number" min="1" step="1" class="form-control" name="total_month" id="editTotalMonth" required>
							</div>
							<div class="col-md-3">
								<label class="form-label">Gross</label>
								<input type="number" step="0.01" class="form-control" name="total_gross" id="editTotalGross">
							</div>
							<div class="col-md-3">
								<label class="form-label">Net</label>
								<input type="number" step="0.01" class="form-control" name="total_net" id="editTotalNet">
							</div>
							<div class="col-md-3">
								<label class="form-label">PhilHealth</label>
								<input type="number" step="0.01" class="form-control" name="total_philhealth" id="editTotalPhilhealth">
							</div>
							<div class="col-md-3">
								<label class="form-label">Pag-IBIG</label>
								<input type="number" step="0.01" class="form-control" name="total_pagibig" id="editTotalPagibig">
							</div>
							<div class="col-md-3">
								<label class="form-label">SSS</label>
								<input type="number" step="0.01" class="form-control" name="total_sss" id="editTotalSss">
							</div>
							<div class="col-md-3">
								<label class="form-label">EC</label>
								<input type="number" step="0.01" class="form-control" name="total_ec" id="editTotalEc">
							</div>
						</div>

						<h6 class="fw-bold border-bottom pb-2 mb-3">Signatories</h6>
						<div class="row g-3">
							<div class="col-md-4">
								<label class="form-label">Office Head Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="office_head_name" id="editOfficeHeadName" list="list_office_head_name" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Office Head Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="head_position" id="editOfficeHeadPosition" list="list_office_head_position" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Office Head Signed At</label>
								<input type="text" class="form-control" name="head_sign_date_time" id="editOfficeHeadSignedAt">
							</div>

							<div class="col-md-4">
								<label class="form-label">Accountant Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="accountant_name" id="editAccountantName" list="list_accountant_name" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Accountant Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="accountant_position" id="editAccountantPosition" list="list_accountant_position" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Accountant Signed At</label>
								<input type="text" class="form-control" name="accountant_sign_date_time" id="editAccountantSignedAt">
							</div>

							<div class="col-md-4">
								<label class="form-label">Treasurer Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="treasurer_name" id="editTreasurerName" list="list_treasurer_name" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Treasurer Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="treasurer_position" id="editTreasurerPosition" list="list_treasurer_position" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Treasurer Signed At</label>
								<input type="text" class="form-control" name="treasurer_sign_date_time" id="editTreasurerSignedAt">
							</div>

							<div class="col-md-4">
								<label class="form-label">Agency Head Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="agency_head_name" id="editAgencyHeadName" list="list_agency_head_name" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Agency Head Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="agency_position" id="editAgencyHeadPosition" list="list_agency_head_position" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Agency Head Signed At</label>
								<input type="text" class="form-control" name="agency_sign_date_time" id="editAgencyHeadSignedAt">
							</div>

							<div class="col-md-4">
								<label class="form-label">Cashier Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="cashier_name" id="editCashierName" list="list_cashier_name" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Cashier Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="cashier_position" id="editCashierPosition" list="list_cashier_position" required>
							</div>
							<div class="col-md-4">
								<label class="form-label">Cashier Signed At</label>
								<input type="text" class="form-control" name="cashier_sign_date_time" id="editCashierSignedAt">
							</div>
						</div>
					</div>

					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary" id="payrollEditSubmitBtn">
							<i class="fas fa-save me-1"></i>Update Payroll
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<?php foreach ($payrollDatalistOptions as $datalistId => $options): ?>
		<datalist id="<?php echo $payrollEscape($datalistId); ?>">
			<?php foreach ($options as $option): ?>
				<option value="<?php echo $payrollEscape($option); ?>"></option>
			<?php endforeach; ?>
		</datalist>
	<?php endforeach; ?>

	<div class="modal fade text-dark payroll-form-modal" id="payrollAddModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<form id="payrollAddForm">
					<div class="modal-header">
						<div>
							<h5 class="modal-title mb-0">Add New Payroll</h5>
							<small class="text-muted">Payroll Code is generated automatically when you save.</small>
						</div>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>

					<div class="modal-body">
						<div id="payrollAddAlert"></div>

						<h6 class="fw-bold border-bottom pb-2 mb-3">Payroll Information</h6>
						<div class="row g-3 mb-4">
							<div class="col-md-6">
								<label class="form-label">Employee <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="top_employee" id="addTopEmployee" list="list_topemployee" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Period <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="payroll_period" id="addPayrollPeriod" value="<?php echo $payrollEscape($previousPayrollPeriod); ?>" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Agency / LGU <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="agency_lgu" id="addAgencyLgu" list="list_agency_lgu" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Fund <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="payroll_fund" id="addPayrollFund" list="list_payroll_fund" required>
							</div>
							<div class="col-md-6"><label class="form-label">Office</label><input type="text" class="form-control" name="office" id="addOffice" list="list_office"></div>
							<div class="col-md-6"><label class="form-label">Address</label><input type="text" class="form-control" name="address" id="addAddress" list="list_address"></div>
							<div class="col-md-6"><label class="form-label">Responsibility Center</label><input type="text" class="form-control" name="responsibility_center" id="addResponsibilityCenter" list="list_responsibility_center"></div>
							<div class="col-md-6"><label class="form-label">Account Code</label><input type="text" class="form-control" name="account_code" id="addAccountCode" list="list_account_code"></div>
							<div class="col-md-4">
								<label class="form-label">No. of Months <span class="text-danger">*</span></label>
								<input type="number" min="1" step="1" class="form-control" name="total_month" id="addTotalMonth" required>
							</div>
						</div>

						<h6 class="fw-bold border-bottom pb-2 mb-3">Signatories</h6>
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label">Office Head Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="office_head_name" id="addOfficeHeadName" list="list_office_head_name" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Office Head Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="head_position" id="addOfficeHeadPosition" list="list_office_head_position" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Accountant Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="accountant_name" id="addAccountantName" list="list_accountant_name" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Accountant Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="accountant_position" id="addAccountantPosition" list="list_accountant_position" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Treasurer Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="treasurer_name" id="addTreasurerName" list="list_treasurer_name" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Treasurer Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="treasurer_position" id="addTreasurerPosition" list="list_treasurer_position" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Agency Head Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="agency_head_name" id="addAgencyHeadName" list="list_agency_head_name" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Agency Head Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="agency_position" id="addAgencyHeadPosition" list="list_agency_head_position" required>
							</div>

							<div class="col-md-6">
								<label class="form-label">Cashier Name <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="cashier_name" id="addCashierName" list="list_cashier_name" required>
							</div>
							<div class="col-md-6">
								<label class="form-label">Cashier Position <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="cashier_position" id="addCashierPosition" list="list_cashier_position" required>
							</div>
						</div>
					</div>

					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary" id="payrollAddSubmitBtn">
							<i class="fas fa-save me-1"></i>Save Payroll
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script>
		// Keep the model's newest-first order and provide clearer empty-state text.
		$.extend(true, $.fn.dataTable.defaults, {
			order: [],
			pageLength: 10,
			language: {
				emptyTable: 'No payroll records found.',
				zeroRecords: 'No matching payroll records found.'
			}
		});

		let activePayrollRecord = null;

		function payrollDetailValue(value) {
			if (value === null || value === undefined || value === '') {
				return '—';
			}
			return String(value);
		}

		function setPayrollDetailText(id, value) {
			const element = document.getElementById(id);
			if (element) {
				element.textContent = payrollDetailValue(value);
			}
		}

		function formatPayrollDetailMoney(value) {
			if (value === null || value === undefined || value === '') {
				return '—';
			}
			const amount = Number(value);
			if (isNaN(amount)) {
				return '—';
			}
			return '₱ ' + amount.toLocaleString('en-PH', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2
			});
		}

		function formatPayrollDetailDate(value) {
			if (!value) {
				return '—';
			}
			const parts = String(value).substring(0, 10).split('-');
			if (parts.length !== 3) {
				return String(value);
			}
			const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
			if (isNaN(date.getTime())) {
				return String(value);
			}
			return date.toLocaleDateString('en-US', {
				year: 'numeric',
				month: 'short',
				day: 'numeric'
			});
		}

		function showPayrollDetails(button) {
			let record = {};
			try {
				record = JSON.parse(button.dataset.payroll || '{}');
			} catch (error) {
				record = {};
			}

			activePayrollRecord = record;

			const title = record.payroll_code || ('#' + (record.payroll_id ?? ''));
			document.getElementById('payrollDetailModalTitle').textContent = 'Payroll ' + title;
			document.getElementById('payrollDetailModalSubtitle').textContent = record.payroll_period || '';

			setPayrollDetailText('detailPayrollId', record.payroll_id);
			setPayrollDetailText('detailPayrollCode', record.payroll_code);
			setPayrollDetailText('detailEmployee', record.top_employee);
			setPayrollDetailText('detailPayrollPeriod', record.payroll_period);
			setPayrollDetailText('detailPayrollFund', record.payroll_fund);
			setPayrollDetailText('detailAgencyLgu', record.agency_lgu);
			setPayrollDetailText('detailOffice', record.office);
			setPayrollDetailText('detailAddress', record.address);
			setPayrollDetailText('detailResponsibilityCenter', record.responsibility_center);
			setPayrollDetailText('detailAccountCode', record.account_code);
			setPayrollDetailText('detailDateCreated', formatPayrollDetailDate(record.date_created));

			setPayrollDetailText('detailTotalMonthly', formatPayrollDetailMoney(record.total_monthly));
			setPayrollDetailText('detailTotalMonth', record.total_month);
			setPayrollDetailText('detailTotalGross', formatPayrollDetailMoney(record.total_gross));
			setPayrollDetailText('detailTotalPhilhealth', formatPayrollDetailMoney(record.total_philhealth));
			setPayrollDetailText('detailTotalPagibig', formatPayrollDetailMoney(record.total_pagibig));
			setPayrollDetailText('detailTotalSss', formatPayrollDetailMoney(record.total_sss));
			setPayrollDetailText('detailTotalEc', formatPayrollDetailMoney(record.total_ec));
			setPayrollDetailText('detailTotalNet', formatPayrollDetailMoney(record.total_net));

			setPayrollDetailText('detailOfficeHeadName', record.office_head_name);
			setPayrollDetailText('detailOfficeHeadPosition', record.head_position);
			setPayrollDetailText('detailOfficeHeadSignedAt', record.head_sign_date_time);
			setPayrollDetailText('detailAccountantName', record.accountant_name);
			setPayrollDetailText('detailAccountantPosition', record.accountant_position);
			setPayrollDetailText('detailAccountantSignedAt', record.accountant_sign_date_time);
			setPayrollDetailText('detailTreasurerName', record.treasurer_name);
			setPayrollDetailText('detailTreasurerPosition', record.treasurer_position);
			setPayrollDetailText('detailTreasurerSignedAt', record.treasurer_sign_date_time);
			setPayrollDetailText('detailAgencyHeadName', record.agency_head_name);
			setPayrollDetailText('detailAgencyHeadPosition', record.agency_position);
			setPayrollDetailText('detailAgencyHeadSignedAt', record.agency_sign_date_time);
			setPayrollDetailText('detailCashierName', record.cashier_name);
			setPayrollDetailText('detailCashierPosition', record.cashier_position);
			setPayrollDetailText('detailCashierSignedAt', record.cashier_sign_date_time);

			bootstrap.Modal.getOrCreateInstance(document.getElementById('payrollDetailModal')).show();
		}

		function showPayrollEditAlert(type, message) {
			const alertBox = document.getElementById('payrollEditAlert');
			if (!alertBox) return;
			if (!message) {
				alertBox.innerHTML = '';
				return;
			}
			alertBox.innerHTML = '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
				escapePayrollListHtml(message) +
				'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
		}

		function setPayrollEditValue(id, value) {
			const element = document.getElementById(id);
			if (!element) return;
			if (value === null || value === undefined) {
				element.value = '';
				return;
			}
			element.value = String(value);
		}

		function editPayrollDetails(button) {
			let record = {};
			try {
				record = JSON.parse(button.dataset.payroll || '{}');
			} catch (error) {
				record = {};
			}

			activePayrollRecord = record;
			showPayrollEditAlert('', '');

			const payrollId = record.payroll_id ?? '';
			const payrollCode = record.payroll_code ?? '';
			document.getElementById('payrollEditSubtitle').textContent = payrollCode ? ('Payroll ' + payrollCode) : 'Update payroll details';

			setPayrollEditValue('editPayrollIdDisplay', payrollId);
			setPayrollEditValue('editPayrollId', payrollId);
			setPayrollEditValue('editPayrollCode', payrollCode);
			setPayrollEditValue('editDateCreated', (record.date_created || '').toString().substring(0, 10));
			setPayrollEditValue('editTopEmployee', record.top_employee);
			setPayrollEditValue('editPayrollPeriod', record.payroll_period);
			setPayrollEditValue('editAgencyLgu', record.agency_lgu);
			setPayrollEditValue('editPayrollFund', record.payroll_fund);
			setPayrollEditValue('editOffice', record.office);
			setPayrollEditValue('editAddress', record.address);
			setPayrollEditValue('editResponsibilityCenter', record.responsibility_center);
			setPayrollEditValue('editAccountCode', record.account_code);

			setPayrollEditValue('editTotalMonthly', record.total_monthly);
			setPayrollEditValue('editTotalMonth', record.total_month);
			setPayrollEditValue('editTotalGross', record.total_gross);
			setPayrollEditValue('editTotalNet', record.total_net);
			setPayrollEditValue('editTotalPhilhealth', record.total_philhealth);
			setPayrollEditValue('editTotalPagibig', record.total_pagibig);
			setPayrollEditValue('editTotalSss', record.total_sss);
			setPayrollEditValue('editTotalEc', record.total_ec);

			setPayrollEditValue('editOfficeHeadName', record.office_head_name);
			setPayrollEditValue('editOfficeHeadPosition', record.head_position);
			setPayrollEditValue('editOfficeHeadSignedAt', record.head_sign_date_time);
			setPayrollEditValue('editAccountantName', record.accountant_name);
			setPayrollEditValue('editAccountantPosition', record.accountant_position);
			setPayrollEditValue('editAccountantSignedAt', record.accountant_sign_date_time);
			setPayrollEditValue('editTreasurerName', record.treasurer_name);
			setPayrollEditValue('editTreasurerPosition', record.treasurer_position);
			setPayrollEditValue('editTreasurerSignedAt', record.treasurer_sign_date_time);
			setPayrollEditValue('editAgencyHeadName', record.agency_head_name);
			setPayrollEditValue('editAgencyHeadPosition', record.agency_position);
			setPayrollEditValue('editAgencyHeadSignedAt', record.agency_sign_date_time);
			setPayrollEditValue('editCashierName', record.cashier_name);
			setPayrollEditValue('editCashierPosition', record.cashier_position);
			setPayrollEditValue('editCashierSignedAt', record.cashier_sign_date_time);

			bootstrap.Modal.getOrCreateInstance(document.getElementById('payrollEditModal')).show();
		}

		async function deletePayrollDetails(button) {
			const payrollIdRaw = button.dataset.payrollId;
			const payrollId = parseInt(payrollIdRaw || '', 10);
			const payrollCode = (button.dataset.payrollCode || '').trim();
			if (payrollIdRaw === undefined || payrollIdRaw === '' || isNaN(payrollId)) {
				alert('Invalid payroll record.');
				return;
			}

			const label = payrollCode ? ('payroll ' + payrollCode) : ('payroll ID ' + payrollId);
			if (!confirm('Are you sure you want to delete ' + label + '? This action cannot be undone.')) {
				return;
			}

			const originalHtml = button.innerHTML;
			button.disabled = true;
			button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Deleting';

			try {
				const response = await fetch('model/payroll/delete.php', {
					method: 'POST',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: 'payroll_id=' + encodeURIComponent(String(payrollId))
				});
				const result = await response.json();
				if (result.status === 'success') {
					alert(result.message || 'Payroll deleted successfully.');
					window.location.reload();
					return;
				}
				alert(result.message || 'Unable to delete payroll record.');
			} catch (error) {
				alert('Unable to delete payroll record.');
			} finally {
				button.disabled = false;
				button.innerHTML = originalHtml;
			}
		}

		document.getElementById('payrollEditForm').addEventListener('submit', async function (event) {
			event.preventDefault();
			if (!event.target.checkValidity()) {
				event.target.reportValidity();
				return;
			}

			const payrollId = document.getElementById('editPayrollId').value;
			const payrollCode = document.getElementById('editPayrollCode').value;
			const label = payrollCode ? ('payroll ' + payrollCode) : ('payroll ID ' + payrollId);
			if (!confirm('Are you sure you want to update changes for ' + label + '?')) {
				return;
			}

			const submitBtn = document.getElementById('payrollEditSubmitBtn');
			const originalHtml = submitBtn.innerHTML;
			submitBtn.disabled = true;
			submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating';
			showPayrollEditAlert('', '');

			try {
				const formData = new FormData(event.target);
				const response = await fetch('model/payroll/update.php', {
					method: 'POST',
					body: formData
				});
				const result = await response.json();

				if (result.status === 'success') {
					showPayrollEditAlert('success', result.message || 'Payroll updated successfully.');
					setTimeout(function () {
						window.location.reload();
					}, 500);
					return;
				}

				showPayrollEditAlert('danger', result.message || 'Unable to update payroll record.');
			} catch (error) {
				showPayrollEditAlert('danger', 'Unable to update payroll record.');
			} finally {
				submitBtn.disabled = false;
				submitBtn.innerHTML = originalHtml;
			}
		});

		function showPayrollAddAlert(type, message) {
			const alertBox = document.getElementById('payrollAddAlert');
			if (!alertBox) return;
			if (!message) {
				alertBox.innerHTML = '';
				return;
			}
			alertBox.innerHTML = '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
				escapePayrollListHtml(message) +
				'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
		}

		function addPayroll() {
			const form = document.getElementById('payrollAddForm');
			if (form) {
				form.reset();
			}

			// Prefill signatories with the first available suggestion in each datalist.
			[
				['addAgencyLgu', 'list_agency_lgu'],
				['addPayrollFund', 'list_payroll_fund'],
				['addOfficeHeadName', 'list_office_head_name'],
				['addOfficeHeadPosition', 'list_office_head_position'],
				['addAccountantName', 'list_accountant_name'],
				['addAccountantPosition', 'list_accountant_position'],
				['addTreasurerName', 'list_treasurer_name'],
				['addTreasurerPosition', 'list_treasurer_position'],
				['addAgencyHeadName', 'list_agency_head_name'],
				['addAgencyHeadPosition', 'list_agency_head_position'],
				['addCashierName', 'list_cashier_name'],
				['addCashierPosition', 'list_cashier_position']
			].forEach(function (mapping) {
				const input = document.getElementById(mapping[0]);
				const datalist = document.getElementById(mapping[1]);
				const firstOption = datalist ? datalist.querySelector('option') : null;
				if (input && firstOption) {
					input.value = firstOption.value;
				}
			});

			showPayrollAddAlert('', '');

			const modal = document.getElementById('payrollAddModal');
			bootstrap.Modal.getOrCreateInstance(modal).show();

			setTimeout(function () {
				const employee = document.getElementById('addTopEmployee');
				if (employee) {
					employee.focus();
				}
			}, 300);
		}

		document.getElementById('payrollAddForm').addEventListener('submit', async function (event) {
			event.preventDefault();

			const form = event.target;
			if (!form.checkValidity()) {
				form.reportValidity();
				return;
			}

			const submitBtn = document.getElementById('payrollAddSubmitBtn');
			if (submitBtn.disabled) {
				return;
			}

			const originalHtml = submitBtn.innerHTML;
			submitBtn.disabled = true;
			submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving';
			showPayrollAddAlert('', '');

			try {
				const formData = new FormData(form);
				const response = await fetch('model/payroll/create.php', {
					method: 'POST',
					body: formData
				});
				const result = await response.json();

				if (result.status === 'success') {
					const code = result.payroll_code ? (' Payroll Code: ' + result.payroll_code + '.') : '';
					showPayrollAddAlert('success', (result.message || 'Payroll saved successfully.') + code);
					setTimeout(function () {
						window.location.reload();
					}, 1000);
					return;
				}

				showPayrollAddAlert('danger', result.message || 'Unable to save the new payroll record.');
			} catch (error) {
				showPayrollAddAlert('danger', 'Unable to save the new payroll record.');
			} finally {
				submitBtn.disabled = false;
				submitBtn.innerHTML = originalHtml;
			}
		});

		document.getElementById('payrollAddModal').addEventListener('hidden.bs.modal', function () {
			document.getElementById('payrollAddForm').reset();
			showPayrollAddAlert('', '');
		});

		// DataTables replaces the header labels with filter controls during initialization, so save them first.
		const payrollListExportColumns = Array.from(document.querySelectorAll('#theadtitle th'))
			.map(function (header, index) {
				return { index: index, title: header.textContent.trim() };
			})
			.filter(function (column) {
				return column.title !== 'Action';
			});

		function getPayrollListExportData() {
			const table = $('#listRecView').DataTable();

			const rows = table.rows({ search: 'applied', order: 'current', page: 'all' }).nodes().toArray()
				.map(function (row) {
					return payrollListExportColumns.map(function (column) {
						return $(row).children('td').eq(column.index).text().replace(/\s+/g, ' ').trim();
					});
				});

			return { columns: payrollListExportColumns, rows: rows };
		}

		function escapePayrollListHtml(value) {
			return String(value)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;')
				.replace(/'/g, '&#039;');
		}

		function printPayrollList() {
			const data = getPayrollListExportData();
			const printWindow = window.open('', '_blank');
			if (!printWindow) {
				alert('Please allow pop-ups to open the print preview.');
				return;
			}

			const headers = data.columns.map(function (column) {
				return '<th>' + escapePayrollListHtml(column.title) + '</th>';
			}).join('');
			const body = data.rows.map(function (row) {
				return '<tr>' + row.map(function (cell) {
					return '<td>' + escapePayrollListHtml(cell) + '</td>';
				}).join('') + '</tr>';
			}).join('');

			printWindow.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Payroll List</title>' +
				'<style>body{font-family:Arial,sans-serif;margin:24px;color:#111}h1{font-size:20px;margin:0 0 6px}p{margin:0 0 18px;color:#555;font-size:12px}table{width:100%;border-collapse:collapse;font-size:11px}th,td{border:1px solid #999;padding:6px;text-align:left;vertical-align:top}th{background:#eee}@media print{@page{size:landscape;margin:10mm}}</style>' +
				'</head><body><h1>Payroll List</h1><p>Generated ' + escapePayrollListHtml(new Date().toLocaleString()) + '</p><table><thead><tr>' + headers + '</tr></thead><tbody>' + body + '</tbody></table>' +
				'<script>window.onload=function(){window.print();};<\/script></body></html>');
			printWindow.document.close();
		}

		function exportPayrollListToExcel() {
			const data = getPayrollListExportData();
			const excelSafeCell = function (cell) {
				const text = String(cell);
				return /^[=+\-@]/.test(text) ? "'" + text : text;
			};
			const headers = data.columns.map(function (column) {
				return '<th>' + escapePayrollListHtml(column.title) + '</th>';
			}).join('');
			const body = data.rows.map(function (row) {
				return '<tr>' + row.map(function (cell) {
					return '<td>' + escapePayrollListHtml(excelSafeCell(cell)) + '</td>';
				}).join('') + '</tr>';
			}).join('');
			const excelHtml = '<html><head><meta charset="utf-8"></head><body><table><thead><tr>' + headers + '</tr></thead><tbody>' + body + '</tbody></table></body></html>';
			const blob = new Blob(['\ufeff', excelHtml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
			const url = URL.createObjectURL(blob);
			const link = document.createElement('a');
			const date = new Date().toISOString().slice(0, 10);
			link.href = url;
			link.download = 'payroll-list-' + date + '.xls';
			document.body.appendChild(link);
			link.click();
			link.remove();
			URL.revokeObjectURL(url);
		}

		window.addEventListener('load', function () {
			const navigation = document.getElementById('trnsfrPaginate');
			if (!navigation || document.getElementById('payrollListExportControls')) {
				return;
			}

			const controls = document.createElement('div');
			controls.id = 'payrollListExportControls';
			controls.className = 'd-flex gap-2 align-items-center me-auto';
			controls.innerHTML = '<button type="button" class="btn btn-primary btn-sm" onclick="addPayroll()"><i class="fa fa-plus-square me-1"></i>Add New</button>' + '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="printPayrollList()"><i class="fas fa-print me-1"></i>Print</button>' +
				'<button type="button" class="btn btn-success btn-sm" onclick="exportPayrollListToExcel()"><i class="fas fa-file-excel me-1"></i>Export to Excel</button>';
			navigation.prepend(controls);
		});
	</script>

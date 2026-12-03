<?php

require_once dirname(__DIR__, 2) . "/lib/cnn.php";

class payrollSubCRUD extends myDatabase {
	// Single record properties mapped to payroll_sub_tbl
	public $payroll_sub_id,$payroll_code, $emlpyee_id, $employee,$position;
	public $rate_monthly,$no_month, $no_days,$no_presents, $rate_per_day,$rate_per_minute;
	public $tardy_minute, $tardy_amount,$gross_total;
	public $philhealth_amount,$pagibig_amount, $sss_amount,$ec_amount;
	public $philhealth_no,$pagibig_no, $sss_no,$ec_no;

	// Memory list properties
	public $list_payroll_sub_id = [];
	public $list_payroll_code = [];
	public $list_emlpyee_id = [];
	public $list_employee = [];
	public $list_position = [];
	public $list_rate_monthly = [];
	public $list_no_month = [];
	public $list_no_days = [];
	public $list_no_presents = [];
	public $list_rate_per_day = [];
	public $list_rate_per_minute = [];
	public $list_tardy_minute = [];
	public $list_tardy_amount = [];
	public $list_gross_total = [];
	public $list_philhealth_amount = [];
	public $list_pagibig_amount = [];
	public $list_sss_amount = [];
	public $list_ec_amount = [];
	public $list_philhealth_no = [];
	public $list_pagibig_no = [];
	public $list_sss_no = [];
	public $list_ec_no = [];

	public function __construct() {
		$this->clearlist_payrollSubCRUD();
	}

	// Clear all memory list arrays
	public function clearlist_payrollSubCRUD() {
		$this->list_payroll_sub_id = [];
		$this->list_payroll_code = [];
		$this->list_emlpyee_id = [];$this->list_employee = [];
		$this->list_position = [];$this->list_rate_monthly = [];
		$this->list_no_month = [];$this->list_no_days = [];
		$this->list_no_presents = [];$this->list_rate_per_day = [];
		$this->list_rate_per_minute = [];$this->list_tardy_minute = [];
		$this->list_tardy_amount = [];$this->list_gross_total = [];
		$this->list_philhealth_amount = [];$this->list_pagibig_amount = [];
		$this->list_sss_amount = [];$this->list_ec_amount = [];
		$this->list_philhealth_no = [];$this->list_pagibig_no = [];
		$this->list_sss_no = [];$this->list_ec_no = [];
	}

	// Helper to populate list arrays from fetched rows
	private function populateLists(array $rows) {
		foreach ($rows as$row) {
			$this->list_payroll_sub_id[]    =$row['payroll_sub_id'];
			$this->list_payroll_code[]      =$row['payroll_code'];
			$this->list_emlpyee_id[]        =$row['emlpyee_id'];
			$this->list_employee[]          =$row['employee'];
			$this->list_position[]          =$row['position'];
			$this->list_rate_monthly[]      =$row['rate_monthly'];
			$this->list_no_month[]          =$row['no_month'];
			$this->list_no_days[]           =$row['no_days'];
			$this->list_no_presents[]       =$row['no_presents'];
			$this->list_rate_per_day[]      =$row['rate_per_day'];
			$this->list_rate_per_minute[]   =$row['rate_per_minute'];
			$this->list_tardy_minute[]      =$row['tardy_minute'];
			$this->list_tardy_amount[]      =$row['tardy_amount'];
			$this->list_gross_total[]       =$row['gross_total'];
			$this->list_philhealth_amount[] =$row['philhealth_amount'];
			$this->list_pagibig_amount[]    =$row['pagibig_amount'];
			$this->list_sss_amount[]        =$row['sss_amount'];
			$this->list_ec_amount[]         =$row['ec_amount'];
			$this->list_philhealth_no[]     =$row['philhealth_no'];
			$this->list_pagibig_no[]        =$row['pagibig_no'];
			$this->list_sss_no[]            =$row['sss_no'];
			$this->list_ec_no[]             =$row['ec_no'];
		}
	}

	// Return all records as an associative array
	public function loadrecord_payrollSubCRUD() {
		$this->clearlist_payrollSubCRUD();$this->getConnection();

		$stmt =$this->cnn->prepare("SELECT * FROM payroll_sub_tbl");
		$stmt->execute();

		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	// Return total record count efficiently
	public function count_payrollSubCRUD() {
		$this->getConnection();

		$stmt =$this->cnn->prepare("SELECT COUNT(*) FROM payroll_sub_tbl");
		$stmt->execute();

		return (int) $stmt->fetchColumn();
	}

	// Return payroll employees for one main payroll, identified by payroll_code.
	public function listByPayrollCode($payrollCode) {
		$this->clearlist_payrollSubCRUD();
		$this->getConnection();
		$stmt = $this->cnn->prepare('SELECT s.*, e.profileid AS profile_id FROM payroll_sub_tbl s LEFT JOIN employee_tbl e ON e.emp_idcode = s.emlpyee_id WHERE s.payroll_code = :payroll_code');
		$stmt->execute([':payroll_code' => trim((string) $payrollCode)]);
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		usort($rows, static function (array $left, array $right) {
			return ((int) ($left['payroll_sub_id'] ?? 0)) <=> ((int) ($right['payroll_sub_id'] ?? 0));
		});
		$this->populateLists($rows);
		return $rows;
	}

	// Insert new record using an associative array of data.
	public function insert_payrollSubCRUD(array $data) {
		$this->clearlist_payrollSubCRUD();
		$this->getConnection();
		$sql = 'INSERT INTO payroll_sub_tbl (payroll_code, emlpyee_id, employee, position, rate_monthly, no_month, no_days, no_presents, rate_per_day, rate_per_minute, tardy_minute, tardy_amount, gross_total, philhealth_amount, pagibig_amount, sss_amount, ec_amount, philhealth_no, pagibig_no, sss_no, ec_no) VALUES (:payroll_code, :emlpyee_id, :employee, :position, :rate_monthly, :no_month, :no_days, :no_presents, :rate_per_day, :rate_per_minute, :tardy_minute, :tardy_amount, :gross_total, :philhealth_amount, :pagibig_amount, :sss_amount, :ec_amount, :philhealth_no, :pagibig_no, :sss_no, :ec_no)';
		$stmt = $this->cnn->prepare($sql);
		return $stmt->execute([
			':payroll_code' => trim($data['payroll_code'] ?? ''),
			':emlpyee_id' => trim($data['emlpyee_id'] ?? ''), ':employee' => trim($data['employee'] ?? ''), ':position' => trim($data['position'] ?? ''),
			':rate_monthly' => $data['rate_monthly'] ?? 0, ':no_month' => $data['no_month'] ?? 0, ':no_days' => $data['no_days'] ?? 0, ':no_presents' => $data['no_presents'] ?? 0,
			':rate_per_day' => $data['rate_per_day'] ?? 0, ':rate_per_minute' => $data['rate_per_minute'] ?? 0, ':tardy_minute' => $data['tardy_minute'] ?? 0, ':tardy_amount' => $data['tardy_amount'] ?? 0,
			':gross_total' => $data['gross_total'] ?? 0, ':philhealth_amount' => $data['philhealth_amount'] ?? 0, ':pagibig_amount' => $data['pagibig_amount'] ?? 0, ':sss_amount' => $data['sss_amount'] ?? 0, ':ec_amount' => $data['ec_amount'] ?? 0,
			':philhealth_no' => trim($data['philhealth_no'] ?? ''), ':pagibig_no' => trim($data['pagibig_no'] ?? ''), ':sss_no' => trim($data['sss_no'] ?? ''), ':ec_no' => trim($data['ec_no'] ?? '')
		]);
	}

	public function update_payrollSubCRUD($id, array $data) {
		$this->getConnection();
		$sql = 'UPDATE payroll_sub_tbl SET employee=:employee, position=:position, rate_monthly=:rate_monthly, no_days=:no_days, no_presents=:no_presents, rate_per_day=:rate_per_day, rate_per_minute=:rate_per_minute, tardy_minute=:tardy_minute, tardy_amount=:tardy_amount, gross_total=:gross_total, philhealth_amount=:philhealth_amount, pagibig_amount=:pagibig_amount, sss_amount=:sss_amount, ec_amount=:ec_amount, philhealth_no=:philhealth_no, pagibig_no=:pagibig_no, sss_no=:sss_no, ec_no=:ec_no WHERE payroll_sub_id=:id AND payroll_code=:payroll_code';
		$stmt = $this->cnn->prepare($sql);
		return $stmt->execute([
			':no_presents'=>$data['no_presents'] ?? 0,
			':id'=>(int)$id, ':payroll_code'=>trim($data['payroll_code'] ?? ''), ':employee'=>trim($data['employee'] ?? ''), ':position'=>trim($data['position'] ?? ''), ':rate_monthly'=>$data['rate_monthly'] ?? 0, ':no_days'=>$data['no_days'] ?? 0, ':rate_per_day'=>$data['rate_per_day'] ?? 0, ':rate_per_minute'=>$data['rate_per_minute'] ?? 0, ':tardy_minute'=>$data['tardy_minute'] ?? 0, ':tardy_amount'=>$data['tardy_amount'] ?? 0, ':gross_total'=>$data['gross_total'] ?? 0, ':philhealth_amount'=>$data['philhealth_amount'] ?? 0, ':pagibig_amount'=>$data['pagibig_amount'] ?? 0, ':sss_amount'=>$data['sss_amount'] ?? 0, ':ec_amount'=>$data['ec_amount'] ?? 0, ':philhealth_no'=>trim($data['philhealth_no'] ?? ''), ':pagibig_no'=>trim($data['pagibig_no'] ?? ''), ':sss_no'=>trim($data['sss_no'] ?? ''), ':ec_no'=>trim($data['ec_no'] ?? '')
		]);
	}

	public function delete_payrollSubCRUD($id, $payrollCode) {
		$this->getConnection();
		$stmt = $this->cnn->prepare('DELETE FROM payroll_sub_tbl WHERE payroll_sub_id=:id AND payroll_code=:payroll_code');
		$stmt->execute([':id'=>(int)$id, ':payroll_code'=>trim((string)$payrollCode)]);
		return $stmt->rowCount() > 0;
	}

	public function syncPayrollTotals($payrollCode) {
		$this->getConnection();
		$sql = 'SELECT COALESCE(SUM(rate_monthly),0) total_monthly, COALESCE(SUM(gross_total),0) total_gross, COALESCE(SUM(philhealth_amount),0) total_philhealth, COALESCE(SUM(pagibig_amount),0) total_pagibig, COALESCE(SUM(sss_amount),0) total_sss, COALESCE(SUM(ec_amount),0) total_ec FROM payroll_sub_tbl WHERE payroll_code=:payroll_code';
		$stmt = $this->cnn->prepare($sql); $stmt->execute([':payroll_code'=>trim((string)$payrollCode)]); $totals = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
		$totals['total_net'] = (float)($totals['total_gross'] ?? 0) - (float)($totals['total_philhealth'] ?? 0) - (float)($totals['total_pagibig'] ?? 0) - (float)($totals['total_sss'] ?? 0) - (float)($totals['total_ec'] ?? 0);
		$update = $this->cnn->prepare('UPDATE payroll_tbl SET total_monthly=:total_monthly,total_gross=:total_gross,total_philhealth=:total_philhealth,total_pagibig=:total_pagibig,total_sss=:total_sss,total_ec=:total_ec,total_net=:total_net WHERE payroll_code=:payroll_code');
		$update->execute([':total_monthly'=>$totals['total_monthly'] ?? 0, ':total_gross'=>$totals['total_gross'] ?? 0, ':total_philhealth'=>$totals['total_philhealth'] ?? 0, ':total_pagibig'=>$totals['total_pagibig'] ?? 0, ':total_sss'=>$totals['total_sss'] ?? 0, ':total_ec'=>$totals['total_ec'] ?? 0, ':total_net'=>$totals['total_net'], ':payroll_code'=>trim((string)$payrollCode)]);
		return $totals;
	}
}

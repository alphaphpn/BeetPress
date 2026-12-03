<?php

require_once dirname(__DIR__, 2) . "/lib/cnn.php";

class payrollCRUD extends myDatabase {
	// Single memory variables based on payroll_tbl fieldnames
	public $payroll_id, $payroll_code, $top_employee, $payroll_period, $agency_lgu, $payroll_fund, $office, $address, $responsibility_center, $account_code;
	public $office_head_name, $head_position, $head_sign_date_time;
	public $accountant_name, $accountant_position, $accountant_sign_date_time;
	public $treasurer_name, $treasurer_position, $treasurer_sign_date_time;
	public $agency_head_name, $agency_position, $agency_sign_date_time;
	public $cashier_name, $cashier_position, $cashier_sign_date_time;
	public $total_monthly, $total_month, $total_gross, $total_philhealth;
	public $total_pagibig, $total_sss, $total_ec, $total_net, $date_created;

	// Memory list arrays based on payroll_tbl fieldnames
	public $list_payroll_id = [], $list_payroll_code = [], $list_top_employee = [], $list_payroll_period = [], $list_agency_lgu = [], $list_payroll_fund = [], $list_office = [], $list_address = [], $list_responsibility_center = [], $list_account_code = [];
	public $list_office_head_name = [], $list_head_position = [], $list_head_sign_date_time = [];
	public $list_accountant_name = [], $list_accountant_position = [], $list_accountant_sign_date_time = [];
	public $list_treasurer_name = [], $list_treasurer_position = [], $list_treasurer_sign_date_time = [];
	public $list_agency_head_name = [], $list_agency_position = [], $list_agency_sign_date_time = [];
	public $list_cashier_name = [], $list_cashier_position = [], $list_cashier_sign_date_time = [];
	public $list_total_monthly = [], $list_total_month = [], $list_total_gross = [], $list_total_philhealth = [];
	public $list_total_pagibig = [], $list_total_sss = [], $list_total_ec = [], $list_total_net = [], $list_date_created = [];

	// Constructor
	public function __construct() {
		$this->clearlist_payrollCRUD();
	}

	// Clear all memory list arrays
	public function clearlist_payrollCRUD() {
		$this->list_payroll_id = [];
		$this->list_payroll_code = [];
		$this->list_top_employee = [];
		$this->list_payroll_period = [];
		$this->list_agency_lgu = [];
		$this->list_payroll_fund = [];
		$this->list_office = []; $this->list_address = []; $this->list_responsibility_center = []; $this->list_account_code = [];
		$this->list_office_head_name = [];
		$this->list_head_position = [];
		$this->list_head_sign_date_time = [];
		$this->list_accountant_name = [];
		$this->list_accountant_position = [];
		$this->list_accountant_sign_date_time = [];
		$this->list_treasurer_name = [];
		$this->list_treasurer_position = [];
		$this->list_treasurer_sign_date_time = [];
		$this->list_agency_head_name = [];
		$this->list_agency_position = [];
		$this->list_agency_sign_date_time = [];
		$this->list_cashier_name = [];
		$this->list_cashier_position = [];
		$this->list_cashier_sign_date_time = [];
		$this->list_total_monthly = [];
		$this->list_total_month = [];
		$this->list_total_gross = [];
		$this->list_total_philhealth = [];
		$this->list_total_pagibig = [];
		$this->list_total_sss = [];
		$this->list_total_ec = [];
		$this->list_total_net = [];
		$this->list_date_created = [];
	}

	// Helper method to populate memory lists from fetched rows
	private function populateLists($rows) {
		foreach ($rows as $row) {
			$this->list_payroll_id[] = $row['payroll_id'];
			$this->list_payroll_code[] = $row['payroll_code'];
			$this->list_top_employee[] = $row['top_employee'] ?? '';
			$this->list_payroll_period[] = $row['payroll_period'];
			$this->list_agency_lgu[] = $row['agency_lgu'];
			$this->list_payroll_fund[] = $row['payroll_fund'];
			$this->list_office[] = $row['office'] ?? '';
			$this->list_address[] = $row['address'] ?? '';
			$this->list_responsibility_center[] = $row['responsibility_center'] ?? '';
			$this->list_account_code[] = $row['account_code'] ?? '';
			$this->list_office_head_name[] = $row['office_head_name'];
			$this->list_head_position[] = $row['head_position'];
			$this->list_head_sign_date_time[] = $row['head_sign_date_time'];
			$this->list_accountant_name[] = $row['accountant_name'];
			$this->list_accountant_position[] = $row['accountant_position'];
			$this->list_accountant_sign_date_time[] = $row['accountant_sign_date_time'];
			$this->list_treasurer_name[] = $row['treasurer_name'];
			$this->list_treasurer_position[] = $row['treasurer_position'];
			$this->list_treasurer_sign_date_time[] = $row['treasurer_sign_date_time'];
			$this->list_agency_head_name[] = $row['agency_head_name'];
			$this->list_agency_position[] = $row['agency_position'];
			$this->list_agency_sign_date_time[] = $row['agency_sign_date_time'];
			$this->list_cashier_name[] = $row['cashier_name'];
			$this->list_cashier_position[] = $row['cashier_position'];
			$this->list_cashier_sign_date_time[] = $row['cashier_sign_date_time'];
			$this->list_total_monthly[] = $row['total_monthly'];
			$this->list_total_month[] = $row['total_month'];
			$this->list_total_gross[] = $row['total_gross'];
			$this->list_total_philhealth[] = $row['total_philhealth'];
			$this->list_total_pagibig[] = $row['total_pagibig'];
			$this->list_total_sss[] = $row['total_sss'];
			$this->list_total_ec[] = $row['total_ec'];
			$this->list_total_net[] = $row['total_net'];
			$this->list_date_created[] = $row['date_created'];
		}
	}

	// Load all records as an associative array
	public function loadrecord_payrollCRUD() {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();
			$stmt = $this->cnn->prepare("SELECT * FROM payroll_tbl ORDER BY payroll_id DESC");
			$stmt->execute();
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Load Error: " . $e->getMessage());
			return [];
		}
	}

	// Return total record count efficiently
	public function count_payrollCRUD() {
		try {
			$this->getConnection();
			$stmt = $this->cnn->prepare("SELECT COUNT(*) FROM payroll_tbl");
			$stmt->execute();
			return (int) $stmt->fetchColumn();
		} catch (PDOException $e) {
			error_log("Count Error: " . $e->getMessage());
			return 0;
		}
	}

	// Build and execute the insert using the current connection.
	private function insertPayrollRow($data = []) {
		$insertQuery = "INSERT INTO payroll_tbl SET 
			payroll_code = :payroll_code,
			top_employee = :top_employee,
			payroll_period = :payroll_period,
			agency_lgu = :agency_lgu,
			payroll_fund = :payroll_fund,
			office = :office,
			address = :address,
			responsibility_center = :responsibility_center,
			account_code = :account_code,
			office_head_name = :office_head_name,
			head_position = :head_position,
			head_sign_date_time = :head_sign_date_time,
			accountant_name = :accountant_name,
			accountant_position = :accountant_position,
			accountant_sign_date_time = :accountant_sign_date_time,
			treasurer_name = :treasurer_name,
			treasurer_position = :treasurer_position,
			treasurer_sign_date_time = :treasurer_sign_date_time,
			agency_head_name = :agency_head_name,
			agency_position = :agency_position,
			agency_sign_date_time = :agency_sign_date_time,
			cashier_name = :cashier_name,
			cashier_position = :cashier_position,
			cashier_sign_date_time = :cashier_sign_date_time,
			total_monthly = :total_monthly,
			total_month = :total_month,
			total_gross = :total_gross,
			total_philhealth = :total_philhealth,
			total_pagibig = :total_pagibig,
			total_sss = :total_sss,
			total_ec = :total_ec,
			total_net = :total_net,
			date_created = :date_created";

		$stmt = $this->cnn->prepare($insertQuery);

		$params = [
			':payroll_code'              => trim($data['payroll_code'] ?? $this->payroll_code ?? ''),
			':top_employee'              => trim($data['top_employee'] ?? $this->top_employee ?? ''),
			':payroll_period'            => trim($data['payroll_period'] ?? $this->payroll_period ?? ''),
			':agency_lgu'                => trim($data['agency_lgu'] ?? $this->agency_lgu ?? ''),
			':payroll_fund'              => trim($data['payroll_fund'] ?? $this->payroll_fund ?? ''),
			':office'                    => trim($data['office'] ?? $this->office ?? ''),
			':address'                   => trim($data['address'] ?? $this->address ?? ''),
			':responsibility_center'     => trim($data['responsibility_center'] ?? $this->responsibility_center ?? ''),
			':account_code'              => trim($data['account_code'] ?? $this->account_code ?? ''),
			':office_head_name'          => trim($data['office_head_name'] ?? $this->office_head_name ?? ''),
			':head_position'             => trim($data['head_position'] ?? $this->head_position ?? ''),
			':head_sign_date_time'       => trim($data['head_sign_date_time'] ?? $this->head_sign_date_time ?? ''),
			':accountant_name'           => trim($data['accountant_name'] ?? $this->accountant_name ?? ''),
			':accountant_position'       => trim($data['accountant_position'] ?? $this->accountant_position ?? ''),
			':accountant_sign_date_time' => trim($data['accountant_sign_date_time'] ?? $this->accountant_sign_date_time ?? ''),
			':treasurer_name'            => trim($data['treasurer_name'] ?? $this->treasurer_name ?? ''),
			':treasurer_position'        => trim($data['treasurer_position'] ?? $this->treasurer_position ?? ''),
			':treasurer_sign_date_time'  => trim($data['treasurer_sign_date_time'] ?? $this->treasurer_sign_date_time ?? ''),
			':agency_head_name'          => trim($data['agency_head_name'] ?? $this->agency_head_name ?? ''),
			':agency_position'           => trim($data['agency_position'] ?? $this->agency_position ?? ''),
			':agency_sign_date_time'     => trim($data['agency_sign_date_time'] ?? $this->agency_sign_date_time ?? ''),
			':cashier_name'              => trim($data['cashier_name'] ?? $this->cashier_name ?? ''),
			':cashier_position'          => trim($data['cashier_position'] ?? $this->cashier_position ?? ''),
			':cashier_sign_date_time'    => trim($data['cashier_sign_date_time'] ?? $this->cashier_sign_date_time ?? ''),
			':total_monthly'             => (float) ($data['total_monthly'] ?? $this->total_monthly ?? 0),
			':total_month'               => (int) ($data['total_month'] ?? $this->total_month ?? 0),
			':total_gross'               => (float) ($data['total_gross'] ?? $this->total_gross ?? 0),
			':total_philhealth'          => (float) ($data['total_philhealth'] ?? $this->total_philhealth ?? 0),
			':total_pagibig'             => (float) ($data['total_pagibig'] ?? $this->total_pagibig ?? 0),
			':total_sss'                 => (float) ($data['total_sss'] ?? $this->total_sss ?? 0),
			':total_ec'                  => (float) ($data['total_ec'] ?? $this->total_ec ?? 0),
			':total_net'                 => (float) ($data['total_net'] ?? $this->total_net ?? 0),
			':date_created'              => $data['date_created'] ?? $this->date_created ?? date('Y-m-d')
		];

		return $stmt->execute($params);
	}

	// Insert new payroll record (can accept an associative array or use class properties)
	public function insert_payrollCRUD($data = []) {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();

			return $this->insertPayrollRow($data);
		} catch (PDOException $e) {
			error_log("Insert Error: " . $e->getMessage());
			return false;
		}
	}

	// Create a payroll record with a generated YYYYMMDD#### code.
	// GET_LOCK serializes saves for the current day, while the existence check
	// also protects against codes created before this generator was introduced.
	public function create_payrollCRUD($data = []) {
		$this->clearlist_payrollCRUD();
		$this->getConnection();

		$datePart = date('Ymd');
		$lockName = 'payroll_code_lock_' . $datePart;
		$lockStatement = $this->cnn->prepare("SELECT GET_LOCK(:lock_name, 10)");
		$lockStatement->execute([':lock_name' => $lockName]);
		$hasLock = (int) $lockStatement->fetchColumn() === 1;

		try {
			if (!$hasLock) {
				throw new RuntimeException('Unable to generate a payroll code right now. Please try again.');
			}

			$maxStatement = $this->cnn->prepare("SELECT MAX(CAST(SUBSTRING(payroll_code, 9, 4) AS UNSIGNED)) FROM payroll_tbl WHERE payroll_code LIKE :prefix");
			$maxStatement->execute([':prefix' => $datePart . '%']);
			$sequence = (int) $maxStatement->fetchColumn() + 1;

			do {
				if ($sequence > 9999) {
					throw new RuntimeException('The daily payroll code limit has been reached.');
				}

				$payrollCode = $datePart . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
				$checkStatement = $this->cnn->prepare("SELECT payroll_id FROM payroll_tbl WHERE payroll_code = :payroll_code LIMIT 1");
				$checkStatement->execute([':payroll_code' => $payrollCode]);
				$codeExists = $checkStatement->fetchColumn() !== false;
				$sequence++;
			} while ($codeExists);

			$data['payroll_code'] = $payrollCode;
			if (empty($data['date_created'])) {
				$data['date_created'] = date('Y-m-d');
			}

			if (!$this->insertPayrollRow($data)) {
				throw new RuntimeException('Unable to save the new payroll record.');
			}

			$newId = (int) $this->cnn->lastInsertId();
			$recordStatement = $this->cnn->prepare("SELECT * FROM payroll_tbl WHERE payroll_id = :payroll_id LIMIT 1");
			$recordStatement->execute([':payroll_id' => $newId]);
			$record = $recordStatement->fetch(PDO::FETCH_ASSOC);

			return $record ?: true;
		} finally {
			if ($hasLock) {
				$releaseStatement = $this->cnn->prepare("SELECT RELEASE_LOCK(:lock_name)");
				$releaseStatement->execute([':lock_name' => $lockName]);
			}
		}
	}

	// Read all data into memory list arrays
	public function list_payrollCRUD() {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();

			$stmt = $this->cnn->prepare("SELECT * FROM payroll_tbl ORDER BY payroll_id DESC");
			$stmt->execute();
			$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			if (count($rows) > 0) {
				$this->populateLists($rows);
				return true;
			}
			return false;
		} catch (PDOException $e) {
			error_log("List Error: " . $e->getMessage());
			return false;
		}
	}

	// Exact search by payroll_id or payroll_code
	public function Search_payrollCRUD($search) {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();

			$selectQuery = "SELECT * FROM payroll_tbl WHERE payroll_id = :search OR payroll_code = :search";
			$stmt = $this->cnn->prepare($selectQuery);
			$stmt->bindParam(':search', $search);
			$stmt->execute();
			$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			if (count($rows) > 0) {
				$this->populateLists($rows);
				return true;
			}
			return false;
		} catch (PDOException $e) {
			error_log("Search Error: " . $e->getMessage());
			return false;
		}
	}

	// Wildcard filter across key text columns (code, period, agency, fund)
	public function Filter_payrollCRUD($filter) {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();

			$keyword = '%' . trim($filter) . '%';

			$selectQuery = "SELECT * FROM payroll_tbl 
							WHERE payroll_code LIKE :kw 
							   OR top_employee LIKE :kw 
							   OR payroll_period LIKE :kw 
							   OR agency_lgu LIKE :kw 
							   OR payroll_fund LIKE :kw";
			$stmt = $this->cnn->prepare($selectQuery);
			$stmt->bindParam(':kw', $keyword);
			$stmt->execute();
			$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			if (count($rows) > 0) {
				$this->populateLists($rows);
				return true;
			}
			return false;
		} catch (PDOException $e) {
			error_log("Filter Error: " . $e->getMessage());
			return false;
		}
	}

	// Update record by payroll_id
	public function update_payrollCRUD($payroll_id, $data = []) {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();

			$updateQuery = "UPDATE payroll_tbl SET 
				payroll_code = :payroll_code,
				top_employee = COALESCE(:top_employee, top_employee),
				payroll_period = :payroll_period,
				agency_lgu = :agency_lgu,
				payroll_fund = :payroll_fund,
				office = :office,
				address = :address,
				responsibility_center = :responsibility_center,
				account_code = :account_code,
				office_head_name = :office_head_name,
				head_position = :head_position,
				head_sign_date_time = :head_sign_date_time,
				accountant_name = :accountant_name,
				accountant_position = :accountant_position,
				accountant_sign_date_time = :accountant_sign_date_time,
				treasurer_name = :treasurer_name,
				treasurer_position = :treasurer_position,
				treasurer_sign_date_time = :treasurer_sign_date_time,
				agency_head_name = :agency_head_name,
				agency_position = :agency_position,
				agency_sign_date_time = :agency_sign_date_time,
				cashier_name = :cashier_name,
				cashier_position = :cashier_position,
				cashier_sign_date_time = :cashier_sign_date_time,
				total_monthly = :total_monthly,
				total_month = :total_month,
				total_gross = :total_gross,
				total_philhealth = :total_philhealth,
				total_pagibig = :total_pagibig,
				total_sss = :total_sss,
				total_ec = :total_ec,
				total_net = :total_net,
				date_created = :date_created
				WHERE payroll_id = :payroll_id";

			$stmt = $this->cnn->prepare($updateQuery);

			$params = [
				':payroll_id'                => (int) $payroll_id,
				':payroll_code'              => trim($data['payroll_code'] ?? $this->payroll_code ?? ''),
				':top_employee'              => array_key_exists('top_employee', $data)
					? trim((string) $data['top_employee'])
					: (isset($this->top_employee) ? trim((string) $this->top_employee) : null),
				':payroll_period'            => trim($data['payroll_period'] ?? $this->payroll_period ?? ''),
				':agency_lgu'                => trim($data['agency_lgu'] ?? $this->agency_lgu ?? ''),
				':payroll_fund'              => trim($data['payroll_fund'] ?? $this->payroll_fund ?? ''),
				':office'                    => trim($data['office'] ?? $this->office ?? ''),
				':address'                   => trim($data['address'] ?? $this->address ?? ''),
				':responsibility_center'     => trim($data['responsibility_center'] ?? $this->responsibility_center ?? ''),
				':account_code'              => trim($data['account_code'] ?? $this->account_code ?? ''),
				':office_head_name'          => trim($data['office_head_name'] ?? $this->office_head_name ?? ''),
				':head_position'             => trim($data['head_position'] ?? $this->head_position ?? ''),
				':head_sign_date_time'       => trim($data['head_sign_date_time'] ?? $this->head_sign_date_time ?? ''),
				':accountant_name'           => trim($data['accountant_name'] ?? $this->accountant_name ?? ''),
				':accountant_position'       => trim($data['accountant_position'] ?? $this->accountant_position ?? ''),
				':accountant_sign_date_time' => trim($data['accountant_sign_date_time'] ?? $this->accountant_sign_date_time ?? ''),
				':treasurer_name'            => trim($data['treasurer_name'] ?? $this->treasurer_name ?? ''),
				':treasurer_position'        => trim($data['treasurer_position'] ?? $this->treasurer_position ?? ''),
				':treasurer_sign_date_time'  => trim($data['treasurer_sign_date_time'] ?? $this->treasurer_sign_date_time ?? ''),
				':agency_head_name'          => trim($data['agency_head_name'] ?? $this->agency_head_name ?? ''),
				':agency_position'           => trim($data['agency_position'] ?? $this->agency_position ?? ''),
				':agency_sign_date_time'     => trim($data['agency_sign_date_time'] ?? $this->agency_sign_date_time ?? ''),
				':cashier_name'              => trim($data['cashier_name'] ?? $this->cashier_name ?? ''),
				':cashier_position'          => trim($data['cashier_position'] ?? $this->cashier_position ?? ''),
				':cashier_sign_date_time'    => trim($data['cashier_sign_date_time'] ?? $this->cashier_sign_date_time ?? ''),
				':total_monthly'             => (float) ($data['total_monthly'] ?? $this->total_monthly ?? 0),
				':total_month'               => (int) ($data['total_month'] ?? $this->total_month ?? 0),
				':total_gross'               => (float) ($data['total_gross'] ?? $this->total_gross ?? 0),
				':total_philhealth'          => (float) ($data['total_philhealth'] ?? $this->total_philhealth ?? 0),
				':total_pagibig'             => (float) ($data['total_pagibig'] ?? $this->total_pagibig ?? 0),
				':total_sss'                 => (float) ($data['total_sss'] ?? $this->total_sss ?? 0),
				':total_ec'                  => (float) ($data['total_ec'] ?? $this->total_ec ?? 0),
				':total_net'                 => (float) ($data['total_net'] ?? $this->total_net ?? 0),
				':date_created'              => array_key_exists('date_created', $data)
					? (trim((string) $data['date_created']) !== '' ? $data['date_created'] : null)
					: ($this->date_created ?? date('Y-m-d'))
			];

			return $stmt->execute($params);
		} catch (PDOException $e) {
			error_log("Update Error: " . $e->getMessage());
			return false;
		}
	}

	// Delete record by payroll_id
	public function Delete_payrollCRUD($payroll_id) {
		try {
			$this->clearlist_payrollCRUD();
			$this->getConnection();

			$deleteQuery = "DELETE FROM payroll_tbl WHERE payroll_id = :payroll_id";
			$stmt = $this->cnn->prepare($deleteQuery);
			$stmt->bindValue(':payroll_id', (int) $payroll_id, PDO::PARAM_INT);
			$stmt->execute();

			return $stmt->rowCount() > 0;
		} catch (PDOException $e) {
			error_log("Delete Error: " . $e->getMessage());
			return false;
		}
	}
}

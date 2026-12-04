<?php
	if (isset($_POST['profileidx']) && isset($_POST['employeeidx']) && isset($_POST['idtypex']) && isset($_POST['idnumberx'])) {
		$profileidx = $_POST['profileidx'];
		$employeeidx = $_POST['employeeidx'];
		$idtypex = $_POST['idtypex'];
		$idnumberx = $_POST['idnumberx'];

		$amountx = isset($_POST['amountx']) ? trim($_POST['amountx']) : '0';
		if ($amountx === '') {
			$amountx = '0';
		}
		if (!is_numeric($amountx) || (float) $amountx < 0) {
			echo 'Invalid Amount';
			return false;
		}

		$scheduletypex = isset($_POST['schedule_typex']) ? trim($_POST['schedule_typex']) : '';
		$allowedScheduleTypes = array('', 'Monthly', 'Quarterly', 'Bi-Monthly', 'Weekly');
		if (!in_array($scheduletypex, $allowedScheduleTypes, true)) {
			echo 'Invalid Schedule Type';
			return false;
		}

		if (session_status() === PHP_SESSION_NONE) {
			@session_start();
		}
		$createdby = isset($_SESSION['d2s8wu_uname']) ? trim($_SESSION['d2s8wu_uname']) : '';

		// Adjust the path to your index.php depending on where lib/get-employee-ids.php is located
		require_once "index.php";
		$personIDInfo1 = new clssPersonsIDies();

		// Execute the insert once and check its return value directly to prevent double-insertions
		if ( $personIDInfo1->insert_clssPersonsIDies($profileidx,$employeeidx,$idtypex,$idnumberx,$amountx,$scheduletypex,$createdby) ) {
			echo 'Success';
			return true;
		} else {
			echo 'Already Exist!';
			return false;
		}
	}
?>

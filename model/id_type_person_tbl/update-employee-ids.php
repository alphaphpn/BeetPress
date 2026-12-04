<?php
	if (isset($_POST['autoidtype']) && isset($_POST['idtypex']) && isset($_POST['idnumberx'])) {
		$autoidtype = $_POST['autoidtype'];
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
		$modifiedby = isset($_SESSION['d2s8wu_uname']) ? trim($_SESSION['d2s8wu_uname']) : '';

		// Adjust the path to your index.php depending on where lib/get-employee-ids.php is located
		require_once "index.php";
		$personIDInfo1 = new clssPersonsIDies();

		if ( $personIDInfo1->Update_clssPersonsIDies($autoidtype,$idtypex,$idnumberx,$amountx,$scheduletypex,$modifiedby) ) {
			echo 'Success';
			return true;
		} else {
			echo 'Unable to update: ID type already exists or record not found.';
			return false;
		}
	}
?>

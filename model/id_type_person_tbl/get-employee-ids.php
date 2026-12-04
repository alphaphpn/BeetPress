<?php
// Make sure to include any necessary database connections or session starts here if required by your model

if (isset($_POST['profileid']) && isset($_POST['employeeid'])) {
	$profileautoid_oo = $_POST['profileid'];
	$employeeid_oo = $_POST['employeeid'];
	$withdetails = isset($_POST['withdetails']) && $_POST['withdetails'] === '1';

	// Adjust the path to your index.php depending on where lib/get-employee-ids.php is located
	require_once "index.php"; 
	$personIDInfo1 = new clssPersonsIDies();
	
	if ( $personIDInfo1->Search_clssPersonsIDies($profileautoid_oo, $employeeid_oo) ) {
		$personIDInfo1->Search_clssPersonsIDies($profileautoid_oo, $employeeid_oo);

		for ($i = 0; $i < count($personIDInfo1->list_autoidtypekk); $i++) {
			$autoidtypeoo1 = $personIDInfo1->list_autoidtypekk[$i];
			$idtypeoo1 = $personIDInfo1->list_idtypekk[$i];
			$idnumberoo1 = $personIDInfo1->list_idnumberkk[$i];
			$amountoo1 = isset($personIDInfo1->list_amountkk[$i]) ? $personIDInfo1->list_amountkk[$i] : 0;
			$scheduletypeoo1 = isset($personIDInfo1->list_scheduletypekk[$i]) ? $personIDInfo1->list_scheduletypekk[$i] : '';

			if ($withdetails) {
				$idtypeattr = htmlspecialchars($idtypeoo1, ENT_QUOTES, 'UTF-8');
				$idnumberattr = htmlspecialchars($idnumberoo1, ENT_QUOTES, 'UTF-8');
				$scheduletypeattr = htmlspecialchars($scheduletypeoo1, ENT_QUOTES, 'UTF-8');

				echo '<tr>';
					echo '<td class="align-middle">'.htmlspecialchars($idtypeoo1, ENT_QUOTES, 'UTF-8').'</td>';
					echo '<td class="align-middle">'.htmlspecialchars($idnumberoo1, ENT_QUOTES, 'UTF-8').'</td>';
					echo '<td class="align-middle text-end">'.number_format((float) $amountoo1, 2).'</td>';
					echo '<td class="align-middle">'.htmlspecialchars($scheduletypeoo1, ENT_QUOTES, 'UTF-8').'</td>';
					echo '<td class="text-center align-middle text-nowrap">'
						.'<button type="button" class="btn btn-sm text-primary p-0 border-0 me-2" style="font-size: 0.8rem;" onclick="editIdRow(this)"'
						.' data-autoidtype="'.(int) $autoidtypeoo1.'"'
						.' data-idtype="'.$idtypeattr.'"'
						.' data-idnumber="'.$idnumberattr.'"'
						.' data-amount="'.htmlspecialchars((string) $amountoo1, ENT_QUOTES, 'UTF-8').'"'
						.' data-schedule-type="'.$scheduletypeattr.'">Edit</button>'
						.'<button type="button" class="btn btn-sm text-danger p-0 border-0" style="font-size: 1.2rem; line-height: 1;" title="Delete" onclick="deleteRow(this,'.(int) $autoidtypeoo1.')">&times;</button>'
						.'</td>';
				echo '</tr>';
			} else {
				echo '<tr>';
					echo '<td>'.htmlspecialchars($idtypeoo1, ENT_QUOTES, 'UTF-8').'</td>';
					echo '<td>'.htmlspecialchars($idnumberoo1, ENT_QUOTES, 'UTF-8').'</td>';
					echo '<td class="text-center align-middle"><button type="button" class="btn btn-sm text-danger p-0 border-0" style="font-size: 1.2rem; line-height: 1;" onclick="deleteRow(this,'.(int) $autoidtypeoo1.')">A-</button></td>';
				echo '</tr>';
			}
		}
	} else {
		$colspan = $withdetails ? 5 : 3;
		echo '<tr><td colspan="'.$colspan.'" class="text-center">No existing IDs found.</td></tr>';
	}
}
?>

<?php
header('Content-Type: application/json'); if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['d2s8wu_ustat']) || $_SESSION['d2s8wu_ustat']!=1 || $_SESSION['d2s8wu_verified']!=1 || $_SESSION['d2s8wu_xdel']!=0 || !in_array((int)($_SESSION['d2s8wu_ulevel']??0),[1,2,15,16,17],true)) { echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit; }
require_once __DIR__.'/index.php'; $id=(int)($_POST['payroll_sub_id']??0); $code=trim((string)($_POST['payroll_code']??''));
try{$m=new payrollSubCRUD();if(!$id||$code===''||!$m->delete_payrollSubCRUD($id,$code))throw new RuntimeException();$totals=$m->syncPayrollTotals($code);echo json_encode(['status'=>'success','message'=>'Employee removed from payroll.','totals'=>$totals]);}catch(Throwable $e){error_log($e->getMessage());echo json_encode(['status'=>'error','message'=>'Unable to delete employee payroll record.']);}

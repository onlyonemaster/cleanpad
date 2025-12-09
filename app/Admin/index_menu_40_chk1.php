<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
if ($member[mb_level]<10)
    alert('최고관리자만 접근 가능합니다.');
	
	if($mb_chk1==1) { $wt_chk1=0; } else  { $wt_chk1=1; }

			
			
			$sqlsss = " update app_withdraw
				set 
					mb_chk1 = '$wt_chk1'

				where wt_no = '$wt_no' ";
			
			sql_query($sqlsss);
			
			alert('체크 상태를 변경했습니다.');
	
?>
<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
if ($member[mb_level]<10)
    alert('최고관리자만 접근 가능합니다.');

	if(!$mb_chk3) {
		$sqlsss = " update g5_member
			set 
				mb_chk3 = '1'	

			where mb_id = '$mb_id' ";
		sql_query($sqlsss);
		
		alert('데일리 중지 상태로 변경했습니다.');
	
	} else if($mb_chk3=='1') {
		$sqlsss = " update g5_member
			set 
				mb_chk3 = ''	

			where mb_id = '$mb_id' ";
		sql_query($sqlsss);
	
	}
	
	alert('데일리 중지에서 해제 되었습니다.');
?>
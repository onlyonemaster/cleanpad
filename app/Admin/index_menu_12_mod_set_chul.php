<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
if ($member[mb_level]<10)
    alert('최고관리자만 접근 가능합니다.');

	
		$sqlsss = " update g5_member
			set 
				mb_chul_pass = 'On'	

			where mb_id = '$mb_id' ";
		sql_query($sqlsss);
		
		alert('출금가능 상태로 변경했습니다.');
	
	
	
?>
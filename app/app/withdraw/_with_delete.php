<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../../bbs/login.php');
//if($member[mb_level] < 10) goto_url('../../');


if ($sd_no) {
   
	
	$sql = " delete from app_withdraw
		
		where sd_no = '$sd_no' ";              
	sql_query($sql);
	
	//
	//$sqls = " update g5_member
	//	set 
	//		mb_8 = ''
	//	where mb_id = '$member[mb_id]' ";              
	//sql_query($sqls);
		
			
		 alert('출금신청를 취소하였습니다.');
		
 
	} else { 
	 alert('정보가 없습니다.');
	 
	}?>
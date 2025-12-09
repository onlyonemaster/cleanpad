<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../../bbs/login.php');
//if($member[mb_level] < 10) goto_url('../../');


if ($od_no) {
   

		 
	
	//$sql = " delete from aleo_order
		
	//	where od_no = '$od_no' ";              
	//sql_query($sql);
	
	//
	$sqls = " update g5_member
		set 
			mb_8 = ''
		where mb_id = '$member[mb_id]' ";              
	//sql_query($sqls);
		
			
		 alert('구매신청을 다시 시작합니다.!', '/app/pack/');
		
 
	} else { 
	 alert('구매정보가 없습니다.');
	 
	}?>
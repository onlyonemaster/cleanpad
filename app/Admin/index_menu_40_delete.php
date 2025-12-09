<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../../bbs/login.php');
//if($member[mb_level] < 10) goto_url('../../');


if ($wt_no) {
   
	$sql = "INSERT INTO app_withdraw_delete (wt_no, mb_id, wt_datetime, wt_kum, wt_susu, wt_sil_kum, wt_ipkum, sp_kum, wt_bank, wt_bank_no, wt_bank_ju, wt_ok, wt_gubun, sd_id)
			SELECT wt_no, mb_id, wt_datetime, wt_kum, wt_susu, wt_sil_kum, wt_ipkum, sp_kum, wt_bank, wt_bank_no, wt_bank_ju, wt_ok, wt_gubun, sd_id FROM app_withdraw 
			where wt_no = '$wt_no' ";              
	sql_query($sql);
	
	$sql = " delete from app_withdraw
		
		where wt_no = '$wt_no' ";              
	sql_query($sql);
	

		 alert('출금을 취소하였습니다.');
		
 
	} else { 
	 alert('출금정보가 없습니다.');
	 
	}?>
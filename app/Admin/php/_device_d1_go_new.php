<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');
	
	$data=sql_fetch("select * from aleonet_order where od_no = '$od_no' ");
	$new_chu_sd=$data[od_pack]*50000;
	$CHU=sql_fetch("select mb_chu, mb_name from aleonet_member where mb_id = '$data[mb_id]' ");
	

	if($od_no) {   // 직추천수당 20 %

		$key="sd_datetime,          mb_id,         mb_memo,    bmb_id,         sd_kum,    rem_sd_kum,      sd_paid_sum,  sd_modify_kum,   admin_id,     sd_code,      sd_memo,	          sd_tag,      sd_pay_date";
		$value="'$data[od_date]', '$CHU[mb_chu]', '$mb_memo',  '$data[mb_id]', '$chu_sd', '$new_chu_sd',  '$chu_osum',  '$chu_rate',    '$data[od_won]', 'DV new', '$data[od_pack]', '$data[od_no]', '$sd_pay_date' ";
		$query="insert into aleonet_sudang_d1_400 ($key) values ($value)";
		$result=sql_query($query,false);

		$key="sd_datetime,            mb_id,         mb_memo,   bmb_id,         sd_kum,     rem_sd_kum,      sd_paid_sum,  sd_modify_kum,   admin_id,       sd_code,        sd_memo,	          sd_tag,      sd_pay_date";
		$value="'$data[od_date]', '$data[od_chu]', '$mb_memo',  '$data[mb_id]', '$chu_sd', '$new_chu_sd',  '$chu_osum',  '$chu_rate',    '$data[od_won]', 'DV new', '$data[od_pack]', '$data[od_no]', '$sd_pay_date' ";
		$query="insert into aleonet_sudang_d1_400 ($key) values ($value)";
		$result=sql_query($query,false);
	}
		
	
			alert('추천수당을 배당하였습니다.');
			
			//"); //opener.parent.location.reload();//window.close();
			//goto_url('_900_sudang.php');
			

?>
<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
//if ($is_admin != 'super' ||)
if ($member[mb_level]<7)	
    alert('최고관리자만 접근 가능합니다.');
	
	
	
	//추천 초기화
	//$sql = " delete from at_sudang22 ";              
	//sql_query($sql);
	
	if($od_no && $mb_id) {
			
		$data=sql_fetch("select * from aleonet_order where od_no = '$od_no'");
		$mbm=sql_fetch("select * from g5_member where mb_id = '$mb_id'");
	
		$od_confirm = date("Y-m-d H:i:s", strtotime("now"));
		//시작일 
		$od_stdate = date("Y-m-d H:i:s", strtotime("+1 day"));
				
		//365일 후 날짜 구하기
		$timestamp = strtotime("+270 days");
		$od_endate = date("Y-m-d", $timestamp);

		$sqlsss = " update ai_order
			set 
				od_ok = 'ok',				
				od_confirm = '$od_confirm',
				od_stdate = '$od_stdate',
				od_endate = '$od_endate'
			where od_no = '$od_no' ";
		sql_query($sqlsss);
	
		/* //// 회원 TP 매출 합산
		$mb_od = sql_fetch("select sum(od_pack) as sum_pack from aleonet_order where mb_id = '$mbm[mb_id]' and od_ok = 'ok' ");
		$my_tpsum = $mb_od[sum_pack];
		
		//$tp_mysum=0;
		$tp_mysum=$my_odsum+$od_pack;
		$date = date("Ymd");
		if($tp_mysum>0) { 
			$sqlss = " update aleo_member
				set 
					mb_mysum = '$my_tpsum'

				where mb_id = '$mbm[mb_id]' ";
			sql_query($sqlss);
		}
		*/
		alert('승인을 완료했습니다.');
	}

	alert('다시 확인하세요.');
	//include('./_ab_sum_update.php');
			
?>
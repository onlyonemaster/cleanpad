<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
//if ($is_admin != 'super')
//    alert('최고관리자만 접근 가능합니다.');

	//$now_datetime = date("Y-m-d", time());
	
	///////////////////////////////////////////동일한 데이터(od_id) 중복 삭제
	//$sql = "delete from asdm_mgm_mbsum ";              
	//sql_query($sql);
	
	//$sql = "delete from asdm_mgm_mbpv ";              
	//sql_query($sql);
	
	// 매출자료 불러서 배정하기
	//$ord=sql_fetch("select mb_id, od_krw, od_datetime, od_pumcode, od_pv from asdm_shop_order where od_no = '$od_no'");
	//$sql = sql_query("select * from asdm_shop_order where od_ok = 'ok' and left(od_datetime,10) >= '$start_date' and left(od_datetime,10) <= '$too_date' "); 
	$sql = sql_query("select * from aleo_order where od_ok = 'ok' ");
	for ($i=0; $data=sql_fetch_array($sql); $i++) {	
		
		$mb=sql_fetch("select * from g5_member where mb_id = '$data[mb_id]'");

		//tp 추천레그 리더쉽 보너스 배정
		$chu_up_id = $mb[mb_chu];
		$od_od_pack = $data[od_pack];
		//$od_od_pv = $data[od_pv];

		$k=1;
		$chu_step =1;

		do {

			$CHUP=sql_fetch("select * from g5_member where mb_id = '$chu_up_id'");			
			
			if($data[od_pack]>0) {
				$key="lst_od_no,        lst_od_date,              lst_od_pack,       mb_id,      bmb_id,         bmbid_step,   	  lst_memo,     mgm_date ";
				$value="'$data[od_no]',  '$data[od_datetime]',   '$od_od_pack',  '$chu_up_id',  '$data[mb_id]',  '$chu_step',  '$lst_memo',   '$too_date' ";
				$query="insert into aleo_up_odpack ($key) values ($value)";
				$result=sql_query($query,false);
				if($result){				}
			}
			
						
			
			/*$sqls = " update aleo_order
						set 
							od_ok_od	= 'ok',
							od_ok_pv	= 'ok'
							
						where od_no = '$data[od_no]' ";              
			sql_query($sqls);*/

			$chu_step++;
			$chu_up_id = $CHUP[mb_chu];
			
			if($chu_up_id == 'ath7') $chu_step = 0;
			if($chu_up_id == '') $chu_step = 0;
			
		} while($chu_step > 0); 
	}	
	

	alert('작업을 완료하였습니다.');
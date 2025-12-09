<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
//if ($is_admin != 'super' ||)
if ($member[mb_level]<7)	
    alert('최고관리자만 접근 가능합니다.');
	
	$too_date = date("Y-m-d", time()); 
	
	//동일한 날짜 중복 삭제
	$sql = " delete from ai_token_m1 where sd_date = '$too_date'";              
	sql_query($sql);

	//채굴 시작일 <= 오늘 && 채굴 종료일 >= 오늘 :: 오늘에 해당하는 채굴오더를 부르기
	$sql = sql_query("select * from ai_order where od_stdate <= '$too_date' and od_endate >= '$too_date' and od_ok = 'ok' "); // 
	$cnt=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {

		$sd_code = 'EDT Daily'; 
			
			
			if($data[od_daily] >0) {
			
				$key="sd_date,        mb_id,          sd_kum,             sd_code,    sd_tag         ";
				$value="'$too_date', '$data[mb_id]', '$data[od_daily]',  '$sd_code',  '$data[od_no]' ";
				$query="insert into ai_token_m1 ($key) values ($value)";
				$result=sql_query($query,false);			
			} 
		
	}  // for 종료
	
	alert('EDT 데일리를 배정하였습니다.');

	
<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
//if ($member[mb_level]<10)
 //   alert('최고관리자만 접근 가능합니다.');
	
	//추천 초기화
	//$sql = " delete from at_sudang22 ";              
	//sql_query($sql);
	/*
	$too_date = date("Y-m-d", time());
	
	if($config[cf_7]==0) $yoil_k='일요일';
	if($config[cf_7]==1) $yoil_k='월요일';
	if($config[cf_7]==2) $yoil_k='화요일';
	if($config[cf_7]==3) $yoil_k='수요일';
	if($config[cf_7]==4) $yoil_k='목요일';
	if($config[cf_7]==5) $yoil_k='금요일';
	if($config[cf_7]==6) $yoil_k='토요일';
	
	$yoil = date('w', strtotime($too_date));
	if($yoil <> $config[cf_7]) alert('출금신청 신청일시는 '.$yoil_k.'부터 '$config[cf_8].'시 부터 '.$config[cf_9].'시 까지 입니다. ');
		
	$m_time = date("H");
	if($m_time < $config[cf_8] || $m_time >= $config[cf_9])  alert('출금신청 시간은 '.$config[cf_8].'시 부터 '.$config[cf_9].'시 까지 입니다.');
	*/
	if($cs_no) {
			
	
		//오더승인
		$sql = " update dmc_chu_usd
			set 	
				cs_gubun = 'cash'
			where cs_no = '$cs_no' ";
		sql_query($sql);
		

		
	}

	alert('현금지급 신청을 완료했습니다.');
			
?>
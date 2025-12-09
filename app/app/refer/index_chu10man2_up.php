<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
//if ($member[mb_level]<10)
  //  alert('최고관리자만 접근 가능합니다.');
	
	//추천 초기화
	//$sql = " delete from at_sudang22 ";              
	//sql_query($sql);
	
	if($cs_no && $kum) {
			
	
		//오더승인
		$sql = " update dmc_chu_usd
			set 	
				cs_gubun = 'asset'
			where cs_no = '$cs_no' ";
		sql_query($sql);
		
		$too_datetime = date("Y-m-d H:i:s", time());
	
		$cs_asset_in = $kum*25;
		
		$key="cs_datetime,       mb_id,     cs_asset_in,    cs_mb_no,    cs_balance,    cs_memo ";
		$value="'$too_datetime', '$mb_id', '$cs_asset_in', '$cs_no', '$cs_balance', 'chusd' ";
		$query1="insert into dm_asset_in ($key) values ($value)";
		$result=sql_query($query1,false);
		if($result){
			//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
			
			//$mb_asset = $member[mb_asset] + $cs_asset_in;
			
			$sql = " update dmc_cashop_in_1st
				set 
					cs_ok = 'ok'

				where cs_no = '$DMC[cs_no]' ";
			sql_query($sql);
			
		}
		
	}

	alert('재테크 신청을 완료했습니다.');
			
?>
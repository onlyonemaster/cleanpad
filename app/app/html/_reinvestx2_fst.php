<?php
include_once('./_common.php');
if(!$lang) $lang='ko_KR';
//include_once('/lang/'.$lang.'.php');
if(!$member[mb_id]) goto_url('../bbs/login.php');	
include('./_balance_mb.php');

//$m_time = date("YmdH");
//if($m_time >= '2023070911' && $m_time < '2023070922')  alert('7월 9일 오전 11시 정각부터 오후 10시 정각까지 시스템 고도화 작업으로 회원 로그인을 차단중입니다.', './_notice.html');	

?>
<?php if (!defined("_INDEX_")) { ?>

<?php }  /*인덱스에서 사용하지 않음*/ ?>

<?php
		
		$DMC=sql_fetch("select * from dmc_cashop_in_1st where cs_no = '$cs_no' and cs_ok = '' ");
		$MB=sql_fetch("select * from g5_member where mb_id = '$DMC[mb_id]' ");

		//if($DMC[cs_cash_in] > 0 ) alert('캐시포인트가 없습니다!'); //숫자가 초과되었습니다.
		
		//회원등록
		$cs_datetime = date("Y-m-d H:i:s", time());
		
		if($DMC[cs_cash_in] > 0 ) { 
			
			/*
			$cs_cash_out = $DMC[cs_cash_in];
			$key="cs_datetime,       mb_id,          cs_cash_out,     cs_mb_no,     cs_balance,    cs_memo ";
			$value="'$cs_datetime', '$DMC[mb_id]', '$cs_cash_out',  '$DMC[cs_no]', '$cs_balance',  '2x' ";
			$query1="insert into dmc_cash_out ($key) values ($value)";
			$result=sql_query($query1,false);
			if(!$result){
				//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
			} */
			
			$cs_asset_in = $DMC[cs_cash_in]*2.5;
			$key="cs_datetime,       mb_id,         cs_asset_in,    cs_mb_no,    cs_balance,    cs_memo ";
			$value="'$cs_datetime', '$DMC[mb_id]', '$cs_asset_in', '$DMC[cs_no]', '$cs_balance', '1st 2x' ";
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
			
			
			/*
			// 직추천 캐시 증정
			if($MB[mb_chu]) {
				
				// 추천인 레벨찾기
				$CRINn = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in where mb_id = '$member[mb_id]' ");
				$CRINCn = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in_c10 where mb_id = '$member[mb_id]' ");
				$CROTn = sql_fetch("select SUM(cs_asset_out) as dd from dm_asset_out where mb_id = '$member[mb_id]' ");
				$MY_ASST = $CRINn[dd] + $CRINnC[dd] - $CROTn[dd];
				
				// 레벨 계산
				if($MY_ASST >= 3900 && $MY_ASST 	< 9900)  	{ $My_Level = 1; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 9900 && $MY_ASST 	< 19900) 	{ $My_Level = 2; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 19900 && $MY_ASST 	< 60000) 	{ $My_Level = 3; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				
				if($MY_ASST >= 60000 && $MY_ASST 	< 100000) 	{ $My_Level = 4; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 100000 && $MY_ASST 	< 200000) 	{ $My_Level = 5; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				
				if($MY_ASST >= 200000 && $MY_ASST 	< 440000) 	{ $My_Level = 6; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 440000 && $MY_ASST 	< 880000) 	{ $My_Level = 7; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 880000 && $MY_ASST 	< 2640000) 	{ $My_Level = 8; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 2640000  ) 					    { $My_Level = 9; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				{ $My_Level = 0; $weeky = 0; }
				
				if($My_Level == 1 || $My_Level == 2) {  $rm_rate = 0.02; } else 
				if($My_Level == 3 || $My_Level == 4) {  $rm_rate = 0.025; } else 
				if($My_Level >= 5 && $My_Level <= 8) {  $rm_rate = 0.035; } else 
				if($My_Level == 9) {  $rm_rate = 0.03; } else  { $rm_rate = 0; }
				
				$chu_cs_cash_in = $DMC[cs_cash_in] * $rm_rate;
								
				$key="cs_datetime,       mb_id,        cs_cash_in,	       cs_shop_in,	  cs_daily_in,	 cs_balance,	      cs_memo,      cs_od_no,     cs_mb_no  ";
				$value="'$cs_datetime', '$MB[mb_chu]', '$chu_cs_cash_in',  '$rm_rate',   '$dddddd',     '$DMC[cs_cash_in]',  '$MB[mb_id]',  '100',       '$My_Level'  "; 
				$query1="insert into dmc_cashop_in ($key) values ($value)";
				$result=sql_query($query1,false);
				if(!$result){
					//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
			}
			*/
			
			
			
		}
			
			//}

			//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
			
			
			
		
		alert('Processed successfully!', '/app/'); // 회원등록 실패


								
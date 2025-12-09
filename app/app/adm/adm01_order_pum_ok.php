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
	
	if($od_no && $mb_id && $pum_num) {
		
		$i = 1; //i변수에 1을 대입합니다.

		while($i<=$pum_num) //i가 10보다 작거나 같을 때 반복합니다
		{
			
			$mino=sql_fetch("select MIN(sd_no) as mn from ai_license where mb_id='' ");
			
			$sql = " update ai_license 
			set 
				od_no 	= '$od_no',
				mb_id	= '$mb_id'

			where sd_no = '$mino[mn]' ";
			sql_query($sql);
			
			
			$i++; //i를 1씩 증가합니다.(증감식)
		}
			
			$sqlsss = " update ai_order
				set 
					od_pum_ok = 'ok'				
				where od_no = '$od_no' ";
			sql_query($sqlsss);
			
			alert($pum_num.'개 배정을 완료했습니다.');
	}	

	alert('다시 확인하세요.');
	//include('./_ab_sum_update.php');
			
?>
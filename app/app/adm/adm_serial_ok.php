<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
//if ($is_admin != 'super' ||)
if ($member[mb_id]=='')	
    alert('최고관리자만 접근 가능합니다.');
	
	
	
	//추천 초기화
	//$sql = " delete from at_sudang22 ";              
	//sql_query($sql);
	
	$sd_stdate = date("Y-m-d H:i:s", strtotime("now"));
	//시작일 
	//$od_stdate = date("Y-m-d H:i:s", strtotime("+1 day"));
			
	//365일 후 날짜 구하기
	$timestamp = strtotime("+365 days");
	$sd_endate = date("Y-m-d", $timestamp);
	
	
	if($sd_no) {
		
			
			$sqlsss = " update ai_license
				set 
					sd_stdate = '$sd_stdate',
					sd_endate = '$sd_endate',
					sd_memo = 'used'				
				where sd_no = '$sd_no' ";
			sql_query($sqlsss);
			
			alert('1년 라이센스 등록을 완료했습니다.');
	}	

	alert('다시 확인하세요.');
	//include('./_ab_sum_update.php');
			
?>
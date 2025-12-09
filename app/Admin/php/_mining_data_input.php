<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../../bbs/login.php');
//if($member[mb_level] < 10) goto_url('../../');
include_once "./lang/".$lang.".php";
$menu1 = "active";
$menu150 = "active";
$true1="true";
$show1="show"; 
$page_title=$ADM[m1_46];
include_once('./index_header_no.html');
?>  
  
 <?php
 
 //동일한 날짜 중복 삭제
	$sql = " delete from aleonet_mining where mn_date = '$too_date'";              
	sql_query($sql);
	
	$sql = " delete from aleonet_mine_1 where sd_datetime = '$too_date'";             
	sql_query($sql);
	
	$sql = " delete from aleonet_mine_2  where sd_datetime = '$too_date'";           
	sql_query($sql);
	
	$sql = " delete from aleonet_mine_4 where sd_datetime = '$too_date'";             
	sql_query($sql);
	
	$sql = " delete from aleonet_mine_5 where sd_datetime = '$too_date'";             
	sql_query($sql);

//if(!$mcd) alert('추천인 아이디가 없습니다.', '../');
if($_POST[mode]=="input"){
	
	
	//마이닝데이터 불러오기 
	//pass= file_get_contents($url, false, stream_context_create($arrContextOptions));
	// Web JSON 파일 읽어오기
	// $url = 'http://zettaapi.fuwenqing.com/zetta/v1/income-distribution';
	// $json_string = file_get_contents($url, false, stream_context_create($arrContextOptions));
	//$json_string = file_get_contents($url);

	// Local JSON 파일 읽어오기
	//$json_string = file_get_contents('weather.json');
	// 다차원 배열 반복처리
	//$R = new RecursiveIteratorIterator(
	//	new RecursiveArrayIterator(json_decode($json_string, TRUE)),
	//	RecursiveIteratorIterator::SELF_FIRST);
	// $R : array data
	// json_decode : JSON 문자열을 PHP 배열로 바꾼다
	// json_decode 함수의 두번째 인자를 true 로 설정하면 무조건 array로 변환된다.

	foreach ($R as $key => $val) {
		if(is_array($val)) { // val 이 배열이면
			echo "$key:<br/>";
			//echo $key.' (key), value : (array)<br />';
		} else { // 배열이 아니면
			echo "$key => $val <br />";
			$fil_val[] = $val;
		}
	}
?>


<?php
	//회원등록

	//$mn_date = date("Y-m-d", time());
	//$mn_date = date('Y-m-d', $_SERVER['REQUEST_TIME']-86400);
	
	$mn_date=$too_date;
	
	//180일 후
	$timestamp = strtotime("+179 days");
	$mn_date_180 = date("Y-m-d", $timestamp);
	
	
	$mn_40 = $mn_per_pps*0.40;
	$mn_42 = $mn_per_pps*0.42;		
	$mn_45 = $mn_per_pps*0.45;
	$mn_50 = $mn_per_pps*0.50;  
	$mn_55 = $mn_per_pps*0.55;

	////////////////////////////// 
	
			
		$key="mn_date, 			mn_per_pps,	 		mn_pps_sum, 		mn_40,   	mn_42,   	mn_45,   	mn_50,   	mn_55 	";		
		$value="'$mn_date',  	'$mn_per_pps',   	'$mn_pps_sum',     '$mn_40',   '$mn_42',   '$mn_45', 	'$mn_50', 	'$mn_55' ";

		$query="insert into aleonet_mining ($key) values ($value)";
		$result=sql_query($query,false);
				
		echo(" 
				<script>
					alert('마이닝 데이터 입력완료.');
					opener.parent.location.reload();
					window.close();
				</script>
			");
	

}else{
	


?>



<?php
	//$now_datetime = date("Y-m-d H:i:s", time());
	$now_datetime = date("Y-m-d H:i:s", time());
	

	
?>

<div class="auth-wrapper d-flex no-block justify-content-center align-items-center" style="background:url(../assets/images/background/login-registerggggggg.jpg) no-repeat center center;">
           
                <div>
                    <div class="logo">
                        <span class="db"><img src="../assets/images/logo-icon.png" alt="logo" /></span>
                        <h5 class="font-medium m-b-20">마이닝 데이터 <?php echo $too_date; ?></h5>
                    </div>
                    <!-- Form -->
                    <div class="row">
                        <div class="col-12">
                            <form class="form-horizontal m-t-20" method=post action="#">
								<input type=hidden name=mode value=input>
                                <div class="form-group row ">
                                    <div class="col-12 ">
                                        <input class="form-control form-control-lg" name="mn_per_pps" type="text" required=" " placeholder="">
                                    </div>
                                </div>
                                <!--<div class="form-group row">
                                    <div class="col-12 ">
                                        <input class="form-control form-control-lg" type="text" required=" " placeholder="Email">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <div class="col-12 ">
                                        <input class="form-control form-control-lg" type="password" required=" " placeholder="Password">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <div class="col-12 ">
                                        <input class="form-control form-control-lg" type="password" required=" " placeholder="Confirm Password">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <div class="col-md-12 ">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="customCheck1">
                                            <label class="custom-control-label" for="customCheck1">I agree to all <a href="javascript:void(0)">Terms</a></label>
                                        </div>
                                    </div>
                                </div>-->
                                <div class="form-group text-center ">
                                    <div class="col-xs-12 p-b-20 ">
                                        <button class="btn btn-block btn-lg btn-info " type="submit ">확인</button>
                                    </div>
                                </div>
                                <div class="form-group m-b-0 m-t-10 ">
                                    <div class="col-sm-12 text-center ">
                                      <!--  Already have an account? <a href="authentication-login1.html " class="text-info m-l-5 "><b>Sign In</b></a>-->
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        


	

<?
}
?>


 
  <!--              ---> 
  
<?php
include_once('./index_footer_no.html');
?>
    
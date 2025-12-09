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

//if(!$mcd) alert('추천인 아이디가 없습니다.', '../');
if($_POST[mode]=="input"){
	
	$EX=sql_fetch("select mb_id from aleonet_member where mb_id = '$exp_id' ");
	if(!$EX[mb_id]) alert('설명자 ID는 가입된 회원이 아닙니다.');
	
	
	if($od_no) { 
	
		$sqls = " update aleonet_order
			set 
				od_chu 	= '$exp_id'
				
			where od_no = '$od_no' ";              
		sql_query($sqls);
	
	} 

				
		echo(" 
			<script>
				alert('설명자 ID 입력완료.');
				opener.parent.location.reload();
				window.close();
			</script>
		");
		

}else{
	

	//$now_datetime = date("Y-m-d H:i:s", time());
	$now_datetime = date("Y-m-d H:i:s", time());
	
	$MB=sql_fetch("select mb_name from aleonet_member where mb_id = '$mb_id' ");
	$CHU=sql_fetch("select mb_name from aleonet_member where mb_id = '$mb_chu' ");
	$EXP=sql_fetch("select mb_name from aleonet_member where mb_id = '$exp_id' ");
	
?>

<div class="auth-wrapper d-flex no-block justify-content-center align-items-center" style="background:url(../assets/images/background/login-registerggggggg.jpg) no-repeat center center;">
           
                <div>
                    <div class="logo">
                        <span class="db"><img src="../assets/images/logo-icon.png" alt="logo" /></span>
                        <h5 class="font-medium m-b-20">설명자 ID 추가/변경 <?php echo $too_date; ?></h5>
                    </div>
                    <!-- Form -->
                    <div class="row">
                        <div class="col-12">
                            <form class="form-horizontal m-t-20" method=post action="#">
								<input type=hidden name=mode value=input>
                                <div class="form-group row ">
                                    <div class="col-3">
                                        매출회원
                                    </div>
									<div class="col-6">
                                        <input class="form-control form-control-lg" name="" type="text" readonly required="" value="<?php echo $mb_id; ?>">
                                    </div>
									<div class="col-3">
                                        <?php echo $MB[mb_name]; ?>
                                    </div>
                                </div>
								<div class="form-group row ">
                                    <div class="col-3">
                                        직추천 회원
                                    </div>
									<div class="col-6">
                                        <input class="form-control form-control-lg" name="" type="text" readonly required="" value="<?php echo $mb_chu; ?>">
                                    </div>
									<div class="col-3">
                                        <?php echo $CHU[mb_name]; ?>
                                    </div>
                                </div>
								<div class="form-group row ">
                                    <div class="col-3">
                                        설명자 ID
                                    </div>
									<div class="col-6">
                                        <input class="form-control form-control-lg" name="exp_id" type="text" required="" value="<?php echo $exp_id; ?>">
                                    </div>
									<div class="col-3">
                                        <?php echo $EXP[mb_name]; ?>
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
    
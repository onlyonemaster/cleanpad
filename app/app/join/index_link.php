<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='회원가입';
include_once('../_header_no.html');

if($_POST[mode]=="input"){		//회원가입	시작
	
		//if($userid) $mb_id = $userid;
		$mb_id = strtolower($mb_id);
		//$mb_tree = strtolower($mb_tree);
		$mb_chu = strtolower($member[mb_id]);
		
		
		$cnt=sql_fetch("select * from g5_member where mb_id='$mb_chu' ");
		if(!$cnt[mb_id]) alert($mb_join01); //추천아이디가 없습니다.
		
		//$who=sql_fetch("select * from g5_member where mb_id='$mb_tree' ");
		//if(!$who[mb_id]) alert($mb_join04); //후원아이디가 없습니다.
		
		$mb_depth = $cnt[mb_depth] + 1;
		
		//$tree=sql_fetch("select * from g5_member where mb_tree = '$mb_tree' and mb_tree_check = '$mb_tree_check' ");
		//if($tree[mb_id]) alert($mb_join05); //후원아이디가 없습니다.

		$trid=sql_fetch("select mb_id from g5_member where mb_id='$mb_id'");
		if($trid[mb_id]) alert($mb_join02); //아이디 중복오류입니다.
		
		//if($od_type == "USDT") { $od_usd = $od_pack * 366; $od_won = ''; } else { $od_won = $od_pack * 440000; $od_usd = ''; }
		//if($od_type == "USDT") { $od_usd = $od_pack * 366; $od_won = ''; } else { $od_won = $od_pack * 440000; $od_usd = ''; $od_type = "WON"; }
		
		//회원등록
		$now_datetime = date("Y-m-d H:i:s", time());

	
	if($mb_id){		
		$key="mb_id,       mb_password,                            mb_datetime,     mb_hp,   mb_chu,     mb_nation,     mb_tree,     mb_tree_check,     mb_depth,     mb_name,     mb_level";
		$value="'$mb_id', '".get_encrypt_string($mb_password)."', '$now_datetime',  '$mb_hp', '$mb_chu',  '$mb_nation',  '$mb_tree',  '$mb_tree_check',  '$mb_depth',  '$mb_name',   '2' ";
		$query="insert into g5_member ($key) values ($value)";
		$result=sql_query($query,false);
		//if(!$result){
			
			if(!$mb_id) $mb_id=$member[mb_id];
			$key="log_datetime,       mb_id,      log_id,           log_table,     log_memo,                    log_ip ";
			$value="'$now_datetime',  '$mb_id',  '$member[mb_id]',  'g5_member',   '$_SERVER[REQUEST_URI]',  '$_SERVER[REMOTE_ADDR]' ";
			$query1="insert into  dm_logon ($key) values ($value)";
			$result=sql_query($query1,false);
			
			//}
		
		alert('회원가입 완료했습니다.'); // 회원등록 실패
	} else {
		alert($mb_join03); // 회원등록 실패
	}
	
	//alert($mb_join03); // 회원등록 실패

} else {
	
?>

	<!-- App Capsule -->
    <div id="appCapsule">

        <div class="section mt-2 text-center">
            <h1>Register now</h1>
           <!-- <h4>Create an account</h4>-->
        </div>
        <div class="section mb-5 p-2">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="email1">아이디</label>
                                <input type="text" class="form-control" name="mb_id" id="email1" placeholder="아이디">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="password1">비밀번호</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="비밀번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <div class="form-group boxed">
                            <div class="input-wrapper"><br>
                                <label class="label" for="mb_name">이름</label>
                                <input type="text" class="form-control" name="mb_name" id="mb_name" autocomplete="off"
                                    placeholder="이름">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">휴대폰</label>
                                <input type="text" class="form-control" name="mb_hp" id="mb_name" autocomplete="off"
                                    placeholder="휴대폰 번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이메일</label>
                                <input type="text" class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    placeholder="이메일">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
								<label class="label" for="mb_name">국적</label>
                               <select name="mb_nation"  data-control="select"  class="form-control custom-select">
									<option value="">국적 선택</option>
									<option value="SouthKorea" 		<? if ($od_type== 'SouthKorea') 	echo 'selected'; ?>>한국</option>
									<option value="USA" 			<? if ($od_type== 'USA') 			echo 'selected'; ?>>USA</option>
									<option value="Philippines" 	<? if ($od_type== 'Philippines') 	echo 'selected'; ?>>Philippines</option>
									<option value="Canada" 			<? if ($od_type== 'Canada') 		echo 'selected'; ?>>Canada</option>
									<option value="China" 			<? if ($od_type== 'China') 			echo 'selected'; ?>>China</option>
									<option value="Japan" 			<? if ($od_type== 'Japan') 			echo 'selected'; ?>>Japan</option>
									<option value="Indonesia" 		<? if ($od_type== 'Indonesia') 		echo 'selected'; ?>>Indonesia</option>
									<option value="Vietnam" 		<? if ($od_type== 'Vietnam') 		echo 'selected'; ?>>Vietnam</option>
									<option value="Malaysia" 		<? if ($od_type== 'Malaysia') 		echo 'selected'; ?>>Malaysia</option>
								</select>
                            </div>
                        </div>

                       <!-- <div class="custom-control custom-checkbox ">
                            <div class="form-check"><br>
                                <input type="checkbox" class="form-check-input" id="customCheckb1">
                                <label class="form-check-label" for="customCheckb1">
                                    <a href="/app/_role1/" data-bs-toggle="modal" data-bs-target="#termsModal">회원가입 약관</a> 동의합니다.
                                    
                                </label>
                            </div>
                        </div>-->

                    </div>
                </div>


				<p>&nbsp;</p>
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">회원가입</button>
                </div>

            </form>
        </div>
		


    </div>
    <!-- * App Capsule -->           
               
<?php 
	} 
	include_once('../_footer_no.html'); 
?>
<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

if($_POST[mode]=="input"){

	$mb_id=$member[mb_id];
	$mb_name=$_POST[mb_name];

	$mb_1 = $_POST[mb_1];
	$mb_2 = $_POST[mb_2];
	$mb_3 = $_POST[mb_3];
			

	if($mb_password && $mb_password==$mb_password2) {
		
		$sqls = " update g5_member
					set 
						mb_password = '".get_encrypt_string($mb_password)."'
						
					where mb_id = '$mb_id' ";              
		sql_query($sqls);
	
	} else {
		
		$sqls = " update g5_member
					set 
						mb_wallet_usdt	= '$mb_wallet_usdt',
						mb_wallet_edt	= '$mb_wallet_edt',
						mb_email		= '$mb_email',
						mb_hp 			= '$mb_hp',
						mb_1 			= '$mb_1',
						mb_2 			= '$mb_2',
						mb_3 			= '$mb_3'
						
					where mb_id = '$mb_id' ";              
		sql_query($sqls);
	}
	
	
	alert('회원정보를 수정하였습니다.');

} else {

$page_title='계정관리';
include_once('../_header_no.html');
?>

	<!-- App Capsule -->
    <div id="appCapsule">

		<div class="listview-title mt-1"></div>
		
        <div class="section mb-0 p-2">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<div class="listview-title mt-0">비밀번호 변경</div>
                <div class="card">
                    <div class="card-body">                       

                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="password1">비밀번호</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="비밀번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
							<div style="height:10px;">&nbsp;</div>
							<div class="input-wrapper">
							 <label class="label" for="password1">비밀번호 확인</label>
                                <input type="password" class="form-control" name="mb_password2" id="password1" autocomplete="off"
                                    placeholder="비밀번호 확인">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <!-- <div class="form-group boxed">
                            <div class="input-wrapper"><br>
                                <label class="label" for="password1">보안번호 변경</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="보안번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
							<div style="height:10px;">&nbsp;</div>
							<div class="input-wrapper">
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="보안번호 확인">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>-->

                    </div>
                </div>

				<div style="height:20px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">비밀변호 변경</button>
                </div>

            </form>
        </div>	

        <div class="section mb-0 p-2">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<div class="listview-title mt-0">계정정보 변경</div>
                <div class="card">
                    <div class="card-body">                       
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">휴대폰</label>
                                <input type="text" class="form-control" name="mb_hp" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_hp]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이메일</label>
                                <input type="text" class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_email]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>USDT 월렛</font></label>
                                <input type="text" class="form-control" name="mb_wallet_usdt" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_wallet_usdt]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>EDT 월렛</font></label>
                                <input type="text" class="form-control" name="mb_wallet_edt" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_wallet_edt]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">은행명</label>
                                <input type="text" class="form-control" name="mb_1" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_1]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">계좌번호</label>
                                <input type="text" class="form-control" name="mb_2" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_2]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">예금주</label>
                                <input type="text" class="form-control" name="mb_3" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_3]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                    </div>
                </div>

				<div style="height:20px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">정보수정</button>
                </div>

            </form>
        </div>
		


    </div>
    <!-- * App Capsule -->                
               
<?php include_once('../_footer_no.html'); ?>
<?php }	?>
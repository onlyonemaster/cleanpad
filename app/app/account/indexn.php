<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='계정관리';
include_once('../_header_no.html');
?>

	<!-- App Capsule -->
    <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h1><?=$page_title?></h1>
        </div>
		<div class="listview-title mt-1"></div>
		
        <div class="section mb-0 p-2">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<!--<div class="listview-title mt-0">계정관리</div>-->
                <div class="card">
                    <div class="card-body">
                       
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="email1">아이디</label>
                                <input type="text" readonly class="form-control" name="mb_id" id="email1" placeholder="아이디" value='<?=$member[mb_id]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이름</label>
                                <input type="text" readonly class="form-control" name="mb_name" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_name]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <!--<div class="form-group boxed">
                            <div class="input-wrapper"><br>
                                <label class="label" for="password1">비밀번호 변경</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="비밀번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
							<div style="height:10px;">&nbsp;</div>
							<div class="input-wrapper">
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="비밀번호 확인">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>-->

                        
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">휴대폰</label>
                                <input type="text" readonly class="form-control" name="mb_hp" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_hp]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이메일</label>
                                <input type="text" readonly class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_email]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>USDT 월렛</font></label>
                                <input type="text" readonly class="form-control" name="mb_wallet_usdt" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_wallet_usdt]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<!--<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>월렛</font></label>
                                <input type="text" readonly class="form-control" name="mb_wallet_edt" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_wallet_fil]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">은행명</label>
                                <input type="text" readonly class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_1]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">계좌번호</label>
                                <input type="text" readonly class="form-control" name="mb_hp" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_2]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label"  for="mb_name">예금주</label>
                                <input type="text" readonly class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    value='<?=$member[mb_3]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						-->
						<!-- <div class="form-group boxed">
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
                        </div>-->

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
			</form>
				<div style="height:20px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
                <div class=" transparent">
                     <a href='./index_go.php'><button type="submit" class="btn btn-primary btn-block btn-lg">수정페이지 이동</button></a>
                </div>

           
        </div>
		


    </div>
    <!-- * App Capsule -->                
               
<?php include_once('../_footer_no.html'); ?>
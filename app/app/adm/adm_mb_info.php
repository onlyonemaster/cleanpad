<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

if($_POST[mode]=="input"){

		

	if($mb_password != '') {
		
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
include_once('../_header_no_adm.html');
?>


	<!-- App Capsule -->
    <div id="appCapsule">


        <div class="section mb-0 p-1">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="modes" value="input">
				<!--<div class="listview-title mt-0">회원정보</div>-->
                <div class="card">
                    <div class="card-body">                       

                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="password1">회원검색(ID, 이름, 휴대폰)</label>
                                <input type="text" class="form-control" name="mb_search" id="mb_search" autocomplete="off" 
									value="<?=$mb_search?>" placeholder="아이디 이름 휴대폰번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
                    </div>
                </div>

				<div style="height:10px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-">회원검색</button>
                </div>
				<div style="height:10px;">&nbsp;</div>
			</form>	
        </div>
			
		<?php
			$MB=sql_fetch("select * from g5_member where mb_id = '$mb_search' and mb_level = 2  ");
			
			if($MB[mb_id]=='') { 	
		?>
		<table class="table table-bordered " width="100%">
		  <thead>
			<tr>
				<td align=center>ID</th><td align=center>이름</th><td align=center>휴대폰</th>
			</tr>
			</thead>
			<tbody>
		
		<?php
			$total_count = sql_fetch("select count(mb_id) as cnt from g5_member where mb_id LIKE '%$mb_search%' OR mb_name LIKE '%$mb_search%' OR mb_hp LIKE '%$mb_search%' and mb_level = 2  ");
			$sql = sql_query("select * from g5_member where mb_id LIKE '%$mb_search%' OR mb_name LIKE '%$mb_search%' OR mb_hp LIKE '%$mb_search%' and mb_level = 2 ");
				for ($i=0; $datan=sql_fetch_array($sql); $i++) {
		?>
					<tr>
						<td align=center> <a href='./adm_mb_info.php?mb_search=<?=$datan[mb_id]?>'><?=$datan[mb_id]?></a></td>
						<td align=center><?=$datan[mb_name]?></td>						
						<td align=center><?=$datan[mb_hp]?></td>
					</tr>
			<? 	} ?>
					<? if($total_count[cnt]<1) { ?>
					<tr >
						<td align=center colspan=6> <font color=red><b>이름 및 휴대폰번호 검색내역 내역이 없습니다. </b></font></td>
					</tr>
					<? 	} ?>
		  </tbody>
		</table> 
		<?php } else if($MB[mb_id]!='') { 
			$ods = sql_fetch("select SUM(od_won) as sm from ai_order where mb_id = '$MB[mb_id]' and od_ok = 'ok' ");
			
			$odm1=sql_fetch("select sum(od_chu1sd) as sm from ai_order where od_ok = 'ok' and od_chu1 = '$member[mb_id]' ");
			$odm2=sql_fetch("select sum(od_chu2sd) as sm from ai_order where od_ok = 'ok' and od_chu2 = '$member[mb_id]' ");
			$shap=$odm1[sm]+$odm2[sm];
			
			$tks = sql_fetch("select SUM(sd_kum) as sm from ai_token_m1 where mb_id = '$MB[mb_id]' ");
			$chm=sql_fetch("select sum(sd_krw) as sm from ai_withdraw where  mb_id = '$MB[mb_id]' ");
			$cht=sql_fetch("select sum(sd_kum) as sm from ai_withdraw_tkn where  mb_id = '$MB[mb_id]' ");
		?>

		<div class="section mb-0 p-1">
			<div class="card">
					
					<table class="table table-bordered" width="100%">
					  <thead>
						<tr>
							<td align=center width=50% colspan=2><?=$MB[mb_name]?> : <?=$MB[mb_id]?></th> <td align=center width=50% colspan=2>매출 : <?=number_format($ods[sm])?></th>
						</tr>
						<tr>
							<td align=center width=25%>수익합</th><td align=center width=25%>출금합</th><td align=center width=25%>EDT합</th><td align=center width=25%>EDT출금</th>
						</tr>
						<tr>
							<td align=center><?=number_format($shap)?></td>
							<td align=center><?=number_format($chm[sm])?></td>						
							<td align=center><?=number_format($tks[sm],2)?></td>
							<td align=center><?=number_format($cht[sm],2)?></td>
						</tr>
						</thead>

					  </tbody>
					</table>		
				
			</div>
		</div>
		<div class="section mb-0 p-1">
			<form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<input type="hidden" name="mb_id" value="<?=$MB[mb_id]?>">
				<div class="listview-title mt-0">회원정보 수정</div>
                <div class="card">
                    <div class="card-body"> 
						<div class="form-group boxed">
							<div class="input-wrapper">
                                <label class="label" for="password1">비밀번호</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="비밀번호 변경시 입력">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
						 </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이름</label>
                                <input type="text" class="form-control" name="mb_name" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_name]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">휴대폰</label>
                                <input type="text" class="form-control" name="mb_hp" id="mb_hp" autocomplete="off"
                                    value='<?=$MB[mb_hp]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이메일</label>
                                <input type="text" class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_email]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>USDT 월렛</font></label>
                                <input type="text" class="form-control" name="mb_wallet_usdt" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_wallet_usdt]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>EDT 월렛</font></label>
                                <input type="text" class="form-control" name="mb_wallet_edt" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_wallet_edt]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">은행명</label>
                                <input type="text" class="form-control" name="mb_1" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_1]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">계좌번호</label>
                                <input type="text" class="form-control" name="mb_2" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_2]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">예금주</label>
                                <input type="text" class="form-control" name="mb_3" id="mb_name" autocomplete="off"
                                    value='<?=$MB[mb_3]?>'>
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
                    <button type="submit" class="btn btn-primary btn-block btn-">비빌번호 및 정보수정</button>
                </div>

            </form>
        </div>
		<?php } ?>
		


    </div>
    <!-- * App Capsule -->                
               
<?php include_once('../_footer_no.html'); ?>
<?php }	?>
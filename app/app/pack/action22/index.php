<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='IMAGE UPLOAD';
if($page_title=='') $page_title='페이지 제목';
include_once('../../_header_no.html'); 
$now_datetime = date("Y-m-d H:i:s", time());
$now_date = date("Y-m-d", time());  

if($_POST[mode]=="input"){

	$mbp=sql_fetch("select mb_8 from g5_member where mb_id = '$member[mb_id]' ");
	//if($mbp[mb_8]=='') alert('입금확인용 캡쳐이미지를 엄로드하세요!');
	
		
	$ordno=sql_fetch("select * from ai_order where mb_id = '$mb_id' and od_ok = '' ");
	if($ordno[mb_id]) alert('이미 승인 대기중인 패키지가 있습니다!');	
	
	//회원등록
		$now_datetime = date("Y-m-d H:i:s", time()); 
		
		if($od_usd==0) { 
			$od_usd=$my_usd;
			$od_won=$my_usd*1300;
			$od_point=$od_usd*10;
		} else {
			$od_point=$od_usd*10;
		}
		
		$ordcnt=sql_fetch("select count(mb_id) as cnt from ai_order where mb_id='$mb_id' and od_ok = 'ok' ");
		if(!$ordcnt[cnt] && $od_usd<55) alert('첫 임의 매출은 $55 이상을 해야 합니다!');

		if($mb_id){

			$key="mb_id,       od_datetime,      od_pack,     od_usd,     od_won,    od_pic1,      od_pum,     od_chu1,      od_chu1sd,    od_chu2,      od_chu2sd,   od_daily,       od_edt  ";
			$value="'$mb_id', '$now_datetime',  '$od_pack', '$od_usd', '$od_won',   '$mbp[mb_8]', '$od_pum',  '$od_chu1',  '$od_chu1sd',  '$od_chu2',  '$od_chu2sd',  '$od_daily',  '$od_edt' ";
			$query="insert into ai_order ($key) values ($value)";
			$result=sql_query($query,false);
			
			//if(!$mb_id) $mb_id=$member[mb_id];
			$key="log_datetime,       mb_id,      log_id,           log_table,     log_memo,                    log_ip ";
			$value="'$now_datetime',  '$mb_id',  '$member[mb_id]',  'g5_member',   '$_SERVER[REQUEST_URI]',  '$_SERVER[REMOTE_ADDR]' ";
			$query1="insert into  ai_logon ($key) values ($value)";
			$result=sql_query($query1,false);
			
			$sql = " update g5_member 
			set 
				mb_7 	= '',
				mb_8	= ''				

			where mb_id = '$member[mb_id]' ";
			sql_query($sql);
		}
		
		alert('구매신청이 완료되었습니다.','../index.php');


} else {	

	//if(!$lv_code) $lv_code=3;
	$lv=sql_fetch("select * from ai_level where lv_code='$lv_code' ");
?>

<!-- body -->
	 <div id="appCapsule">
	 
		<div class="section mt-2 text-center">
            <h1>패키지 구매</h1>
           <!-- <h4>Create an account</h4>-->
        </div>
		
		<?php
			$ODM=sql_fetch("select * from ai_order where mb_id = '$member[mb_id]' and od_ok = '' ");
			if($ODM[mb_id]) {
		?>
		
		<div class="section mt-2 mb-2 p-1">
            <div class="section-title">승인 대기중 구매내역</div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table bg-primary">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">신청일자</th>
								<th scope="col" class="text-center">금액</th>
                                <th scope="col" class="text-center">EDT</th>
								<th scope="col" class="text-center">비고</th>
                            </tr>
                        </thead>
                        <tbody>
						<?php	
							$sql = sql_query("select * from ai_order where mb_id = '$member[mb_id]' and od_ok = '' order by od_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
			
								<tr class="fw-semibold fs-6 text-center">
									<th scope="row"><?=substr($datan[od_datetime],0,10)?></td>															
									<td class="text-right"><!--$<?=number_format($datan[od_usd])?><br>--><?=number_format($datan[od_won])?></td>
									<td>
										<?=number_format($datan[od_edt],2)?>
										<!--<?php if($datan[od_pic1]) { ?><a href='/app/pack/action/images/<?=$datan[od_pic1]?>' target='_blank'> <img src='/app/pack/action/images/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>-->
									</td>
									<td class="text-center">
									<?php if($datan[od_ok]=='ok') { ?> <?=$datan[od_ok]?> <?php } else { ?>
										  <a href="../_order_delete.php?od_no=<?=$datan[od_no]?>" class="btn btn- btn-default " onclick="return confirm('구매정보를 삭제할까요?');">
											 <font color=white>삭제</font>
										</a>
									<?php } ?>	
									</td>
								</tr>
								
								
							<?  } ?>
                        </tbody>
                    </table> 
                </div>

            </div>
        </div>
		<?php } ?>
		
		<?php
			if($lv_code==0) {
				$lv[lv_code]=0;
				$lv[lv_memo]=0;
				$lv[lv_memo]=0;
			}
			
			$chu=sql_fetch("select mb_chu, mb_id from g5_member where mb_id ='$member[mb_chu]' ");
		?>
		<div class="section mt-2 p-1">
			 
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
							<form name=mailinglist method=post action='#' >
									<input type=hidden name=mode value=input>
									<input type=hidden name=mb_id value="<?php echo $member[mb_id] ?>">
									<input type=hidden name=od_pack value="<?php echo $lv[lv_code] ?>">
									
									<input type=hidden name=od_usd value="<?php echo $lv[lv_usd] ?>">
									<input type=hidden name=od_won value="<?php echo $lv[lv_won] ?>">
									<input type=hidden name=od_daily value="<?php echo $lv[lv_daily] ?>">
									<input type=hidden name=od_edt   value="<?php echo $lv[lv_total] ?>">
									<input type=hidden name=od_pum   value="<?php echo $lv[lv_pum] ?>">
									
									<input type=hidden name=od_chu1   value="<?php echo $member[mb_chu] ?>">
									<input type=hidden name=od_chu1sd value="<?php echo $lv[chu1] ?>">
									<input type=hidden name=od_chu2   value="<?php echo $chu[mb_chu] ?>">
									<input type=hidden name=od_chu2sd value="<?php echo $lv[chu2] ?>">
								
								<?php if($lv_code==0) {?>
									<div class="btn-group" role="group">
										<input type="radio" class="btn-check" name="btnradioGroup1" id="btnradio1" checked>
										<label class="btn btn- btn-outline-danger" for="btnradio1"><font size=5></font></label>

										<input type="radio" class="btn-check" name="btnradioGroup1" id="btnradio2">
										<label class="btn btn- btn-outline-danger" for="btnradio2"><font size=5>임의금액 구매</font></label>

									</div>
									<br><br>
									<div class="input-wrapper">
											<input type="text" class="form-control" id="myInput" name="my_usd" value="" >
											<div class="price"><font size=2>구매금액 (USD)을 입력하세요.</font></div>
											<!--<br>
											<p align=center><font size=3 color=blue> 구매금액 (USD)을 입력하세요.</font></p>-->
									</div>
									<!--<div class="input-wrapper">

											<label class="btn btn- btn-text" ><font size=3>구매금액 (USD 또는 KRW)을 입력하세요.</font></label>
									</div>-->
									
									<br>
									<!--<div class="price"><br><font size=6>$ <?=number_format($lv[lv_usd])?></font></div>
									<p><font size=5><?=number_format($lv[lv_won])?>원</font></p>-->
									
								<?php } else { ?>	
									
									<div class="btn-group" role="group">
										<input type="radio" class="btn-check" name="btnradioGroup1" id="btnradio1" checked>
										<label class="btn btn- btn-outline-<?=$lv[lv_memo]?>" for="btnradio1"><font size=5><?=number_format($lv[lv_code])?></font></label>

										<input type="radio" class="btn-check" name="btnradioGroup1" id="btnradio2">
										<label class="btn btn- btn-outline-<?=$lv[lv_memo]?>" for="btnradio2"><font size=5><?=$lv[lv_name]?></font></label>

									</div>
									
									<br>
									<div class="price"><br><font size=5>$ <?=number_format($lv[lv_usd])?></font></div>
									<div class="price"><font size=4><?=number_format($lv[lv_won])?>원</font></div>
									
									
								<?php } ?>	
								
								<div class="row">
									
									<div class="col-12">
										<div class="input-wrapper">
											
											<input type="text" class="form-control" id="myInputs" value="<?=$config[cf_2_subj]?>" >
											<div class="price" align=left><font size=2>▷ 계좌정보를 복사하세요. </font>
											<button type="submit" id="kt_sign_up_submit" class="btn btn-sm btn-primary" onclick="copy_to_clipboards()" data-bs-content="클립보드에 복사되었습니다." >계좌정보 복사</button> </div>
										</div><br>
									</div>
									<!--<div class="col-2">
										<button type="button" class="btn btn-primary me-1 mb-1">복사</button> Tegdxtsgeeggewfg5f43gInput
										
										 
										 <div class="price"><font size=3>&nbsp;</font></div>
									</div> -->
								  
								  <script>
										function copy_to_clipboards() {
										  var copyText = document.getElementById("myInputs");
										  copyText.select();
										  document.execCommand("Copy");
										  console.log('Copied!');
										   alert("클립보드에 복사되었습니다.");
										}
									</script>
									</div>
									<!--<div class="row">
									<div class="col-9">
										<div class="input-wrapper">
											
											<input type="text" class="form-control" id="myInput" value="<?=$config[cf_1_subj]?>" >
											<div class="price" align=left><font size=2>&nbsp;&nbsp;&nbsp; ▷ USDT(TRC20) 전송 후, 캡쳐이미지 업로드</font></div>
										</div>
									</div>
									<div class="col-3">
										<button type="button" class="btn btn-primary me-1 mb-1">복사</button> Tegdxtsgeeggewfg5f43gInput 
										
										 <button type="submit" id="kt_sign_up_submit" class="btn btn-primary" onclick="copy_to_clipboard()" data-bs-content="클립보드에 복사되었습니다." >복사</button> 
										 <div class="price"><font size=3>&nbsp;</font></div>
									</div>
								  </div>
								  <script>
										function copy_to_clipboard() {
										  var copyText = document.getElementById("myInput");
										  copyText.select();
										  document.execCommand("Copy");
										  console.log('Copied!');
										   alert("클립보드에 복사되었습니다.");
										}
									</script>
									<font color=blue size=1>&nbsp;</font>
								<!--<<p><font size=3>주간출금한도 : <?=number_format($lv[lv_chul_cash])?>원</font></p>
								a href="#" class="btn btn-<?=$lv[lv_memo]?> btn-block btn-lg">BUY NOW</a>-->
								<?php $cash_pnt = $lv[lv_usd]*10; ?>
								
									
								
									<!--<p align=left><font size=4> &nbsp;&nbsp;&nbsp; 캡쳐이미지 업로드</font></p>- ->
														
							<iframe id="embeded-content" name=frm_lvtest src="./join_pic11.php?id=<?=$id?>&mid=<?=$mid?>&od_type=<?=$od_type?>&uid=<?=$uid?>&lv=<?=$lv?>"  width="100%" scrolling="no" frameborder="0"></iframe>	-->						 
							
							
							<script type="text/javascript">
							function resize_frame(id) {
								var frm = document.getElementById("embeded-content");
								function resize() {
									frm.style.height = "auto";	// set default height for Opera
									contentHeight = frm.contentWindow.document.documentElement.scrollHeight;
									frm.style.height = contentHeight + 23 + "px";	// 23px for IE7
								}
								if (frm.addEventListener) {
									frm.addEventListener('load', resize, false);
								} else {
									frm.attachEvent('onload', resize);
								}
							}
							resize_frame('embeded-content');
							</script>
								
									<button type="submit" class="btn btn-primary btn-block btn-lg">BUY NOW</button>
								</form>
							</div>
						</li>
					</div>
				</div>                
            </div>
			
			
			
			
			
			
			
	
			
        </div>
               
<?php } ?>
<?php include_once('../../_footer_app.html'); ?>
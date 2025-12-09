<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='IMAGE UPLOAD';
if($page_title=='') $page_title='페이지 제목';
include_once('../../_header_no.html'); 
$now_datetime = date("Y-m-d H:i:s", time());
$now_date = date("Y-m-d", time());  

if($_POST[mode]=="input"){
	
	
	if(!$member[mb_8]) alert('캡쳐이미지를 업로드 하세요!'); https://seedmont.mycafe24.com/apps/assets/img/slide/ddr0.png

	//오더등록
		$od_datetime = date("Y-m-d H:i:s", time());
		$now = date("ymdHis"); //오늘의 날짜 년월일시분초
		$order_no = $member[mb_id].$now;
	
	//회원등록
		$now_datetime = date("Y-m-d H:i:s", time()); 
		
		if($od_pack) {
			
		//$od_won = $od_pack*1100000;
		$od_usd = $od_pack*$pack_price;
		$mpic=sql_fetch("select mb_8 from g5_member where mb_id='$mb_id' ");	
		
		//오더구매
		$key="mb_id,       od_datetime,    od_pack,    od_usd,      od_pic1,     od_pro,    od_pay,     od_year, 	 od_type ";
		$value="'$mb_id', '$now_datetime', '$od_pack', '$od_usd',   '$mpic[mb_8]',  '$od_pro', '$od_pay', '$od_year', '$od_type' ";
		$query="insert into aleo_order ($key) values ($value)";
		$result=sql_query($query,false);
				
		$sql = " update g5_member 
			set 
				mb_8	= ''				

			where mb_id = '$member[mb_id]' ";
			sql_query($sql);
			
		// SMS 보내기 시작
		$mb=sql_fetch("select mb_id, mb_name from g5_member where mb_id='$mb_id' ");
		$mb_name = $mb[mb_name];
		
		//alert($LANB[menb05]); //패키지 구매신청을 완료했습니다.
		function cafe24_send_msg($rnum, $send_num, $send_msg){
			$imsi = explode('-',$rnum);
		 
			$sms_url        = "http://sslsms.cafe24.com/sms_sender.php";
			$sms['user_id'] = base64_encode("gongbu101");
			$sms['secure']  = base64_encode("0eecd3cc0a5fe668fe43b10048d71835");
			$sms['msg']     = base64_encode(stripslashes($send_msg));
		 
			$sms['rphone']  = base64_encode($send_num);
			$sms['sphone1'] = base64_encode($imsi[0]);
			$sms['sphone2'] = base64_encode($imsi[1]);
			$sms['sphone3'] = base64_encode($imsi[2]);
		 
			$sms['mode']    = base64_encode("1");
		 
			$sms['smsType'] = base64_encode('S');
		 
			$host_info = explode("/", $sms_url);
			$host = $host_info[2];
			$path = $host_info[3]."/".$host_info[4];
		 
			srand((double)microtime()*1000000);
			$boundary = "---------------------".substr(md5(rand(0,32000)),0,10);
		 
			$header  = "POST /".$path ." HTTP/1.0\r\n";
			$header .= "Host: ".$host."\r\n";
			$header .= "Content-type: multipart/form-data, boundary=".$boundary."\r\n";
		 
			foreach($sms AS $index => $value){
				$data .="--$boundary\r\n";
				$data .= "Content-Disposition: form-data; name=\"".$index."\"\r\n";
				$data .= "\r\n".$value."\r\n";
				$data .="--$boundary\r\n";
			}
			$header .= "Content-length: " . strlen($data) . "\r\n\r\n";
		 
			$fp = fsockopen($host, 80);
		 
			if ($fp) { 
				fputs($fp, $header.$data);
				$rsp = '';
				while(!feof($fp)) { 
					$rsp .= fgets($fp,8192); 
				}
				fclose($fp);
				$msg    = explode("\r\n\r\n",trim($rsp));
				$rMsg   = explode(",", $msg[1]);
				$Result = $rMsg[0]; //발송결과
				$Count  = $rMsg[1]; //잔여건수
			}
		 
			return $Result;
		}
		
		//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-5674-0899', '씨드몽 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);
		//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2837-2001', '씨드몽 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
		//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-8005-5181', '시드몽 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
		//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-8005-5181', '파일코인 클럽 - 매출등록 알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
		
		// SMS 보내기 시작	
		
	}

		alert('구매신청이 완료되었습니다.','/app/');


} else {	

	//if(!$lv_code) $lv_code=3;
	//$lv=sql_fetch("select * from ai_level where lv_code='$lv_code' ");
?>

<!-- body -->
	 <div id="appCapsule">
		<?php
			
			/*$sqls = " update g5_member
				set 
					mb_8 = ''
				where mb_id = '$member[mb_id]' "; */
			
			$ODM=sql_fetch("select * from ai_order where mb_id = '$member[mb_id]' and od_ok = '' ");
			if($ODM[mb_id]) {
		?>
		
		<div class="section mt-2 mb-2">
            <div class="section-title">승인 대기중 구매내역</div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table bg-primary">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">구매일자</th>
								<th scope="col" class="text-center">USD</th>
                                <th scope="col" class="text-center">IMG</th>
								<th scope="col" class="text-center">비고</th>
                            </tr>
                        </thead>
                        <tbody>
						<?php	
							$sql = sql_query("select * from ai_order where mb_id = '$member[mb_id]' and od_ok = '' order by od_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
			
								<tr class="fw-semibold fs-6 text-gray-800 text-center">
									<th scope="row"><?=substr($datan[od_datetime],0,10)?></td>															
									<td class="text-right">$<?=number_format($datan[od_usd])?><!--<br><?=number_format($datan[od_won])?>--></td>
									<td><?php if($datan[od_pic]) { ?><a href='/app/shop/action/images/<?=$datan[od_pic1]?>' target='_blank'> <img src='/app/shop/action/images/<?=$datan[od_pic]?>' width=30 height=25></a><? } ?></td>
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
		?>
		<?php
			if($od_pack) { 
				$price = $od_pack*1100000;
				$price_usdt = $od_pack*$pack_price;
				}
		?>
		<div class="section mt-2">
			 
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						<div class="bill-box">
							
							<div class="btn-group" role="group">
								<input type="radio" class="btn-check" name="btnradioGroup1" id="btnradio1" checked>
								<label class="btn btn- btn-outline-primary" for="btnradio1"><font size=3>결재금액 (USDT)</font></label>

								<input type="radio" class="btn-check" name="btnradioGroup1" id="btnradio2">
								<label class="btn btn- btn-outline-primary" for="btnradio2"><font size=3><?=number_format($price_usdt)?></font></label>

							</div><br>
							
							
							<!--<div class="row">
									<div class="input-group">
								<input id="myInput" value="<?=$config[cf_3_subj]?>" type="text" required autocomplete="off" class="form-control bg-transparent" />
								<button type="submit" id="kt_sign_up_submit" class="btn btn- btn-primary " onclick="copy_to_clipboard()" data-bs-content="클립보드에 복사되었습니다." >복사</button> 
							</div>	


						  
							  <script>
									function copy_to_clipboard() {
									  var copyText = document.getElementById("myInput");
									  copyText.select();
									  document.execCommand("Copy");
									  console.log('Copied!');
									   alert("클립보드에 복사되었습니다.");
									}
							 </script>-->
							</div>
							
							
							<div class="bill-box">
							<form name=mailinglist method=post action='#' >
								<input type=hidden name=mode value=input>
								<input type="hidden" name="mode" value="input">
								<input type="hidden" name="od_pack" value="<?=$od_pack?>">
								<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>">
	
								<div class="row">
	
									<!--<p align=left><font size=4> &nbsp;&nbsp;&nbsp; 캡쳐이미지 업로드</font></p>-->
														
								<iframe id="embeded-content" name=frm_lvtest src="./join_pic11.php?id=<?=$id?>&mid=<?=$mid?>&od_type=<?=$od_type?>&uid=<?=$uid?>&lv=<?=$lv?>"  width="100%" scrolling="no" frameborder="0"></iframe>							 
								
								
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
								<table><tr>
									<td wieth=70%><?php if ($member[mb_8]) { ?>	<button type="submit" class="btn btn-primary btn-block btn-lg">구매 신청</button> <? } ?></td>
								</form>	
									<td width=30%><?php if ($member[mb_8]) { ?>	
										<a href="/app/pack/" class="btn btn-secondary btn-block btn-lg"  onclick="return confirm('다시 신청 할까요?');">다시 신청	</a> <? } ?></td>
								</tr></table>	
									<!--<?php if ($member[mb_8]) { ?>	<button type="submit" class="btn btn-primary btn-block btn-lg">구매신청</button> <? } ?>-->
								
							</div>
						
					</div>
				</div>                
            </div>
			
			
			
			
			
			
			
	
			
        </div>
               
<?php } ?>
<?php include_once('../../_footer_app.html'); ?>
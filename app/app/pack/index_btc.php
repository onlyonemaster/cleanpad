<?php include_once('_common.php'); 
  include_once('./_db_info.php');
  
  $page_title='BTC 마이닝 패키지';
  include_once('../_header_no.html');

if($_POST[mode]=="input"){ 
	
	//include_once ('./_balance_mb.php'); 

	$nowDate = date("Y-m-d H:i:s",time());

	
	if(!$od_packs) alert('패키지 수량을 입력하세요!');
	$od_usd=$od_packs*1300;
	
	if($mb_id){

		$key="mb_id,       od_datetime,    od_pack,    od_usd,      od_type,     od_hash,     od_pro,    od_pay,   od_year ";
		$value="'$mb_id', '$nowDate',     '$od_packs', '$od_usd',   'BTC',     '$od_hash',  '$od_pro', '$od_pay', '$od_year' ";
		$query="insert into aleo_order_btc ($key) values ($value)";
		$result=sql_query($query,false);
	
	/// SMS 보내기 시작
		$mb=sql_fetch("select mb_id, mb_name from g5_member where mb_id='$mb_id' ");
		$mb_name = $mb[mb_name];
		
		//alert($LANB[menb05]); //패키지 구매신청을 완료했습니다.
		function cafe24_send_msg($rnum, $send_num, $send_msg){
		$imsi = explode('-',$rnum);
	 
		$sms_url        = "http://sslsms.cafe24.com/sms_sender.php";
		$sms['user_id'] = base64_encode("gongbu101");
		$sms['secure']  = base64_encode("0eecd3cc0a5fe668fe43b10048d71835") ;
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
	
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2180-3580', 'Aleo Uni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2270-9157', 'Aleo Uni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-5266-3580', 'Aleo Uni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
	//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-8005-5181', '파일코인 클럽 - 매출등록 알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
		
	}
	
	alert('2단계 : TXID를 입력하세요!');

} else {

?>

<!-- body -->
	<div id="appCapsule">
		
		
	<div class="section mt-2 text-center">
		<h1><?=$page_title?></h1>
	   <!-- <h4>Create an account</h4>-->
	</div>
	
	<div class="section mt-2">
	   <div class="section-title"></div>
		
		 <div class="row">
			<div class="col">
				<div class="card text-white bg-success mb-2">
					<li class="splide__slide">
					<?php 
						$ODM=sql_fetch("select * from aleo_order_btc where mb_id = '$member[mb_id]' and od_ok = '' ");
						if(!$ODM[od_pack])  {
							
							if(!$od_pack) $od_pack=0;
								
								if($od_pack>0) {
									
									if($od_pack >= 10 && $od_pack <=14) { $od_hash = $od_pack * 33.4 + 20; } else 
									 if($od_pack >= 15 && $od_pack <=19) { $od_hash = $od_pack * 33.4 + 36; } else 
									 if($od_pack >= 20) { $od_hash = $od_pack * 33.4 + 66; } else { $od_hash = $od_pack * 33.4; }
									 
									$od_usdt = $od_pack * 1300;
									$od_date = date("Y-m-d",time());
								} else if($ODM[od_pack]>0) {
									
									$od_pack = $ODM[od_pack];
									$od_hash = $ODM[od_hash];
									$od_usdt = $ODM[od_usd];
									
								}
							
					?>			
						<form name=mailinglist method=post action='#' >
							<input type=hidden name=mode value=input>
							<input type=hidden name=mb_id value="<?php echo $member[mb_id] ?>">
							<input type=hidden name=od_packs value="<?=$od_pack?>">
							<input type=hidden name=od_hash value="<?=$od_hash?>">
						<?php } ?>		
						<div class="bill-box">
							<?php if(!$ODM[od_pack]) { $tag1 = 'danger'; } else { $tag1 = 'primary'; } ?>
							<h4 align=left><span class="badge badge-<?=$tag1?>">&nbsp; 1 단계 &nbsp;</span> : BTC 마이닝 수량 선택</h4>
							<?php 
								if(!$od_pack && !$ODM[od_pack])  { 
							?>
								<div class="mb-1">
									<img src="./btc.png" alt="image" class="imaged w100">
								</div>
							
							<?php } else { ?>
							<?php 
							 if($od_pack>0 && !$ODM[od_pack])  { 
									
									if($od_pack >= 10 && $od_pack <=14) { $ODM[od_hash] = $od_pack * 33.4 + 20; } else 
									if($od_pack >= 15 && $od_pack <=19) { $ODM[od_hash] = $od_pack * 33.4 + 36; } else 
									if($od_pack >= 20) { $od_hash = $od_pack * 33.4 + 66; } else { $ODM[od_hash] = $od_pack * 33.4; }									 
									
									$ODM[od_usd] = $od_pack * 1300;
									$ODM[od_pack] = $od_pack;
							 }
							?>
								
									
									<table width=100%>
									<tr><td rowspan=4 width=40%><div class="mb-1">
											<img src="./btc.png" alt="image" class="imaged w100">
										</div></td><td align=left><font size=3 color=black>수량 &nbsp; : &nbsp; <a href='#'><b><?=$ODM[od_pack]?></a> Unit</td></tr>
									<tr>           <td align=left><font size=3 color=black>해시 &nbsp; : &nbsp; <a href='#'><b><?=number_format($ODM[od_hash],1)?></a> TH/s</td></tr>
									<tr>           <td align=left><font size=3 color=black>금액 &nbsp; : &nbsp; <a href='#'><b><?=number_format($ODM[od_usd])?></a> USDT</td></tr>
								</table>
							<?php }  ?>
								
							<?php
								
								if(!$ODM[mb_id]) {
							?>		
							
							<div class="form-group boxed">
								<div class="input-wrapper">
									<label class="label" for="select4b"></label>

									
									<select class="form-control custom-select" id="select4b" required name="od_pack"  onchange="location.href='<?=$_SERVER[PHP_SELF]?>?od_pack='+this.value" >
										<option>BIC 마이닝 선택</option>
											<?php
												$is=1;
												
												do {
														$isth = $is*33.4;
														$isusdt = $is*1300;
											?>		
											<option value='<?=$is?>'><font size=2> <?=$is?>U   ⇒  <?=number_format($isusdt)?> USDT </font></option>
																						

											<?php 
												$is++;
												} while ($is<51);
											?>		
									</select>
									
								</div>
							</div>
							
							<!--<div class="price"><br>$ <?=number_format($lv01[lv_usd])?></div>-->
							<br>
							
							<div class="form-group  transparent">
								<button type="submit" class="btn btn-primary btn-block btn-lg">1단계 : 마이닝 수량 선택하기</button>
							</div>
						</div>
						
						
					</li>
					</form>
				</div>
			</div>                
		</div>
		<?php } ?>
	
	<?php
		
		if($ODM[mb_id]) {
	?>
	
	<br><br>
	
	<div class="row">
		<?php if(!$ODM[od_txid]) { $tag2 = 'danger'; } else { $tag2 = 'primary'; } ?>
		<h4 align=left><span class="badge badge-<?=$tag2?>">&nbsp; 2 단계 &nbsp;</span> : TXID 또는 내부이체 ID 입력</h4>
		 <form enctype='multipart/form-data' action='./index_btc_txidup.php' method='post'>
										
			<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>" >
			<input type="hidden" name="od_no" value='<?=$ODM[od_no]?>'>	
			 <div class="form-group boxed">
				<div class="input-wrapper">											
					<input type="text" class="form-control" name="od_txid" placeholder="TXID 또는 내부이체 ID 입력" value="<?=$ODM[od_txid]?>">
					<i class="clear-input">
						<ion-icon name="close-circle"></ion-icon>
					</i>
				</div>
			</div>
			<?php if($ODM[od_txid]) { ?>
				<button class="btn btn- fw-bold btn-outline-secondary btn-block" type="submit">TXID  수정하기</button>
			<?php } else { ?>
				<button class="btn btn- fw-bold btn-primary btn-block" type="submit">TXID  입력하기</button>
			<?php } ?>	
		</form>
	</div>

	<div height=10px>&nbsp; </div>
	<?php } ?>
	
	<div class="row">
		
		
	
	<?php if($ODM[od_txid] && !$ODM[od_pic]) { ?>	
	<?php if(!$ODM[od_pic]) { $tag3 = 'danger'; } else { $tag3 = 'primary'; } ?>
	 <h4 align=left><span class="badge badge-<?=$tag3?>">&nbsp; 3 단계 &nbsp;</span> : TXID 캡쳐 이미지 업로드</h4><br>
		
		<?php if($ODM[od_pic]) { ?>
										<a href='./img_upload.php?od_no=<?=$ODM[od_no]?>&od_pic=<?=$ODM[od_pic]?>' ><img src='/alu/pack/uploads_btc/<?=$ODM[od_pic]?>' width=240 ></a>
									<? } else { ?>
	
										<iframe id="embeded-content" name=frm_lvtest src="./img_upload_pic.php?od_no=<?=$ODM[od_no]?>"  width="100%" scrolling="no" frameborder="0"></iframe>							 
							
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
										
									<? } ?>
		
		
	</div>
	
		
	<?php } else if($ODM[od_txid] && $ODM[od_pic]) {  ?>
	<?php if(!$ODM[od_pic]) { $tag3 = 'danger'; } else { $tag3 = 'primary'; } ?>
	<h4 align=left><span class="badge badge-<?=$tag3?>">&nbsp; 3 단계 &nbsp;</span> : TXID 캡쳐 이미지 업로드</h4><br>
		
		<a href='./img_upload.php?od_no=<?=$ODM[od_no]?>&od_pic=<?=$ODM[od_pic]?>' ><img src='/alu/pack/uploads_btc/<?=$ODM[od_pic]?>' width=240 ></a> <br><br><br>
    </div>
	
	<h4 align=center><br><br><a href='#'>BTC 마이닝 패키지를 구매해 주셔서 감사합니다.</a> <br>
	</h4><br>
	
	
</div>

<?php 	
		}
		} 
		include_once('../_footer_app.html'); ?>
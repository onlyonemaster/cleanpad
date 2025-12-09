<?php include_once('_common.php'); 
  include_once('./_db_info.php');
  
  $page_title='BTC 마이닝';
  include_once('../_header_no.html');

if($_POST[mode]=="input"){ 
	
	//include_once ('./_balance_mb.php'); 

	$nowDate = date("Y-m-d H:i:s",time());
	
	
	//if($My_bal < $od_coin) alert('NFT 구매비용에서 ('.number_format($new_bal,2).' mJSC)가 부족합니다.');
	
	if($mb_id){

		$key="mb_id,       od_datetime,    od_pack,   od_usd,      od_type,     od_won,     od_pro,    od_pay,   od_year ";
		$value="'$mb_id', '$nowDate',     '$od_pack', '$od_usd',   'BTC',  '$od_won',  '$od_pro', '$od_pay', '$od_year' ";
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
	
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2180-3580', 'AleoUni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2270-9157', 'AleoUni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-5266-3580', 'AleoUni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
	//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-8005-5181', '파일코인 클럽 - 매출등록 알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
		
	}
	
	alert('TXID / 내부이체 ID를 입력하세요.');

} else {

?>

<!-- body -->
	 <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h1><?=$page_title?></h1>
           <!-- <h4>Create an account</h4>-->
        </div>
		
		<?php
			$ODM=sql_fetch("select * from aleo_order_btc where mb_id = '$member[mb_id]' and od_ok = '' ");
			if($ODM[mb_id]) {
		?>
		
		<div class="section mt-2">
            <div class="section-title"></div>
			
			<!--<div class="row"><br>
                <div class="col">
					<a href='./index_aleo.php'>
						<button type="button" class="btn btn-primary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="logo-tableau"></ion-icon>
							ALEO 채굴
						</button>
					</a>
                </div>
                <div class="col">
					<a href='./index_bit.php'>
						<button type="button" class="btn btn-secondary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="logo-bitcoin"></ion-icon>
							BIT 채굴
						</button>
					</a>
                </div>
            </div>-->
			
			 
			 <div class="row">
  
						 <li class="splide__slide">
						<?php
							//if($member[mb_id]=='292333') $member[mb_id]='292333';
							$sql = sql_query("select * from aleo_order_btc where mb_id = '$member[mb_id]' and od_ok = '' order by od_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
							<div class="bill-box">
								
									<h2>BTC 마이닝 신청 &nbsp;  <?php if(!$datan[od_pic1] && !$datan[od_txid]) { ?><a href="./_order_delete.php?od_no=<?=$datan[od_no]?>"  onclick="return confirm('신쳥내역을 삭제할까요?');">⛝삭제</a><?php } ?></h4>
									
									<div class="mb-1"><br>
										<img src="./btc.png" alt="image" class="imaged w140">
									</div>

								<div class="price"><br>신청일자 : <?=substr($datan[od_datetime],2,8)?></div>
								<div class="price">해시파워 : <a href='#'>BTC <?=number_format($datan[od_pack]*33.4,1)?> TH/s</a></div>
								<div class="price">신청금액 : <a href='#'><?=number_format($datan[od_usd])?></a>USDT</div>
								<div class="price"><table width=80% align=center><tr><td align=left></div>
									<br>
								</div>	
							</li>	
								<table width=100% align=center><tr><td>	
								<font size=2>1단계 : TXID 입력</font>			
								<?php if($datan[od_txid]) { ?>

										<form enctype='multipart/form-data' action='./index_btc_txidup.php' method='post'>
										
										<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>" >
										<input type="hidden" name="od_no" value='<?=$datan[od_no]?>'>	
										 <div class="form-group boxed">
											<div class="input-wrapper">											
												<input type="text" class="form-control" name="od_txid" placeholder="TXID 또는 내부이체 ID 입력" value="<?=$datan[od_txid]?>">
												<i class="clear-input">
													<ion-icon name="close-circle"></ion-icon>
												</i>
											</div>
										</div>

										<button class="btn btn- fw-bold btn-secondary btn-block" type="submit">TXID  수정하기</button>

									</form>
							
									<? } else { ?>
										
									<form enctype='multipart/form-data' action='./index_btc_txidup.php' method='post'>
										
										<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>" >
										<input type="hidden" name="od_no" value='<?=$datan[od_no]?>'>	
										 <div class="form-group boxed">
											<div class="input-wrapper">											
												<input type="text" class="form-control" id="text4b" name="od_txid" placeholder="TXID 또는 내부이체 ID 입력" value="<?=$datan[od_txid]?>">
												<i class="clear-input">
													<ion-icon name="close-circle"></ion-icon>
												</i>
											</div>
										</div>
										<button class="btn btn- fw-bold btn-primary btn-block" type="submit">TXID  또는 내부이체 ID 입력</button>
									</form>
										
									<? } ?>	
									
									</td></tr>
									<tr><td align=left>
									<?php if($datan[od_pic1]) { ?>
										<a href='./img_upload.php?od_no=<?=$datan[od_no]?>&od_pic=<?=$datan[od_pic1]?>' ><img src='/alu/pack/uploads_btc/<?=$datan[od_pic1]?>' width=240 ></a>
									<? } else { ?>
										<p><br><br>
										<font size=2>2단계 : TXID 캡쳐이미지 업로드 </font></p><br>
										<!--<a href='./img_upload.php?od_no=<?=$datan[od_no]?>&od_pic=<?=$datan[od_pic1]?>' class="btn btn-lg btn-primary" ><font size=3>TXID 캡쳐 이미지 업로드</font></a>-->
										<iframe id="embeded-content" name=frm_lvtest src="./img_upload_pic.php?od_no=<?=$datan[od_no]?>"  width="100%" scrolling="no" frameborder="0"></iframe>							 
							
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
								</td></tr></table>
								
								<div class="price">
								
								</div>
								<br>
								
								<!--<div class="form-group  transparent">
									<button type="submit" class="btn btn-primary btn-block btn-lg">Aleo 채굴 신청하기</button>
								</div>-->
							</div>
							<?  } ?>	
						
						
					</div>
				</div>                
            </div>			
        </div>
		
		
		
		<div class="section mt-2 mb-2">
            <div class="section-title">BTC 구매내역</div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table bg-">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">시작일</th>
								<th scope="col" class="text-center">종료일</th>
                                <th scope="col" class="text-center">해시</th>
                            </tr>
                        </thead>
                        <tbody>
						<?php	
							$sql = sql_query("select * from aleo_order_btc where mb_id = '$member[mb_id]' and od_ok = 'ok' order by od_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
			
								<tr class="fw-semibold fs-6 text-gray-500 text-center">
									<th scope="row"><?=substr($datan[od_stdate],2,8)?></td>															
									<th scope="row"><?=substr($datan[od_endate],2,8)?></td>	
									<td>
										<?=number_format($datan[od_pack]*33.4,1)?> TH/s
										<!--<?=number_format($datan[od_],2)?>
										<?php if($datan[od_pic1]) { ?><a href='/alu/pack/uploads_bit/<?=$datan[od_pic1]?>' target='_blank'> <img src='/alu/pack/uploads_bit/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>-->
									</td>
									<!--<td class="text-center">
									<?php if($datan[od_ok]=='ok') { ?> <?=$datan[od_ok]?> <?php } else { ?>
										  <a href="./_order_delete.php?od_no=<?=$datan[od_no]?>" class="btn btn- btn-default " onclick="return confirm('구매정보를 삭제할까요?');"><font color=white>삭제</font></a>
									<?php } ?>	
									</td>-->
								</tr>
							<?  } ?>													
							</tbody>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
		
		<div height=10px>&nbsp; </div>
	
		
		<?php } else { ?>
		
		<div class="section mt-2">
            <div class="section-title"></div>
			
			<!--<div class="row"><br>
                <div class="col">
					<a href='./index_aleo.php'>
						<button type="button" class="btn btn-secondary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="logo-tableau"></ion-icon>
							ALEO 채굴
						</button>
					</a>
                </div>
                <div class="col">
					<a href='./index_bit.php'>
						<button type="button" class="btn btn-primary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="logo-bitcoin"></ion-icon>
							BIT 채굴
						</button>
					</a>
                </div>
            </div>-->
			
			 <div class="section-title"></div>
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
						 <form name=mailinglist method=post action='#' >
								<input type=hidden name=mode value=input>
									<input type=hidden name=mb_id value="<?php echo $member[mb_id] ?>">
							<div class="bill-box">
								
									<h2>BITCOIN 채굴패키지</h4>
									
									<div class="mb-1"><br>
										<img src="./btc.png" alt="image" class="imaged w-50">
									</div>
									

									
								<div class="form-group boxed">
									<div class="input-wrapper">
										<label class="label" for="select4b"></label>
										<select class="form-control custom-select" id="select4b" required name="od_pack">
											<option>BITCOIN 마이닝 선택</option>
												<?php
													$is=1;
													do {
															$isth = $is*33.4;
															$isusdt = $is*1300;
												?>		
												<option value="<?=$is?>"><font size=2> <?=$is?>U   ⇒  <?=number_format($isusdt)?> USDT </font></option>                           
	
												<?php 
													$is++;
													} while ($is<51);
												?>		
										</select>
									</div>
								</div>
								
								<!--<div class="price"><br>$ <?=number_format($lv01[lv_usd])?></div>-->
								<br><br>
								
								<div class="form-group  transparent">
									<button type="submit" class="btn btn-primary btn-block btn-lg">BITCOIN 채굴 신청하기</button>
								</div>
							</div>
							
							
						</li>
						</form>
					</div>
				</div>                
            </div>
			
			
			
			
			
        </div>
               
                
               
<?php 	}
		}
		include_once('../_footer_app.html'); ?>
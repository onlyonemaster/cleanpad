<?php include_once('_common.php'); 
  include_once('./_db_info.php');
  
  $page_title='PACKAGE';
  include_once('../_header_no.html');

if($_POST[mode]=="input"){ 
	
	$nowDate = date("Y-m-d H:i:s",time());

	//$My_bal = 10;
	//$od_fil = 	$od_pack * $config[cf_4];
	//if($od_type=='DVC') { $od_dvc =  $od_pack * $config[cf_5]; } else { $od_dvc = 0; }
	
	//if($My_bal < $od_coin) alert('NFT 구매비용에서 ('.number_format($new_bal,2).' mJSC)가 부족합니다.');
	
	$od_usd=$od_pack*1000000;
	
	if($mb_id){

		//$key="mb_id,       od_datetime,    od_pack,       od_chu,     od_usd,     od_txid,    od_memo,   od_type ";
		//$value="'$mb_id', '$nowDate',     '$od_pack',    '$od_chu', '$od_dvc',  '$od_txid', '$od_memo', '$od_type' ";
		$key="mb_id,       od_datetime,  od_pack, 		 od_usd  ";
		$value="'$mb_id', '$nowDate',    '$od_pack', 	'$od_usd'	 ";
		$query="insert into app_order ($key) values ($value)";
		$result=sql_query($query,false);
	}
	
	alert('구매신청을 완료하였습니다.', '../');

} else {

?>

<!-- body -->
	
	 <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h1><?=$page_title?></h1>
           <!-- <h4>Create an account</h4>-->
        </div>
		
		<?php
			$ODM=sql_fetch("select * from app_order where mb_id = '$member[mb_id]' and od_ok = '' ");
			if($ODM[mb_id]) {
		?>
		
		<div class="section mt-2 mb-2">
            <div class="section-title">구매 신청</div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table bg-primary">
                       
                            <tr>
                                <td scope="col" class="text-center">일자</th>
								<th scope="col" class="text-center">금액</th>
                                <th scope="col" class="text-center">비고</th>
                            </tr>
                        
                        <tbody>
						<?php	
							$sql = sql_query("select * from app_order where mb_id = '$member[mb_id]' and od_ok = '' order by od_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
			
								<tr class="fw-semibold fs-6 text-gray-500 text-center">
									<td scope="row"><?=substr($datan[od_datetime],2,8)?></td>															
									
									<td class="text-right"><?=number_format($datan[od_usd])?></td>
									<td class="text-right"><a href='./_order_delete.php?od_no=<?=$datan[od_no]?>'><font color=white><ion-icon name="close-circle-outline"></ion-icon></font></a></td>
									
								</tr>
							<?  } ?>													
							</tbody>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
		<?php } ?>
		
		<div class="section mt-2">
            <div class="section-title"></div>
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
						 <form name=mailinglist method=post action='#' >
								<input type=hidden name=mode value=input>
									<input type=hidden name=mb_id value="<?php echo $member[mb_id] ?>">
							<div class="bill-box">
								
								<h1><?=$Package_Name?></h4>
								
								<div class="mb-1">
									<img src="../assets/img/daily_icon.png" alt="image" class="imaged w200">
								</div>
								<p>패키지 선택</p>
								

								
								<div class="input-group mb-5">
									<!--<span class="input-group-text">-</span>-->
									<select class="form-control" name="od_pack" aria-label="Select example" onchange="location.href='<?=$_SERVER[PHP_SELF]?>?mode=input&mb_id=<?php echo $member[mb_id] ?>&od_pack='+this.value">
										<option> 패키지를 선택하세요</option>
										<option value="1"   <? if ($od_pack=='1')  echo 'selected'; ?>> 1,000,000</option>
										<option value="3"   <? if ($od_pack=='3')  echo 'selected'; ?>> 3,000,000</option>
										<option value="5"   <? if ($od_pack=='5')  echo 'selected'; ?>> 5,000,000</option>
										<option value="10"  <? if ($od_pack=='10') echo 'selected'; ?>>10,000,000</option>
																			
										<!-- <option value="0.5">0.1 PPS &nbsp;   </option>-->
									</select>
									
								</div>															
								
								<?php
									if($od_pack) { 
										$price = $od_pack*0;
										$price_usdt = $od_pack*$pack_price;
										}
								?>

								<!--<div class="form-group boxed">
									<div class="input-wrapper">
										<label class="label" for="email4b">금액 (KRW)</label>
										<input type="email" class="form-control" id="email4b" value="<?=number_format($price)?>">
										<i class="clear-input">
											<ion-icon name="close-circle" role="img" class="md hydrated" aria-label="close circle"></ion-icon>
										</i>
									</div>
								</div>-->
								
								<!--<div class="form-group boxed">
									<div class="input-wrapper">
										<label class="label" for="email4b">KRW </label>
										<input type="email" class="form-control" id="email4b" value="<?=number_format($price_usdt)?>">
										<i class="clear-input">
											<ion-icon name="close-circle" role="img" class="md hydrated" aria-label="close circle"></ion-icon>
										</i>
									</div>
								</div>-->
								
							
								<!--<div class="form-group boxed">
									<div class="input-wrapper">
										<label class="label" for="email4b">설명자 ID</label>
										<input type="email" name="od_chu" class="form-control" id="email4b" value="">
										<i class="clear-input">
											<ion-icon name="close-circle" role="img" class="md hydrated" aria-label="close circle"></ion-icon>
										</i>
									</div>
								</div>-->
								
								
								<!--<div class="price"><br>$ <?=number_format($lv01[lv_usd])?></div>-->
								<br><br>
								
								<div class="form-group  transparent">
									<!--<a href='./action/?od_pack=<?=$od_pack?>'>	캡쳐이미지 페이지로 가기 -
									
									<button type="button" class="btn btn-primary btn-block btn-lg">신청하기</button>
									</a>-->
									<button type="submit" class="btn btn-primary btn-block btn-lg">신청하기</button>
								</div>
							</div>
						</li>
						</form>
					</div>
				</div>                
            </div>
			
			<!--
			<div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										<?=number_format($lv01[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv04[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv01[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv01[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv01[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv01[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv01[lv_code])?>" class="btn btn-primary btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>                
            </div>
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-success">
										<?=number_format($lv02[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv04[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv02[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv02[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv02[lv_total])?> 개</font></div>							
								
								<div class="price"><font size=3><?=number_format($lv02[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv02[lv_code])?>" class="btn btn-success btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
				
				
            </div>
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-warning mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-warning">
										<?=number_format($lv03[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv03[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv03[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv03[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv03[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv03[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv03[lv_code])?>" class="btn btn-warning btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
                
            </div>
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-danger mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-danger">
										<?=number_format($lv04[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv04[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv04[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv04[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv04[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv04[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv04[lv_code])?>" class="btn btn-warning btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>
			
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-danger mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-danger">
										<?=number_format($lv05[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv05[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv05[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv05[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv05[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv05[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv05[lv_code])?>" class="btn btn-danger btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>
			
			
			
			<div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-success">
										<?=number_format($lv11[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv11[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv11[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv11[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv11[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv11[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv11[lv_code])?>" class="btn btn-success btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>
			
			<div class="row">
                <div class="col">
					<div class="card text-white bg-info mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-info">
										<?=number_format($lv12[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv12[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv12[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv12[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv12[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv12[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv12[lv_code])?>" class="btn btn-info btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>-->
			
			 <!--<div class="row">
				
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										<!--<?=number_format($lv07[lv_code])?>- ->
									</i>
									<span class="chip-label">Star</span>
								</div>
								
								<div class="price"><br>패키지 추가구매</div><br><br>
								<div class="price"><font size=3>추가구매</font></div>
								<a href="./action/?lv_code=0" class="btn btn-primary btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
                
            </div>-->
			
			<!-- <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										9
									</i>
									<span class="chip-label">Level 9</span>
								</div>
								
								<div class="price"><br>$ 100</div>
								<p><font size=4>130,000원</font></p>
								<a href="#" class="btn btn-primary btn-block btn-sm">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										10
									</i>
									<span class="chip-label">Level</span>
								</div>
								
								<div class="price"><br>$ 100</div>
								<p><font size=4>130,000원</font></p>
								<a href="#" class="btn btn-primary btn-block btn-sm">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>-->
			
			
			
        </div>
               
                
               
<?php 	} 
		include_once('../_footer_app.html'); ?>
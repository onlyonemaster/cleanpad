<?php include_once('_common.php'); 
 include_once('./_db_info.php');
 $page_title='보너스 내역';
 include_once('../_header_app_join.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 p-1 text-center">
           <h4>추천수당 <font size=4>&</font> 출금신청</h1>
        </div>
		<?php include_once('../_bns_head.php'); ?>
		
		<div class="section mt-0 text-center p-1">
		<div class="card">
			

						<div class="table-responsive">
							<table class="table">
								<thead>
									<tr>
										<th class="text-center">번호</th>
										<th class="text-center">타입</th>
										<th class="text-center">포인트</th>
										<th class="text-center">아이디</th>
										<th class="text-center">등록일자</th>
									</tr>
								</thead>
								<tbody>
								<?php

									$rows = 10; // 페이징 수 설정										
									//$total_count = sql_fetch("select count(mb_id) as cnt from app_bns_3 where mb_id = '$member[mb_id]' ");
									$total_count = sql_fetch("
										(SELECT mb_id, sd_code, sd_kum, sd_datetime, sd_memo, bmb_id from app_bns_0 where sd_code = 'referral' and mb_id = '$member[mb_id]') 
										UNION 
										(SELECT mb_id, sd_code, sd_kum, sd_datetime, sd_memo, bmb_id from app_bns_3 where mb_id = '$member[mb_id]' )
										");
									$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
									if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
									$from_record = ($page - 1) * $rows; // 시작 열을 구함	
									
									//	$sql = sql_query("select * from app_bns_1 where mb_id = '$member[mb_id]'  order by sd_datetime desc limit $from_record, $rows");
									$sql =sql_query("
										(SELECT mb_id, sd_code, sd_kum, sd_datetime, sd_memo, bmb_id, sd_id from app_bns_0 where sd_code = 'referral' and mb_id = '$member[mb_id]') 
										UNION 
										(SELECT mb_id, sd_code, sd_kum, sd_datetime, sd_memo, bmb_id, sd_id from app_bns_3 where mb_id = '$member[mb_id]' )

										ORDER BY sd_datetime desc
										");
									for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함
										
										
								?>
										<tr class="fw-semibold fs-9 text-gray-800 text-center">
											<td style ='vertical-align:middle'><?=$datan[sd_id]?></td>
											<td style ='vertical-align:middle'>referral</td>
											<td style ='vertical-align:middle'><?=$datan[sd_kum]?></td>
											<td style ='vertical-align:middle'><?=$datan[sd_memo]?> <?=$datan[bmb_id]?></td>
											<td style ='vertical-align:middle'><?=substr($datan[sd_datetime],2,8)?> 추천
											<?php
												//$Chul_chk = sql_fetch("select * from app_withdraw where mb_id = '$datan[mb_id]'  ");
												if ($datan[sd_memo]=='[TR]') {
													$Chul = sql_fetch("select * from app_withdraw where mb_id = '$member[mb_id]' and wt_gubun = 'chu0' and  sd_id = '$datan[sd_id]' ");
													
												
												} else {
													$Chul = sql_fetch("select * from app_withdraw where mb_id = '$member[mb_id]' and wt_gubun = 'chu3' and  sd_id = '$datan[sd_id]' ");
												
												
												}
											?>				
												
											<?php if ($Chul[sd_id]) { ?>
												
												<br><?=substr($Chul[wt_datetime],2,8)?> 출금
												
											<?php } else { ?>
												
												<?php  if ($datan[sd_kum]>0) { ?>
													<br>
													<a href='../chu_withdraw/?gubun=<?=$datan[sd_memo]?>&sd_id=<?=$datan[sd_id]?>'><button type="button" class="btn btn-primary btn-sm me-1 mb-1" onclick="return confirm('출금신청을 할까요?');">
														출금 신청
													</button></a>
												<?php  } ?>
												
											<?php } ?>
													
												
												
												
											
											</td>	
										</tr>																					
									<?  } ?>
									<?  if($total_count[cnt] > $rows) { ?>
										<tr height=35>
											<td align=center colspan=3>
											<p align=center>
												<? echo get_paging($config[cf_write_pages], $page, $total_page, "".$_SERVER['PHP_SELF']."?from_record=".$from_record."&sort_cont=".$sort_cont."&sd_pay_date=".$sd_pay_date."&sfl=".$sfl."&stx=".$stx."&page="); ?>
											</p>
											</td>
										</tr>
									<?  } ?>	
									</tbody>
									
								</tbody>
							</table>
						</div>
					</div>
					
				   
			</div>
		</div>
    <!-- * App Capsule -->





<?php include_once('../_footer_app_new.html'); ?>
<?php include_once('_common.php'); 
  include_once('./_db_info.php');
  
  $page_title1='출금 신청';
  $page_title1_link='withdraw';
  $page_title2='출금 내역';
  $page_title2_link='withdraw_list';
  include_once('../_header_app_new.html');


?>
 <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 text-center">
            <h3><!--<a href='/app/<?=$page_title1_link?>'><font color=gray><?=$page_title1?></a></font></a> <font color=gray>&nbsp;|&nbsp;</font> --><a href='/app/<?=$page_title2_link?>'><?=$page_title2?></a></h1>
        </div>
		<?php // include_once('../_bns_head_mine.php'); ?>
		
		<div class="section mt-0 text-center p-0">
						<div class="table-responsive">
							<table class="table">
								<thead>
									<tr>
										<td >No</th>
										<td >일자</th>
										<td >신청액</th>
										<td >수수료</th>
										<td >금액</th>
										<td >&nbsp;</th>
										<td ></th>
									</tr>
								</thead>
								<tbody>
								<?php
			
									$rows = 5; // 페이징 수 설정										
									$total_count = sql_fetch("select count(mb_id) as cnt from app_withdraw where mb_id = '$member[mb_id]'  ");
									$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
									if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
									$from_record = ($page - 1) * $rows; // 시작 열을 구함	
									
									//$sql = sql_query("select * from aleo_sudang_d2 where mb_id = '$member[mb_id]' order by od_datetime desc limit $from_record, $rows");
									$sql = sql_query("select * from app_withdraw where mb_id = '$member[mb_id]' order by wt_datetime desc limit $from_record, $rows");
									for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함
										if ($datan[od_ipkum]== '1') { $od_ipkum='주문신청'; } else
										if ($datan[od_ipkum]== '2') { $od_ipkum='입금확인'; } else
										if ($datan[od_ipkum]== '3') { $od_ipkum='인정매출'; } else
										if ($datan[od_ipkum]== '4') { $od_ipkum='외상매출'; } else { $od_ipkum=''; }
										
										if ($datan[wt_ok]== 'ok') { $wt_ok='처리완료'; } else { $wt_ok='준비중'; }
								?>
										
										<tr class="fw-semibold fs-9 text-gray-800 text-center">
											<td colspan=7>
												<!--<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#accordion<?=$datan[wt_no]?>">-->
												
												<div class="accordion">
			 
													<div id="headingOne">
													  <h6 class="mb-0">
														<button class="btn btn-link" data-toggle="collapse" data-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">														 
															<table><tr>
																<td class="text-CENTER"><ion-icon name="wallet-outline"></ion-icon></td>
																<td class="text-right"><?=number_format($datan[wt_no])?></td>
																<td width="110px" scope="row"><?=substr($datan[wt_datetime],0,10)?><br><?=substr($datan[wt_datetime],10,10)?></td>
																<td class="text-right"><?=number_format($datan[wt_kum])?></td>
																<td class="text-right"><?=number_format($datan[wt_susu])?></td>
																<td class="text-right"><?=number_format($datan[wt_sil_kum])?></td>	
															</tr></table>
													
														</button>
													  </h6>
													</div>

													<div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordion">
													  <div class="card-body">
														<table>
														  <tr>
														    <td class="text-left">입금될 금액</td>
															<td class="text-right"><?=number_format($datan[wt_ipkum])?></td>
														  </tr>
														  <tr>
														    <td class="text-left">SP 금액</td>
															<td class="text-right"><?=number_format($datan[sp_kum])?></td>
														  </tr>
														  <tr>
														    <td class="text-left">은행</td>
															<td class="text-right"><?=$datan[wt_bank]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">계좌</td>
															<td class="text-right"><?=$datan[wt_bank_no]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">예금주</td>
															<td class="text-right"><?=$datan[wt_bank_ju]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">상황</td>
															<td class="text-right"><?=$wt_ok?></td>
														  </tr>
														</table>
													  </div>
													</div>
													
													<div id="accordion<?=$datan[wt_no]?>" class="accordion-collapse collapse" data-bs-parent="#accordionExample2">
													<div class="accordion-body">
														<table>
														  <tr>
														    <td class="text-left">입금될 금액</td>
															<td class="text-right"><?=number_format($datan[wt_ipkum])?></td>
														  </tr>
														  <tr>
														    <td class="text-left">SP 금액</td>
															<td class="text-right"><?=number_format($datan[sp_kum])?></td>
														  </tr>
														  <tr>
														    <td class="text-left">은행</td>
															<td class="text-right"><?=$datan[wt_bank]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">계좌</td>
															<td class="text-right"><?=$datan[wt_bank_no]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">예금주</td>
															<td class="text-right"><?=$datan[wt_bank_ju]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">상황</td>
															<td class="text-right"><?=$wt_ok?></td>
														  </tr>
														</table>
													</div>
												</div>
												  

												</div>
													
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
		
		<div class="section mt-0 text-center p-0">
						<div class="table-responsive">
							<table class="table">
								<thead>
									<tr>
										<td >No</th>
										<td >일자</th>
										<td >신청액</th>
										<td >수수료</th>
										<td >금액</th>
										<td >&nbsp;</th>
										<td ></th>
									</tr>
								</thead>
								<tbody>
								<?php
			
									$rows = 5; // 페이징 수 설정										
									$total_count = sql_fetch("select count(mb_id) as cnt from app_withdraw where mb_id = '$member[mb_id]'  ");
									$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
									if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
									$from_record = ($page - 1) * $rows; // 시작 열을 구함	
									
									//$sql = sql_query("select * from aleo_sudang_d2 where mb_id = '$member[mb_id]' order by od_datetime desc limit $from_record, $rows");
									$sql = sql_query("select * from app_withdraw where mb_id = '$member[mb_id]' order by wt_datetime desc limit $from_record, $rows");
									for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함
										if ($datan[od_ipkum]== '1') { $od_ipkum='주문신청'; } else
										if ($datan[od_ipkum]== '2') { $od_ipkum='입금확인'; } else
										if ($datan[od_ipkum]== '3') { $od_ipkum='인정매출'; } else
										if ($datan[od_ipkum]== '4') { $od_ipkum='외상매출'; } else { $od_ipkum=''; }
										
										if ($datan[wt_ok]== 'ok') { $wt_ok='처리완료'; } else { $wt_ok='준비중'; }
								?>
										
										<tr class="fw-semibold fs-9 text-gray-800 text-center">
											<td colspan=7>
												<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
													data-bs-target="#accordion<?=$datan[wt_no]?>">
													
													<table><tr>
														<td class="text-right"><?=number_format($datan[wt_no])?></td>
														<td width="110px" scope="row"><?=substr($datan[wt_datetime],0,10)?><br><?=substr($datan[wt_datetime],10,10)?></td>
														<td class="text-right"><?=number_format($datan[wt_kum])?></td>
														<td class="text-right"><?=number_format($datan[wt_susu])?></td>
														<td class="text-right"><?=number_format($datan[wt_sil_kum])?></td>	
													</tr></table>
												</button>
												 <div id="accordion<?=$datan[wt_no]?>" class="accordion-collapse collapse" data-bs-parent="#accordionExample2">
													<div class="accordion-body">
														<table>
														  <tr>
														    <td class="text-left">입금될 금액</td>
															<td class="text-right"><?=number_format($datan[wt_ipkum])?></td>
														  </tr>
														  <tr>
														    <td class="text-left">SP 금액</td>
															<td class="text-right"><?=number_format($datan[sp_kum])?></td>
														  </tr>
														  <tr>
														    <td class="text-left">은행</td>
															<td class="text-right"><?=$datan[wt_bank]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">계좌</td>
															<td class="text-right"><?=$datan[wt_bank_no]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">예금주</td>
															<td class="text-right"><?=$datan[wt_bank_ju]?></td>
														  </tr>
														  <tr>
														    <td class="text-left">상황</td>
															<td class="text-right"><?=$wt_ok?></td>
														  </tr>
														</table>
													</div>
												</div>
													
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
	</div>	


    </div>
    <!-- * App Capsule -->

            
<?php 	include_once('../_footer_app_new.html'); ?>
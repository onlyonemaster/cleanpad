<?php include_once('_common.php'); 
 include_once('./_db_info.php');
 $page_title='보너스 내역';
 include_once('../_header_app2.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 text-center">
            <h4>추천 </h1>
        </div>
		<?php include_once('../_bns_head_income.php'); ?>
		
		<div class="section mt-0 text-center p-1">
		<div class="card">
			

						<div class="table-responsive">
							<table class="table table-striped bg-">
								<thead>
									<tr>
										<th scope="col" class="text-center">날짜</th>
										<th scope="col" class="text-center">데일리</th>
										<th scope="col" class="text-center">금액</th>
									</tr>
								</thead>
								<tbody>
								<?php

									$rows = 10; // 페이징 수 설정										
									$total_count = sql_fetch("select count(mb_id) as cnt from app_bns_1 where mb_id = '$member[mb_id]' ");
									$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
									if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
									$from_record = ($page - 1) * $rows; // 시작 열을 구함	
									
									//$sql = sql_query("select * from aleo_sudang_d2 where mb_id = '$member[mb_id]' order by sd_datetime desc limit $from_record, $rows");
									$sql = sql_query("select * from app_bns_1 where mb_id = '$member[mb_id]'  order by sd_datetime desc limit $from_record, $rows");
									for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함
								?>
					
										<tr class="fw-semibold fs-9 text-gray-800 text-center">
											<td scope="row"><?=substr($datan[sd_datetime],0,10)?><br><?=substr($datan[sd_datetime],10,10)?></td>															
											<td><!--<?=$mine_title1?><br>--><?=$datan[mb_id]?></td>
											<td class="text-right"><?=number_format($datan[sd_kum])?><!--<br>($<?=number_format($datan[sd_kum]*$Al_val,4)?>)--></td>
																				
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





<?php include_once('../_footer_app_new.html'); ?>
<?php include_once('_common.php'); 
  include_once('./_db_info.php');
  
  $page_title='추천수당';
  include_once('../_header_app_new.html');

?>
 <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 text-center">
            <h4><?=$page_title?></h1>
			 <!-- <h2><a href='/app/pack/'><?=$page_title?></a> &nbsp;|&nbsp; 구매 리스트</h1> -->
        </div>
		<?php // include_once('../_bns_head_mine.php'); ?>
		
		<div class="section mt-0 text-center p-1">
		<div class="card">
			

						<div class="table-responsive">
							<table class="table table-striped">
								<thead>
									<tr>
										<td scope="col" class="text-center">번호</th>
										<td scope="col" class="text-center">상품명</th>
										<th scope="col" class="text-center">갯수</th>
										<th scope="col" >처리</th>
										<th scope="col" >등록날짜</th>
										
									</tr>
								</thead>
								<tbody>
								<?php

									$rows = 10; // 페이징 수 설정										
									$total_count = sql_fetch("select count(mb_id) as cnt from app_order where mb_id = '$member[mb_id]'  ");
									$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
									if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
									$from_record = ($page - 1) * $rows; // 시작 열을 구함	
									
									$sql = sql_query("select * from app_order where mb_id = '$member[mb_id]' order by od_datetime desc limit $from_record, $rows");
									//$sql = sql_query("select * from app_order where mb_id = '$member[mb_id]' order by od_datetime desc limit $from_record, $rows");
									for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함
										if ($datan[od_ipkum]== '1') { $od_ipkum='주문신청'; } else
										if ($datan[od_ipkum]== '2') { $od_ipkum='입금확인'; } else
										if ($datan[od_ipkum]== '3') { $od_ipkum='인정매출'; } else
										if ($datan[od_ipkum]== '4') { $od_ipkum='외상매출'; } else { $od_ipkum=''; }
										
										if ($datan[od_pum]== '1') { $od_pum='110만'; } else
										if ($datan[od_pum]== '3') { $od_pum='330만'; } else
										if ($datan[od_pum]== '5') { $od_pum='550만'; } else
										if ($datan[od_pum]== '10') { $od_pum='1100만'; } else { $od_pum=''; }
										
										if ($datan[od_magam]== '1') { $od_magam='<span class="badge badge-info">완료</span>'; } else { $od_magam=''; }
								?>
					
										<tr class="fw-semibold fs-9 text-gray-800 text-center">
											<td class="text-right"><?=number_format($datan[od_no])?></td>
																										
											<td class="text-right"><?=$od_pum?></td>
											<td class="text-right"><?=$datan[od_pack]?></td></td>
											<td class="text-right"><?=$od_magam?></td></td>
											<td scope="row"><?=substr($datan[od_datetime],2,8)?><br><?=substr($datan[od_datetime],10,10)?></td>									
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
<?php include_once('_common.php'); 
 include_once('./_db_info.php');
 $page_title='보너스 내역';
 include_once('../_header_app_new.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 text-center">
            <h4>산하매출 </h1>
        </div>
		<?php include_once('../_bns_head_minen.php'); ?>
		
			<div class="section mt-0 text-center p-1">
				<div class="card">
			

					<div class="table-responsive">
						<table class="table table-striped">
							<thead>
								<tr>
									<th scope="col" class="text-center">번호</th>
									<th scope="col" class="text-center">날짜</th>
									<th scope="col" class="text-center">아이디</th>
									<th scope="col" class="text-center">매출액</th>
								</tr>
							</thead>
							<tbody>
							
							<?
								$sql = sql_query("select * from app_order ");
								$no_num = 0;
								for ($i=0; $data=sql_fetch_array($sql); $i++) {
									$no_num = $no_num + 1;
									$pg_num = $no_num + $from_record;

									$depth=$data[mb_depth];

									//레그뎁스 구하기
									$Uni_tree = $data[mb_id];
									$lv_cnt=0;
									do {
										
										$LEG=sql_fetch("select * from g5_member where mb_id='$Uni_tree' ");
										if($LEG[mb_id]==$member[mb_id]) {											
											$lv_cnt = 999;
											$leg_sum= $leg_sum + $data[mb_mysum];
											$leg_sum2= $leg_sum2+ $data[mb_mysum2];
							?>                
											<tr>
												<td align=center><?=$data[od_no]?></td>
												<td align=center><?=substr($data[od_datetime],0,10)?></td> 
												<td align=center ><a href='mb_searchs.html?srch_id=<?=$data[mb_id]?>'><?=$data[mb_id]?></a></td>
												<td align=right><?=number_format($data[od_pv])?></td>
																			
											</tr>
							<? 
										} else {
											$Uni_tree = $LEG[mb_chu];
											$lv_cnt++;	

									}
								
								} while($lv_cnt <= 998);

							?> 
								<? } ?>	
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
<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='센터 리스트';
include_once('../_header_no.html');
?>

<!-- App Capsule -->
    <div id="appCapsule">

		<!--<div class="listview-title mt-2"></div>
		<ul class="listview simple-listview inset">
            <li>공지사항</li>
        </ul>-->
        <div class="section mb-5 p-2">
			
		 <div class="row"><br>
                <div class="col">
					<a href='index_cnt1.php'>
						<button type="button" class="btn btn-primary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="add-circle-outline"></ion-icon>
							센터 명단
						</button>
					</a>
                </div>
                <div class="col">
					<a href='index_cnt2.php'>
						<button type="button" class="btn btn-secondary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="remove-circle-outline"></ion-icon>
							센터수익
						</button>
					</a>
                </div>
            </div>
		
		<div class="card">
	
		</div>
		<br>
			<div class="card">
				<div class="card-body">
					
					 <div class="table-responsive">
						<table class="table">
							<thead>
								<tr>
									<th scope="col">Date</th>
									<th scope="col">센터/추천</th>
									<th scope="col">비고</th>
								</tr>
							</thead>
							<?

								$sql = sql_query("select * from dm_center where cnt_id = '$member[mb_id]' or cnt_chu_id = '$member[mb_id]' ");
								
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
							
								//$chuod=sql_fetch("select sum(od_usd) as sm from dm_order where mb_id='$datan[mb_id]' and od_ok = 'ok' ");
								
								if($datan[cnt_chu_id] == $member[mb_id]) $cnt_gubun = 'ctc';
							?>
							<!--begin::Table body-->
							<tbody>
								<tr>
									<td ><?=substr($datan[cnt_sdate],2,8)?></td>
									<td ><?=$datan[mb_id]?></td>
									<td align=center><?=number_format($chuod[sm])?></td>
								</tr>
								
								
							<?  } ?>
							<tr height=35>
								<td align=center colspan=2>
								<p align=center>
									<? echo get_paging($config[cf_write_pages], $page, $total_page, "./_dw_cash.html?from_record=".$from_record."&sort_cont=".$sort_cont."&s_tag=".$s_tag."&sfl=".$sfl."&stx=".$stx."&page="); ?>
								</p>
								</td>
							</tr>
							
							</tbody>
						</table>
								
				</div>
			</div>
		</div>

     </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_no.html'); ?>
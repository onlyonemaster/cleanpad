<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='추천 관리';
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
					<a href='index_chu10man.php'>
						<button type="button" class="btn btn-secondary btn- me-1 mb-1  btn-block">
							<!--<ion-icon name="add-circle-outline"></ion-icon>-->
							추천수익 목록
						</button>
					</a>
                </div>
                <div class="col">
					<a href='index_chu10man1.php'>
						<button type="button" class="btn btn-secondary btn- me-1 mb-1  btn-block">
							<!--<ion-icon name="remove-circle-outline"></ion-icon>-->
							현금지급
						</button>
					</a>
                </div>
				<div class="col">
					<a href='index_chu10man2.php'>
						<button type="button" class="btn btn-primary btn- me-1 mb-1  btn-block">
							<!--<ion-icon name="remove-circle-outline"></ion-icon>-->
							2.5 재테크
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
									<th scope="col">가입일</th>
									<th scope="col">추천 ID</th>
									<th scope="col">금액</th>
									<th scope="col">재테크</th>
								</tr>
							</thead>
							<?

								$sql = sql_query("select * from dmc_chu_usd where mb_id = '$member[mb_id]' and cs_sd_chu_in > 0  and cs_gubun = 'asset' ");  //and cs_memo = 'jkc' 
								
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
							
								//$chuod=sql_fetch("select sum(od_usd) as sm from dmc_chu_usd where mb_id='$datan[mb_id]' and cs_memo = 'jkc' ");
								
								
								if($datan[cs_memo]=='jkc') { $gubun='직추'; } else
								if($datan[cs_memo]=='ct') { $gubun='센터'; } else 
								if($datan[cs_memo]=='ctc') { $gubun='센추'; } else { $gubun=''; }										
									
								$sd_kum = $datan[cs_sd_chu_in]*1300;
								$sd_kum_pnt = $datan[cs_sd_chu_in]*25;
							?>
							<!--begin::Table body-->
							<tbody>
								<tr>
									<td ><?=substr($datan[cs_datetime],2,8)?></td>
									<td ><?=$datan[bmb_id]?> (<?=$gubun?>)</td>
									<td align=center>$<?=number_format($datan[cs_sd_chu_in])?></td>
									<td align=center><?=number_format($sd_kum_pnt)?></td>
								</tr>
								
								
							<?  } ?>
							<tr height=35>
								<td align=center colspan=2>
								<p align=center>
									<? echo get_paging($config[cf_write_pages], $page, $total_page, "./_dw_cash.html?from_record=".$from_record."&sort_cont=".$sort_cont."&s_tag=".$s_tag."&sfl=".$sfl."&stx=".$stx."&page="); ?>
								</p>
								</td>
							</tr>
							<tr height=35>
								<td align=center colspan=4>
								<p align=center>
									
									재테크 선택시 금액의 2.5배를 <b>자산으로 즉시 추가됩니다.</b>.
									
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
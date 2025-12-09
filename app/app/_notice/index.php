<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='공지사항';
include_once('../_header_app_join.html');
?>

	<!-- App Capsule -->
    <div id="appCapsule">

        <!--<div class="listview-title mt-2"></div>
		<ul class="listview simple-listview inset">
            <li>공지사항</li>
        </ul>-->
        <div class="section mb-5 p-2">
			<div class="card">
				<div class="card-body">
					
					 <div class="table-responsive">
						<table class="table">
							<thead>
								<tr>
									<th scope="col">Date</th>
									<th scope="col">Notice</th>
								</tr>
							</thead>
							<?
								$s_tag = "asc";
								$sort_cont = 'wr_datetime';
								$rows = 10; // 페이징 수 설정
								
								$total_count = sql_fetch("select count(mb_id) as cnt from g5_write_notice  order by $sort_cont $s_tag");

								$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
								if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
								$from_record = ($page - 1) * $rows; // 시작 열을 구함	
								
								$sql = sql_query("select * from g5_write_notice order by wr_datetime desc limit $from_record, $rows");
								
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
							
								$fed = sql_fetch("select  mb_id  from aj_feeding WHERE mb_id = '$datan[mb_id]' ");	
								
							?>
							<!--begin::Table body-->
							<tbody>
								<tr>
									<td ><?=substr($datan[wr_datetime],0,10)?></td>
									<td><a href='index_list.php?wr_id=<?=$datan[wr_id]?>' ><?=$datan[wr_subject]?></a></td>
								</tr>
								
								
							<?  } ?>
							<tr height=35>
								<td align=center colspan=2>
								<p align=center>
									<? echo get_paging($config[cf_write_pages], $page, $total_page, "./index_list.php?from_record=".$from_record."&sort_cont=".$sort_cont."&s_tag=".$s_tag."&sfl=".$sfl."&stx=".$stx."&page="); ?>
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
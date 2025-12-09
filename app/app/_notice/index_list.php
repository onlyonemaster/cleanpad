<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='공지사항';
include_once('../_header_no.html');
?>

	<!-- App Capsule -->
    <div id="appCapsule">
		<?
			$not = sql_fetch("select *  from g5_write_notice where wr_id = '$wr_id' order by wr_datetime desc ");						
		?>
        <div class="listview-title mt-2"></div>
		<ul class="listview simple-listview inset">
            <li><font size=3><?=$not[wr_subject]?></font></li>
        </ul>
        <div class="section mb-5 p-2">
			<div class="card">
				<div class="card-body">
					
					<p align=left><font size=3><?=$not[wr_content]?></font></p>
				</div>	 
			</div>
		</div>		
    </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_no.html'); ?>
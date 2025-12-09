<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='일대일 문의';
include_once('../_header_no.html');
?>

        <!-- App Capsule -->
    <div id="appCapsule">

        
        <div class="listview-title mt-2"></div>
        <ul class="listview simple-listview inset">

            <li>일대일 문의 1</li>
        </ul>

        

    </div>
    <!-- * App Capsule -->






<?php include_once('../_footer_no.html'); ?>
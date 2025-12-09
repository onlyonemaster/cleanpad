<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='충전관리';
include_once('../_header_no.html');
?>

<!-- App Capsule -->
    <div id="appCapsule">

		

     </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_no.html'); ?>
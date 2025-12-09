<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='이벤트';
include_once('../_header_app.html');
?>

<!-- App Capsule -->
    

     </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_no_no.html'); ?>
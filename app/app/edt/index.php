<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

?>

<?php 

$page_title=$config[cf_title];
include_once('../_header_no1.html');

?>

	
          
               
<?php 
	include_once('../_footer_no1.html'); 
?>
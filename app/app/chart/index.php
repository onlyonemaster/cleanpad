<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='조직도';
include_once('../_header_app_new.html');
?>

<!-- App Capsule -- >
    <div id="appCapsule">

		<!--begin::Menu- ->
		<iframe id="embeded-content" name=frm_lvtest src="./tree_bin_new.php?search_id=<?=$member[mb_id]?>"  width='100%' height='700' scrolling='no' frameborder="0"></iframe>
		
		<script type="text/javascript">
		function resize_frame(id) {
			var frm = document.getElementById("embeded-content");
			function resize() {
				frm.style.height = "auto";	// set default height for Opera
				contentHeight = frm.contentWindow.document.documentElement.scrollHeight;
				frm.style.height = contentHeight + 23 "px";	// 23px for IE7
			}
			if (frm.addEventListener) {
				frm.addEventListener('load', resize, false);
			} else {
				frm.attachEvent('onload', resize);
			}
		}
		resize_frame('embeded-content');
		</script>

     </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_app_new.html'); ?>
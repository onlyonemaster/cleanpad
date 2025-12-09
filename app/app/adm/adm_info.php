<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

if($_POST[mode]=="input"){

		

	if($member[mb_id] == 'hangulro') {
		
		$sqls = " update g5_config
					set 
						cf_1_subj	= '$cf_1_subj',
						cf_2_subj	= '$cf_2_subj',
						cf_3_subj	= '$cf_3_subj',
						cf_4_subj	= '$cf_4_subj',
						cf_5_subj	= '$cf_5_subj'
						
					where cf_title = 'HAN GUL RO' ";              
		sql_query($sqls);
	}
	
	
	alert('관리자 정보를 수정하였습니다.');

} else {

$page_title='계정관리';
include_once('../_header_no_adm.html');
?>


	<!-- App Capsule -->
    <div id="appCapsule">

		<div class="section mb-0 p-1">
			<form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<input type="hidden" name="mb_id" value="<?=$MB[mb_id]?>">
				<div class="listview-title mt-0">관리자 정보수정</div>
                <div class="card">
                    <div class="card-body"> 
						
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>관리자 USDT 월렛</font></label>
                                <input type="text" class="form-control" name="cf_1_subj" id="mb_name" autocomplete="off"
                                    value='<?=$config[cf_1_subj]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name"><font color=green>관리자 EDT 월렛</font></label>
                                <input type="text" class="form-control" name="cf_2_subj" id="mb_name" autocomplete="off"
                                    value='<?=$config[cf_2_subj]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">관리자 입금계좌</label>
                                <input type="text" class="form-control" name="cf_3_subj" id="mb_name" autocomplete="off"
                                    value='<?=$config[cf_3_subj]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">현금출금 수수료</label>
                                <input type="text" class="form-control" name="cf_4_subj" id="mb_name" autocomplete="off"
                                    value='<?=$config[cf_4_subj]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						 <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">EDT출금 수수료</label>
                                <input type="text" class="form-control" name="cf_5_subj" id="mb_name" autocomplete="off"
                                    value='<?=$config[cf_5_subj]?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
                    </div>
                </div>

				<div style="height:20px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-">관리자 정보수정</button>
                </div>

            </form>
        </div>
		<?php } ?>
		


    </div>
    <!-- * App Capsule -->                
               
<?php include_once('../_footer_no.html'); ?>

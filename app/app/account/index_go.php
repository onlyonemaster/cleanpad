<?php include_once('_common.php');
if (!$member[mb_id]) goto_url('/bbs/login.php');
if ($member[mb_level] == 10) goto_url('/Admin/');

if ($_POST[mode] == "input") {

    //$mb_id=$member[mb_id];
    //$mb_name=$_POST[mb_name];

    //$mb_1 = $_POST[mb_1];
    //$mb_2 = $_POST[mb_2];
    //$mb_3 = $_POST[mb_3];

    $mb_addr3 = sql_real_escape_string($mb_addr3);
    $mb_wallet_fil = sql_real_escape_string($mb_wallet_fil);
    $mb_email = sql_real_escape_string($mb_email);
    $mb_hp = sql_real_escape_string($mb_hp);
    $metawave_uid = sql_real_escape_string($metawave_uid);
    $english_address = sql_real_escape_string($english_address);
    $personal_customs_code = sql_real_escape_string($personal_customs_code);

    if ($mb_password <> '' && $mb_password == $mb_password2) {

        $sqls = " update g5_member
					set 
						mb_password = '" . get_encrypt_string($mb_password) . "'
						
					where mb_id = '$member[mb_id]' ";
        sql_query($sqls);
    } else {
        $sqls = " update g5_member
					set 
						mb_addr3	= '{$mb_addr3}',
						mb_email		= '{$mb_email}',
						mb_hp 			= '{$mb_hp}',
						mb_1 			= '{$mb_1}',
						mb_2 			= '{$mb_2}',
						mb_3 			= '{$mb_3}',
                        metawave_uid    = '{$metawave_uid}',    
                        english_address = '{$english_address}',
                        personal_customs_code   = '{$personal_customs_code}'
						
					where mb_id = '{$member[mb_id]}' ";
        $results = sql_query($sqls);
    }
    
    if ($results) {
        alert('회원정보를 수정하였습니다.');
    } else {
        $error_check = sql_query("SHOW WARNINGS");
        $error_message = '';
        if ($error_row = mysqli_fetch_assoc($error_check)) {
            $error_message = $error_row['Message'];
        }
        alert('회원정보 수정에 실패했습니다. 오류: ' . $error_message);
    }
} else {

    $page_title = '계정관리';
    include_once('../_header_no.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">

        <div class="listview-title mt-1"></div>

        <div class="section mb-0 p-2">
            <form name=mailinglist method=post action='#'>
                <input type="hidden" name="mode" value="input">
                <div class="listview-title mt-0">비밀번호 변경</div>
                <div class="card">
                    <div class="card-body">

                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="password1">비밀번호</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="비밀번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                            <div style="height:10px;">&nbsp;</div>
                            <div class="input-wrapper">
                                <label class="label" for="password1">비밀번호 확인</label>
                                <input type="password" class="form-control" name="mb_password2" id="password1" autocomplete="off"
                                    placeholder="비밀번호 확인">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <!-- <div class="form-group boxed">
                            <div class="input-wrapper"><br>
                                <label class="label" for="password1">보안번호 변경</label>
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="보안번호">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
							<div style="height:10px;">&nbsp;</div>
							<div class="input-wrapper">
                                <input type="password" class="form-control" name="mb_password" id="password1" autocomplete="off"
                                    placeholder="보안번호 확인">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>-->

                    </div>
                </div>

                <div style="height:20px;">&nbsp;</div>
                <!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">비밀변호 변경</button>
                </div>

            </form>
        </div>

        <div class="section mb-0 p-2">
            <form name=mailinglist method=post action='#'>
                <input type="hidden" name="mode" value="input">
                <div class="listview-title mt-0">계정정보 변경</div>
                <div class="card">
                    <div class="card-body">
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">휴대폰</label>
                                <input type="text" class="form-control" name="mb_hp" id="mb_name" autocomplete="off"
                                    value='<?= $member[mb_hp] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">이메일</label>
                                <input type="text" class="form-control" name="mb_email" id="mb_name" autocomplete="off"
                                    value='<?= $member[mb_email] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">
                                    <font color=green>우편 번호</font>
                                </label>
                                <input type="text" class="form-control" name="mb_addr3" id="mb_name" autocomplete="off"
                                    value='<?= $member[mb_addr3] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">
                                    <font color=green> Metawave UID</font>
                                </label>
                                <input type="text" class="form-control" name="metawave_uid" id="mb_name" autocomplete="off"
                                    value='<?= $member[metawave_uid] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">영문 주소</label>
                                <input type="text" class="form-control" name="english_address" id="mb_name" autocomplete="off"
                                    value='<?= $member[english_address] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">개인 통관 번호</label>
                                <input type="text" class="form-control" name="personal_customs_code" id="mb_name" autocomplete="off"
                                    value='<?= $member[personal_customs_code] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
                        <!--<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">예금주</label>
                                <input type="text" class="form-control" name="mb_3" id="mb_name" autocomplete="off"
                                    value='<?= $member[mb_3] ?>'>
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>-->

                    </div>
                </div>

                <div style="height:20px;">&nbsp;</div>
                <!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">정보수정</button>
                </div>

            </form>
        </div>



    </div>
    <!-- * App Capsule -->

    <?php include_once('../_footer_no.html'); ?>
<?php }    ?>
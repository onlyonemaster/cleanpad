 <?php
	if($btn1=='act') { $btn1 = 'primary'; } else { $btn1 = 'secondary'; }
	if($btn2=='act') { $btn2 = 'primary'; } else { $btn2 = 'secondary'; }
	if($btn3=='act') { $btn3 = 'primary'; } else { $btn3 = 'secondary'; }
	if($btn4=='act') { $btn4 = 'primary'; } else { $btn4 = 'secondary'; }
 ?>
 
	<div class="section mt-0 p-3" >
	  <div class="row">
		<div class="col">
			<a href='../mine_bit1/?btn1=act'>
				<button type="button" class="btn btn-outline-<?=$btn1?> btn-   btn-block">
					<?=$mineb_title1?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../mine_bit2/?btn2=act'>
				<button type="button" class="btn btn-outline-<?=$btn2?> btn-   btn-block">
					<?=$mineb_title2?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../mine_bit3/?btn3=act'>
				<button type="button" class="btn btn-outline-<?=$btn3?> btn-   btn-block">
					<?=$mineb_title3?>
				</button>
			</a>
		</div>
		<!--<div class="col">
			<a href='../mine4/?btn4=act'>
				<button type="button" class="btn btn-outline-<?=$btn4?> btn-   btn-block">
					<?=$mine_title4?>
				</button>
			</a>
		</div>-->
	  </div>
	  
	  
	  <!--<div class="row">
		<div class="col">
			<a href='../bns1/?btn1=act'>
				<button type="button" class="btn btn-outline-<?=$btn1?> btn- square  btn-block">
					<?=number_format($mine1[sm],2)?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../bns2/?btn2=act'>
				<button type="button" class="btn btn-outline-<?=$btn2?> btn- square  btn-block">
					<?=number_format($mine2[sm],2)?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../bns3/?btn3=act'>
				<button type="button" class="btn btn-outline-<?=$btn3?> btn- square  btn-block">
					<?=number_format($mine3[sm],2)?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../bns4/?btn4=act'>
				<button type="button" class="btn btn-outline-<?=$btn4?> btn- square  btn-block">
					<?=number_format($mine4[sm],2)?>
				</button>
			</a>
		</div>
	  </div>-->
 
 <?php
	if($btn1=='act') { $btn1 = 'primary'; } else { $btn1 = 'outline-primary'; }
	if($btn2=='act') { $btn2 = 'primary'; } else { $btn2 = 'outline-primary'; }
	if($btn3=='act') { $btn3 = 'primary'; } else { $btn3 = 'outline-primary'; }
	if($btn4=='act') { $btn4 = 'primary'; } else { $btn4 = 'outline-primary'; }
	if($btn5=='act') { $btn5 = 'primary'; } else { $btn5 = 'outline-primary'; }
	
 ?>
 
	<div class="section mt-0 p-2" >
	  <div class="row">
		<table width=100%><tr>
			<td>
				<a href='../mine1/?btn1=act'>
					<button type="button" class="btn btn-<?=$btn1?> btn-   btn-block square me-1">
						<?=$mine_title1?> 
					</button>
				</a>	
			</td>
			<td>
				<a href='../mine2/?btn2=act'>
					<button type="button" class="btn btn-<?=$btn2?> btn-   btn-block square me-1">
						<?=$mine_title2?>
					</button>
				</a>	
			</td>
			<td>
				<a href='../mine3/?btn3=act'>
					<button type="button" class="btn btn-<?=$btn3?> btn-   btn-block square me-1">
						<?=$mine_title3?>
					</button>
				</a>	
			</td>

			<td>
				<a href='../mine5/?btn5=act'>
					<button type="button" class="btn btn-<?=$btn5?> btn-   btn-block square me-1">
						<?=$mine_title5?>
					</button>
				</a>	
			</td>
			
			
		</tr></table>
		  </div>
	 </div>

	<!--	<div class="section mt-2 p-3" >
	  <div class="row">	
		<div class="col">
			<a href='../mine1/?btn1=act'>
				<button type="button" class="btn btn-<?=$btn1?> btn-   btn-block">
					<?=$mine_title1?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../mine2/?btn2=act'>
				<button type="button" class="btn btn-<?=$btn2?> btn-   btn-block">
					<?=$mine_title2?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../mine3/?btn3=act'>
				<button type="button" class="btn btn-<?=$btn3?> btn-   btn-block">
					<?=$mine_title3?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../mine4/?btn4=act'>
				<button type="button" class="btn btn-<?=$btn4?> btn-   btn-block">
					<?=$mine_title4?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../mine5/?btn5=act'>
				<button type="button" class="btn btn-<?=$btn5?> btn-   btn-block">
					<?=$mine_title5?>
				</button>
			</a>
		</div>
	  </div>
	  
	  
	  <!--<div class="row">
		<div class="col">
			<a href='../bns1/?btn1=act'>
				<button type="button" class="btn btn-<?=$btn1?> btn- square  btn-block">
					<?=number_format($mine1[sm],2)?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../bns2/?btn2=act'>
				<button type="button" class="btn btn-<?=$btn2?> btn- square  btn-block">
					<?=number_format($mine2[sm],2)?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../bns3/?btn3=act'>
				<button type="button" class="btn btn-<?=$btn3?> btn- square  btn-block">
					<?=number_format($mine3[sm],2)?>
				</button>
			</a>
		</div>
		<div class="col">
			<a href='../bns4/?btn4=act'>
				<button type="button" class="btn btn-<?=$btn4?> btn- square  btn-block">
					<?=number_format($mine4[sm],2)?>
				</button>
			</a>
		</div>
	  </div>-->
 
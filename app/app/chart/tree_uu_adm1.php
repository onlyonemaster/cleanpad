<?php
	error_reporting( E_ALL );
	ini_set( "display_errors", 1 );
	include_once('./_common.php');
	if(!$member["mb_id"]) alert($LANB["com_001"], '../bbs/login.php?url='.$_SERVER['REQUEST_URI']);
	
	if(!$search_id) $search_id = 'ljy';
	
	$mbCheck=sql_fetch("select * from g5_member where mb_id='$search_id'");
	if(!$mbCheck["mb_id"]) alert('없는 아이디입니다.');
	
	if($mbCheck["mb_id"] == 'sdm' || $mbCheck["mb_id"] == 'thinktank') {
		$my_depth = $mbCheck["mb_depth_chu"];
		$my_depth2 = $my_depth + 100;
	} else {
		$my_depth = $mbCheck["mb_depth_chu"];
		$my_depth2 = $my_depth + 1;
	}	
	
	$sql = sql_query("select mb_id, mb_name, mb_chu, mb_depth, mb_mysum,  mb_chusum, mb_legsum, mb_center, mb_chk1  from g5_member order by mb_depth "); 
	//$sql = sql_query("select mb_id, mb_name, mb_depth, mb_datetime, mb_usd, mb_tree from g5_member where mb_tree !='' order by mb_depth desc, mb_tree_check desc;");
	//$search_id = $member["mb_id"];
	
	//if(!$search_id) $search_id ='ljy';
	
	$mbCheck=sql_fetch("select * from g5_member where mb_id='$search_id'");
	if(!$mbCheck["mb_id"]) alert('없는 아이디입니다.');
	
	//나의 하위 추천이 없을 때
	$treeCheck=sql_fetch("select * from g5_member where mb_tree='$search_id'");
	if(!$treeCheck["mb_id"]){ $search_id = $mbCheck["mb_tree"]; } 
	
	$topid = "[".$search_id."]";
	$j=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
		$pos = strpos($topid, strtolower("[".$data["mb_tree"]."]"));
		if ($pos === false) {
		}else{
			
			//if ($data["mb_vip"]=="VIP"){$mb_grade.=" - VIP";}
			//$data["mb_name"] = "<a href='./130.html?srch_id=".$data["mb_id"]."'>".$data["mb_name"]."</a>";
			
			$Thickness=5;
			
			//if ($data["mb_vip"]=="VIP"){$mb_grade.=" - VIP";}
			//$data["mb_name"] = "<a href='./130.html?srch_id=".$data["mb_id"]."'>".$data["mb_name"]."</a>";
			
			if ($j==0){
			$top_data = sql_fetch("select mb_id, mb_name, mb_chu, mb_depth, mb_mysum,  mb_chusum, mb_legsum, mb_center, mb_chk1 from g5_member where  mb_id='".$search_id."';"); //mb_level = 2 and
			/*if ($top_data["tp_mb"] == 'tp'){
				$mb_color="#bed8fe"; $mb_grade="PLANET";
			} else 	{
				$Thickness=0; $mb_color="#6c7c94"; $mb_grade="Member";
				
			}
			*/
			$MIS=sql_fetch("select mb_id from g5_member where mb_id = '$top_data[mb_id]' and mb_spdao >= 'SPD'  ");
					if($MIS["mb_id"]) { $mb_color="#007bff"; } else { $mb_color="#ffffff"; } //#007bff  yel FFC107
			$arr_data='{ key: "'.strtolower($top_data["mb_id"]).'", name: "'.$top_data["mb_name"].'", nation: "'.$top_data["mb_depth"].'", title: "'.strtolower($top_data["mb_id"]).'", Regdate: "'.substr($top_data["mb_datetime"],2,8).'"  , Mysum:"'.number_format($top_data["mb_mysum"]).'", Lesum:"'.number_format($top_data["mb_lesum"]).'", Risum:"'.number_format($top_data["mb_risum"]).'", color:"'.$mb_color.'", Mysums:"'.number_format($top_data["dc_mysum"]).'", Lesums:"'.number_format($top_data["dc_lesum"]).'", Risums:"'.number_format($top_data["dc_risum"]).'", Thickness:'.$Thickness.', Grade:"'.$mb_grade.'"}';
			}
			
			if ($data["tp_mb"] == 'tp'){
				//$mb_color="#bed8fe"; $mb_grade="PLANET";
			} else 	{
				//$Thickness=0; $mb_color="#6c7c94"; $mb_grade="Member";
				
			}
			
			if(!$treeCheck["mb_id"]) {
				$new_data["mb_tree_check"] = "(".$new_data["mb_tree_check"].")";
			//$arr_data='{ key: "'.strtolower($data["mb_id"]).'", name: "'.$data["mb_id"].'", nation: "'.$data["mb_depth"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'"  , Mysum:"'.number_format($data["mb_mysum"]).'", Lesum:"'.number_format($data["mb_leftsum"]).'", Risum:"'.number_format($data["mb_rightsum"]).'", color:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grade.'"}';
				$new_data = sql_fetch("select mb_id, mb_name, mb_mysum, mb_chusum, mb_legsum, mb_chu, mb_center, mb_chk1 from g5_member where mb_id='".$member["mb_id"]."';");
				$arr_data=' { key: "'.strtolower($new_data["mb_id"]).'", boss: "'.strtolower($new_data["mb_tree"]).'", name: "'.$new_data["mb_name"].$new_data["mb_tree_check"].'", nation: "'.$new_data["mb_depth"].'", title: "'.strtolower($new_data["mb_id"]).$new_data["mb_tree_check"].'", Regdate: "'.substr($new_data["mb_datetime"],2,8).'" , Mysum:"'.number_format($new_data["mb_mysum"]).'", Lesum:"'.number_format($data["mb_lesum"]).'", Risum:"'.number_format($data["mb_risum"]).'", color:"'.$mb_color.'", Mysums:"'.number_format($data["dc_mysum"]).'", Lesums:"'.number_format($data["dc_lesum"]).'", Risums:"'.number_format($data["dc_risum"]).'", Thickness:'.$Thickness.', Grade:"'.$mb_grade.'"}';
			} else {

				if($member["mb_id"]=='Admin88' || $member["mb_id"]=='Admin11' || $member["mb_id"]=='Admin22' || $member["mb_id"]=='Admin33' || $member["mb_id"]=='Admin77') {
					if($data["mb_tree_check"]==1) { $data["mb_tree_check"]="(L)"; }
					if($data["mb_tree_check"]==2) { $data["mb_tree_check"]="(R)"; }
					
					//$MIS=sql_fetch("select mb_id from aspdao_order_n where mb_id = '$data[mb_id]' and od_ok = 'ok'  ");
					//$MIS=sql_fetch("select mb_id from g5_member where mb_id = '$data[mb_id]' and mb_mysum >= '4'  ");
					$MIS=sql_fetch("select mb_id from g5_member where mb_id = '$data[mb_id]' and mb_spdao >= 'SPD'  ");
					if($MIS["mb_id"]) { $mb_color="#007bff"; } else { $mb_color="#ffffff"; } //#007bff  yel FFC107
					
					//$data["mb_tree_check"] = "(".$data["mb_tree_check"].")";
					$arr_data.=', { key: "'.strtolower($data["mb_id"]).'", boss: "'.strtolower($data["mb_tree"]).'", name: "'.$data["mb_name"].$data["mb_tree_check"].'", nation: "'.$data["mb_depth"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'" , Mysum:"'.number_format($data["mb_mysum"]).'", Lesum:"'.number_format($data["mb_lesum"]).'", Risum:"'.number_format($data["mb_risum"]).'", color:"'.$mb_color.'", Mysums:"'.number_format($data["dc_mysum"]).'", Lesums:"'.number_format($data["dc_lesum"]).'", Risums:"'.number_format($data["dc_risum"]).'", Thickness:'.$Thickness.', Grade:"'.$mb_grade.'"}';
				} else {
					if($data["mb_tree_check"]==1) { $data["mb_tree_check"]="(L)"; }
					if($data["mb_tree_check"]==2) { $data["mb_tree_check"]="(R)"; }
					$arr_data.=', { key: "'.strtolower($data["mb_id"]).'", boss: "'.strtolower($data["mb_tree"]).'", name: "'.$data["mb_id"].$data["mb_tree_check"].'", nation: "'.$data["mb_depth"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'" , Mysum:"'.number_format($data["mb_mysum"]).'", Lesum:"'.number_format($data["mb_lesum"]).'", Risum:"'.number_format($data["mb_risum"]).'", color:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grade.'"}';
				}
			}	
				
			//$arr_data.=', { key: "'.strtolower($data["mb_id"]).'", boss: "'.strtolower($data["mb_tree"]).'", name: "'.$data["mb_id"].'", nation: "'.$data["mb_depth"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'" , Mysum:"'.number_format($data["mb_mysum"]).'", Lesum:"'.number_format($data["mb_leftsum"]).'", Risum:"'.number_format($data["mb_leg_sum"]).'", color:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grade.'"}';
			$j++;
			$topid .= ",[".strtolower($data["mb_id"])."]";
			
			
		}
	}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover"/>
<meta name="description" content="A larger org chart with an Overview and searching capability."/> 
<link rel="stylesheet" href="./orgChart/assets/css/style.css"/> 
<title>DC 조직도</title>
</head>
<style>
body {
    background-color: #1c3654;
}
</style>
<body>
    <script src="./orgChart/release/go.js"></script>
    <div class="p-4 w-full">

  <style type="text/css">
    #myOverviewDiv {
      position: absolute;
      width: 200px;
      height: 60px;
      top: 50px;
      left: 10px;
      background-color: #1c3654;
      z-index: 300; /* make sure its in front */
      border: solid 1px #7986cb;
    }
  </style>
  <link href="https://fonts.googleapis.com/css?family=Roboto:400,500" rel="stylesheet" type="text/css">
    <script id="code">
    function init() {
      var $ = go.GraphObject.make;  // for conciseness in defining templates

      // some constants that will be reused within templates
      var mt8 = new go.Margin(8, 0, 0, 0);
      var mr8 = new go.Margin(0, 8, 0, 0);
      var ml8 = new go.Margin(0, 0, 0, 8);
      var roundedRectangleParams = {
        parameter1: 2,  // set the rounded corner
        spot1: go.Spot.TopLeft, spot2: go.Spot.BottomRight  // make content go all the way to inside edges of rounded corners
      };

      myDiagram =
        $(go.Diagram, "myDiagramDiv",  // the DIV HTML element
          {
            // Put the diagram contents at the top center of the viewport
            initialDocumentSpot: go.Spot.Top,
            initialViewportSpot: go.Spot.Top,
            // OR: Scroll to show a particular node, once the layout has determined where that node is
            // "InitialLayoutCompleted": function(e) {
            //  var node = e.diagram.findNodeForKey(28);
            //  if (node !== null) e.diagram.commandHandler.scrollToPart(node);
            // },
            layout:
              $(go.TreeLayout,  // use a TreeLayout to position all of the nodes
                {
                  isOngoing: false,  // don't relayout when expanding/collapsing panels
                  //treeStyle: go.TreeLayout.StyleLastParents,
                  // properties for most of the tree:
                  angle: 90,
                  layerSpacing: 80,
                  // properties for the "last parents":
                  alternateAngle: 0,
                  alternateAlignment: go.TreeLayout.AlignmentStart,
                  alternateNodeIndent: 15,
                  alternateNodeIndentPastParent: 1,
                  alternateNodeSpacing: 15,
                  alternateLayerSpacing: 40,
                  alternateLayerSpacingParentOverlap: 1,
                  alternatePortSpot: new go.Spot(0.001, 1, 20, 0),
                  alternateChildPortSpot: go.Spot.Left
                })
          });

      // This function provides a common style for most of the TextBlocks.
      // Some of these values may be overridden in a particular TextBlock.
      function textStyle(field) {
        return [
          {
            font: "12px Roboto, sans-serif", stroke: "rgba(0, 0, 0, .60)",
            visible: false  // only show textblocks when there is corresponding data for them
          },
          new go.Binding("visible", field, function(val) { return val !== undefined; })
        ];
      }

      // define Converters to be used for Bindings
      function theNationFlagConverter(nation) {
        return "/m/flag/" + nationk + ".png";
      }

      // define the Node template
      myDiagram.nodeTemplate =
        $(go.Node, "Auto",
          {
            locationSpot: go.Spot.Top,
            isShadowed: true, shadowBlur: 1,
            shadowOffset: new go.Point(0, 1),
            shadowColor: "rgba(0, 0, 0, .14)",
            selectionAdornmentTemplate:  // selection adornment to match shape of nodes
              $(go.Adornment, "Auto",
                $(go.Shape, "RoundedRectangle", roundedRectangleParams,
                  { fill: null, stroke: "#7986cb", strokeWidth: 0 }
                ),
                $(go.Placeholder)
              )  // end Adornment
			  
          },
          $(go.Shape, "RoundedRectangle", roundedRectangleParams,
            { name: "SHAPE", fill: "#ffffff", strokeWidth: 0 },
            // gold if highlighted, white otherwise
            new go.Binding("stroke", "color"),
            new go.Binding("strokeWidth", "Thickness"),
            new go.Binding("fill", "isHighlighted", function(h) { return h ? "#ffffaa" : "#ffffff"; }).ofObject()
          ),
          $(go.Panel, "Vertical",
            $(go.Panel, "Horizontal",
              { margin: 8 },
              $(go.Picture,  // flag image, only visible if a nation is specified
                { margin: mr8, visible: false, desiredSize: new go.Size(30, 20) },
                new go.Binding("source", "nation", theNationFlagConverter),
                new go.Binding("visible", "nation", function(nat) { return nat !== undefined; })
              ),
              $(go.Panel, "Table",
                $(go.TextBlock,
                  {
                    row: 0, alignment: go.Spot.Left,
                    font: "16px Roboto, sans-serif",
                    stroke: "rgba(0, 0, 0, .87)",
                    maxSize: new go.Size(160, NaN)
                  },
                  new go.Binding("text", "name")
                ),
                $(go.TextBlock, textStyle("title"),
                  {
                    row: 1, alignment: go.Spot.Left,
                    maxSize: new go.Size(160, NaN)
                  },
                  new go.Binding("text", "title")
                ),
                $("PanelExpanderButton", "INFO",
                  { row: 0, column: 1, rowSpan: 2, margin: ml8 }
                )
              )
            ),
            $(go.Shape, "LineH",
              {
                stroke: "rgba(0, 0, 0, .60)", strokeWidth: 1,
                height: 1, stretch: go.GraphObject.Horizontal
              },
              new go.Binding("visible").ofObject("INFO")  // only visible when info is expanded
            ),
            $(go.Panel, "Vertical",
              {
                name: "INFO",  // identify to the PanelExpanderButton
                stretch: go.GraphObject.Horizontal,  // take up whole available width
                margin: 8,
                defaultAlignment: go.Spot.Left,  // thus no need to specify alignment on each element
              },
			  
              $(go.TextBlock, textStyle("Regdate"),
                new go.Binding("text", "Regdate", function(regdate) { return "Date: " + regdate; })
              ),
             // $(go.TextBlock, textStyle("Grade"),
             //   new go.Binding("text", "Grade", function(grade) { return "Rank : " + grade; })
             // ),
             // $(go.TextBlock, textStyle("boss"),
             //   new go.Binding("margin", "headOf", function(head) { return mt8; }), // some space above if there is also a headOf value
             //   new go.Binding("text", "boss", function(boss) {
             //     var boss = myDiagram.model.findNodeDataForKey(boss);
             //     if (boss !== null) {
             //       return "Ref : " + boss.name;
              //    }
             //     return "";
             //   })
             // ),
              $(go.TextBlock, textStyle("Mysums"),
                new go.Binding("text", "Mysums", function(mysums) { return "DC_Sum : " + mysums; })
              ),
			   $(go.TextBlock, textStyle("Lesums"),
                new go.Binding("text", "Lesums", function(lesums) { return "DC_Left : " + lesums; })
              ),
			  $(go.TextBlock, textStyle("Risums"),
                new go.Binding("text", "Risums", function(risums) { return "DC_Right: " + risums; })
              ),
			  $(go.TextBlock, textStyle("Risums"),
                new go.Binding("text", "Risums", function(risums) { return "------------------------"; })
              ),
			   $(go.TextBlock, textStyle("Mysum"),
                new go.Binding("text", "Mysum", function(mysum) { return "Sum : " + mysum; })
              ),
			   $(go.TextBlock, textStyle("Lesum"),
                new go.Binding("text", "Lesum", function(lesum) { return "Left : " + lesum; })
              ),
			  $(go.TextBlock, textStyle("Risum"),
                new go.Binding("text", "Risum", function(risum) { return "Right: " + risum; })
              )

			 // $(go.TextBlock, textStyle("natiomn"),
            //    new go.Binding("text", "natiomn", function(natiomn) { return "Depth: " + natiomn; })
             // )
			  
            )
          )
        );

      // define the Link template, a simple orthogonal line
      myDiagram.linkTemplate =
        $(go.Link, go.Link.Orthogonal,
          { corner: 5, selectable: false },
          $(go.Shape, { strokeWidth: 3, stroke: "#424242" }));  // dark gray, rounded corner links


      // set up the nodeDataArray, describing each person/position
      var nodeDataArray = [<?=$arr_data?>];

      // create the Model with data for the tree, and assign to the Diagram
      myDiagram.model =
        $(go.TreeModel,
          {
            nodeParentKeyProperty: "boss",  // this property refers to the parent node data
            nodeDataArray: nodeDataArray
          });

      // Overview
      myOverview =
        $(go.Overview, "myOverviewDiv",  // the HTML DIV element for the Overview
          { observed: myDiagram, contentAlignment: go.Spot.Center });   // tell it which Diagram to show and pan
    }
	
	  

    // the Search functionality highlights all of the nodes that have at least one data property match a RegExp
    function searchDiagram() {  // called by button
      var input = document.getElementById("mySearch");
      if (!input) return;
      myDiagram.focus();

      myDiagram.startTransaction("highlight search");

      if (input.value) {
        // search four different data properties for the string, any of which may match for success
        // create a case insensitive RegExp from what the user typed
        var regex = new RegExp(input.value, "i");
        var results = myDiagram.findNodesByExample({ name: regex },
          { key: regex });
        myDiagram.highlightCollection(results);
        // try to center the diagram at the first node that was found
        if (results.count > 0) myDiagram.centerRect(results.first().actualBounds);
      } else {  // empty string only clears highlighteds collection
        myDiagram.clearHighlighteds();
      }

      myDiagram.commitTransaction("highlight search");
    }
    window.addEventListener('DOMContentLoaded', init);
  </script>
		<div id="sample" style="position: relative;">
		
		  <input type="search" id="mySearch" onkeypress="if (event.keyCode === 13) searchDiagram()" />
		  <button onclick="searchDiagram()">Search</button>
		  
		  <div id="myDiagramDiv" style="background-color: #1c3654; border: solid 1px black; width: 100%; height:91vh;"></div>
		  <div id="myOverviewDiv"></div> 
		</div>
    </div>
  </div>
</body>
</html>

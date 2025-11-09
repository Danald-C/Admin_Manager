<?php require_once("../classes.php"); ?>
<?php
	
	$mode = @$_REQUEST['mode'];
	$action = @$_REQUEST['action'];
	//$mode = "processor";
	//$action = array(0, "1616245090_a@dd_b_af_-@-h");
	
	$return_data = array();
	$return_mode = "";
	
	if(isset($mode)){
		if($mode == "processor"){
			processor($action);
		}
	}
	
	function processor($action){
		global $misceObjs;
		global $return_data;
		global $return_mode;
		
		if($action[0] == 0){
			$new_data = refine_p(0, $action[1]);
			//print_r($new_data);
			$return_data = $new_data;
		}
		$return_mode = "default";
	}
	
	function refine_p($mode, $data){
		global $misceObjs;
		
		$data = str_split($data);
		if($mode == 0){
			$new_data = $misceObjs->d_p(0, $data, array());
			$new_data = str_replace("!", ",", $new_data);
			$new_data = str_replace("@", ".", $new_data);
		}
		
		if($mode == 1){
			$new_data = $misceObjs->d_p(0, $data, array(), true);
			$new_data = str_replace(",", "!", $new_data);
			$new_data = str_replace(".", "@", $new_data);
		}
		
		return $new_data;
	}
	
	$json = json_encode(array("return_data"=>$return_data, "return_mode"=>$return_mode));
	echo $json;
?>
<?php require_once("classes.php"); ?>
<?php require_once("db_config.php"); ?>
<?php require_once("db_connection.php"); ?>

<?php
    
    
	if(isset($_GET['show'])){
		echo $_GET['show'];
		echo "<br /><br />";
	}
	
	
	$unix_time = time(); // Unix timestamp is in 1970
	$now = $misceObjs->nowDt_InUnixTS($unix_time);
	$inits = "DC-Soft-Pro-";
	$all_softs = array("Nkabom Ye", "Other Soft 1");
	$all_assoc = array("nkabom_ye", "other_soft_1");
	
	if(isset($_GET['reg-client'])){
		$soft_num = $_REQUEST['software'];
		
		$client_file = $misceObjs->openLog_file("r", "client_manager", "reg_client.json");
		if(!isset($client_file[0])){ // First, create the json body if it doesn't exist
			$client_file = array();
			$new_client_set = json_encode($client_file);
			$misceObjs->log_file("w", $new_client_set, "client_manager", "reg_client.json");
		}
		
		$client_file = $misceObjs->openLog_file("r", "client_manager", "reg_client.json");
		$json_dec_assoc = json_decode($client_file[0], true);
		
		// If the software index sent does not exist, append it
		if(count($json_dec_assoc)-1 < $soft_num){
			$client_num = 0;
			$assoc_name = "client_".$client_num;
			$json_dec_assoc[] = array($assoc_name=>$now);
		}else{
			$client_num = count($json_dec_assoc[$soft_num]);
			$assoc_name = "client_".$client_num;
			$json_dec_assoc[$soft_num][$assoc_name] = $now;
		}
		$new_client = json_encode($json_dec_assoc);
		$misceObjs->log_file("w", $new_client, "client_manager", "reg_client.json");
		header("Location: ".$_SERVER['PHP_SELF']."?show=");
	}
    
    
	if(isset($_GET['gen-subscription'])){
		if($_POST['client-name'] == ""){
			$message = "No Client Name was specified..";
			$other_req = "&duration=".$_POST['duration'];
			$other_req .= "&type=".$_POST['type'];
			$other_req .= "&client-name=".$_POST['client-name'];
			$other_req .= "&software=".$_REQUEST['software'];
			header("Location: ".$_SERVER['PHP_SELF']."?show=".$message.$other_req);
		}else{
			$client_file = $misceObjs->openLog_file("r", "client_manager", "reg_client.json");
			$json_dec_assoc = json_decode($client_file[0], true);
			$soft_num = $_REQUEST['software'];
			
			$client_found = false;
			for($i=0; $i<count($json_dec_assoc); $i++){
				foreach($json_dec_assoc[$i] as $key => $value){
					if($soft_num == $i && $_POST['client-name'] == $value){
						$client_found = true;
						break;
					}
				}
			}
			
			if($client_found){
				$soft_name = str_replace(" ", "", $all_softs[$soft_num]);
				$client_name = $inits.$soft_name;
				//echo $client_name;
				//echo "<br />";
		
				if(!$misceObjs->fileExists("all_subscriptions.json", "client_manager")){
					$misceObjs->log_file("w", array(), "client_manager", "all_subscriptions.json", false);
				}
				$subsc_file = $misceObjs->openLog_file("r", "client_manager", "all_subscriptions.json");
				// First, create the json body if it doesn't exist
				if(!isset($subsc_file[0])){ 
					$subsc_file = array();
					$new_subsc_file = json_encode($subsc_file);
					$misceObjs->log_file("w", $new_subsc_file, "client_manager", "all_subscriptions.json");
				}
		
				$subsc_file = $misceObjs->openLog_file("r", "client_manager", "all_subscriptions.json");
				$json_dec_assoc = json_decode($subsc_file[0], true);
				
				// If the software index sent does not exist, append it
				if(count($json_dec_assoc)-1 < $soft_num){
					$subsc_num = 0;
					//$subsc_name = "subscription_".$subsc_num;
					//$json_dec_assoc[] = array($subsc_name=>array("name"=>$_POST['client-name'], "type"=>$_POST['type'], "duration"=>$_POST['duration'], "mode"=>"1", "date"=>$now));
					$json_dec_assoc[] = array($_POST['client-name']=>array($subsc_num=>array("type"=>$_POST['type'], "duration"=>$_POST['duration'], "mode"=>"1", "date"=>$now)));
				}else{
					if(isset($json_dec_assoc[$soft_num][$_POST['client-name']])){
						$subsc_num = count($json_dec_assoc[$soft_num][$_POST['client-name']]);
					}else{
						$subsc_num = 0;
					}
					$json_dec_assoc[$soft_num][$_POST['client-name']][$subsc_num] = array("type"=>$_POST['type'], "duration"=>$_POST['duration'], "mode"=>"1", "date"=>$now);
				}
				$new_subsc_file = json_encode($json_dec_assoc);
				$misceObjs->log_file("w", $new_subsc_file, "client_manager", "all_subscriptions.json");
				
				
				$client_name = strtolower($client_name);
				$client_name = str_split($client_name);
				//print_r($client_name);
				function compose_id($n, $c_n, $composer){
					$replacement = array("-", "a", "b", "c", "d", "e", "f", "g", "h", "i", "j", "k", "l", "m", "n", "o", "p", "q", "r", "s", "t", "u", "v", "w", "x", "y", "z");
					
					// Array ( [0] => d [1] => c [2] => - [3] => s [4] => o [5] => f [6] => t [7] => - [8] => p [9] => r [10] => o [11] => - [12] => n [13] => k [14] => a [15] => b [16] => o [17] => m [18] => y [19] => e ) is the client name $c_n
					if($n < count($c_n)){
					//if($n < 5){
						for($i=0; $i<count($replacement); $i++){
							if($c_n[$n] === $replacement[$i]){
								// Collect only their indexes as id for the decoder function
								$composer[] = $i;
							}
						}
						return compose_id($n+=1, $c_n, $composer);
					}else{
						return $composer;
					}
				}
				$new_client_name = compose_id(0, $client_name, array());
				$client_name_length = count(str_split($_POST['client-name']));
				
				//print_r($new_client_name);
				$client_name_encoded = "";
				for($i=0; $i<count($new_client_name); $i++){
					$client_name_encoded .= $new_client_name[$i];
				}
				$client_name_encoded .= 0;
				$client_name_encoded .= $_POST['client-name'];
				$client_name_encoded .= $_POST['type']; // Month '0' OR Year '1'
				$client_name_encoded .= 1; // State
				$client_name_encoded .= $_POST['duration']; // Period it lasts
				$client_name_encoded .= 1; // Mode: 1 Addition 0 Subtraction
				$client_name_encoded .= $subsc_num; // Subscription number
				$client_name_encoded .= "-";
				$client_name_encoded .= count(str_split($subsc_num));
				$client_name_encoded .= "-";
				$client_name_encoded .= $client_name_length; // How long is the client name when counted
				//print_r($client_name_encoded);
				//echo "<br />";
				
				// HOW TO DECODE IT
				/*$client_name_decoded = "";
				for($i=0; $i<count($client_name); $i++){
					$client_name_decoded .= $client_name[$i];
				}
				$client_name_decoded .= "-";
				$client_name_decoded .= $_POST['client-name'];
				$client_name_decoded .= $_POST['type']; // Month '0' OR Year '1'
				$client_name_decoded .= 1; // State
				$client_name_decoded .= $_POST['duration']; // Period it lasts
				$client_name_decoded .= 1; // Mode: 1 Addition 0 Subtraction
				$client_name_decoded .= $subsc_num; // Subscription number
				$client_name_decoded .= "-";
				$client_name_decoded .= count(str_split($subsc_num));
				$client_name_decoded .= "-";
				$client_name_decoded .= $client_name_length; // How long is the client name when counted*/
				
				$dir = array("client_manager", "generated_subscription");
				$misceObjs->log_file("w", $client_name_encoded, $dir, "subscriptions.txt");
				
				$price = str_split($_POST['price']);
				//$price = str_split("205,648,205.00");
				function encode_price($n, $price, $composer){
					$replacement = array("-", "a", "b", "c", "d", "e", "f", "g", "h", "i", "j", "k", "l", "m", "n", "o", "p", "q", "r", "s", "t", "u", "v", "w", "x", "y", "z");
					
					if($n < count($price)){
						if(is_numeric($price[$n])){
							//print_r($price[$n]);
							$composer[] = $replacement[$price[$n]];
						}else{
							$composer[] = $price[$n];
						}
						return encode_price($n+=1, $price, $composer);
					}else{
						$stringify = "";
						for($i=0; $i<count($composer); $i++){
							$stringify .= $composer[$i];
						}
						return $stringify;
					}
				}
				$new_price = encode_price(0, $price, array());
				$new_price = str_replace(",", "!", $new_price);
				$new_price = str_replace(".", "@", $new_price);
				//print_r($new_price);
				//echo "<br />";
				
				// DECODE PRICE
				/*$price = str_split($new_price);
				function decode_price($n, $price, $composer){
					global $misceObjs;
					
					$replacement_1 = array("-", "a", "b", "c", "d", "e", "f", "g", "h", "i");
					$replacement_2 = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9");
					
					if($n < count($price)){
						$get_equiv = $misceObjs->val_exist_2(0, $price[$n], $replacement_1);
						if($get_equiv[0] == 1){
							$composer[] = $replacement_2[$get_equiv[1]];
						}else{
							$composer[] = $price[$n];
						}
						return decode_price($n+=1, $price, $composer);
					}else{
						$stringify = "";
						for($i=0; $i<count($composer); $i++){
							$stringify .= $composer[$i];
						}
						return $stringify;
					}
					
				}
				$new_price = decode_price(0, $price, array());
				$new_price = str_replace("!", ",", $new_price);
				$new_price = str_replace("@", ".", $new_price);*/
				//print_r($new_price);
				
				$subscr_controls = "Nkb-ye-".date("y");
				$subscr_controls .= "-".$subsc_num."-".date("m").date("d");
				// Index 0: the length of the encode
				$extra_content = json_encode(array(strlen($client_name_encoded), $subscr_controls, $new_price));
				$misceObjs->log_file("w", $extra_content, $dir, "extra.json");
				
				$message = "Good News!! A client was found..";
			}else{
				$message = "Sorry!! Client was not found..";
			}
			header("Location: ".$_SERVER['PHP_SELF']."?show=".$message);
		}
	}
	
	$price_file = $misceObjs->openLog_file("r", "client_manager", "price_timeline.json");
	$json_dec_price_assoc = json_decode($price_file[0], true);
	if(isset($_GET['subsc-price'])){
		$price = $_POST['price'];
		$assoc = $all_assoc[$_REQUEST['software']];
		
		//print_r($json_dec_assoc[0]["nkabom_ye"]);
		$json_dec_price_assoc[0][$assoc][] = array("{$price}", date("Y-m-d"));
		$json_enc_assoc = json_encode($json_dec_price_assoc, true);
		
		$misceObjs->log_file("w", $json_enc_assoc, "client_manager", "price_timeline.json");
		
		header("Location: ".$_SERVER['PHP_SELF']."?software={$_REQUEST['software']}&show=Price was set..");
		
	}
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>

<style>
	form{
		margin-bottom: 20px;
		padding: 10px;
		border: 2px solid #000;
		}
	h3{
		margin: 0 0 5px 5px;
		padding: 0;
		}
	label{
		margin: 5px;
		padding: 5px;
		border: 1px solid #FC9;
		cursor: pointer;
		}
	p{
		margin: 5px;
		padding: 0;
		}
	
	form#dec-sub ul{
		float: left;
		list-style: none;
		width: 150px;
		border: 1px solid #ccc;
		}
	form#dec-sub li:nth-child(odd){
		background-color: #CCC;
		//border: 1px solid #eee;
		}
</style>
</head>

<body>
    
    <form method="post" action="<?php $_SERVER['PHP_SELF']; ?>?reg-client">
		<strong>Register Client ID:</strong>
        <br />For This Software&nbsp;&nbsp;&nbsp;
        <select name="software">
        	<option value=0>Nkabom Ye</option>
        	<option value=1>Other Soft 1</option>
        </select>
        <input type="submit" value="REGISTER" />
	</form>
    <?php if(!isset($_REQUEST['software'])){ ?>
    <form method="post" action="<?php $_SERVER['PHP_SELF']; ?>">Select Software
        <select name="software">
        	<?php
            	for($i=0; $i<count($all_softs); $i++){
					echo "<option value={$i} ";
					echo (isset($_REQUEST['software']) && $_REQUEST['software'] == $i) ? "selected" : "";
					echo ">{$all_softs[$i]}</option>";
				}
			?>
        </select>
        <input type="submit" value="SELECT" />
    </form>
    <?php }else{ ?>
    <form id="dec-sub" method="post" action="<?php $_SERVER['PHP_SELF']; ?>?dec-price">
    	Decode Client/Product ID subscription status: <br />
        <input type="text" name="client_sub_stat" placeholder="Client/Product ID.." />
        <input type="hidden" name="software" value="<?php echo $_POST['software']; ?>" />
        <input type="button" value="Check" />
        <div></div>
        <br style="clear: both;" />
    </form>
    
    <form method="post" action="<?php $_SERVER['PHP_SELF']; ?>?subsc-price">
    	<input type="text" name="price" placeholder="Save Price.." />
        <!--<select name="software">-->
        	<?php
            	/*for($i=0; $i<count($all_softs); $i++){
					echo "<option value={$i} ";
					echo (isset($_POST['software']) && $_POST['software'] == $i) ? "selected" : "";
					echo ">{$all_softs[$i]}</option>";
				}*/
			?>
        <!--</select>-->
        <input type="hidden" name="software" value="<?php echo $_POST['software']; ?>" />
        <input type="submit" value="Change" />
    </form>
    <form method="post" id="gen-sub" action="<?php $_SERVER['PHP_SELF']; ?>?gen-subscription">
		<strong>Renew Clients Subscription</strong>
    	<br />Duration period for Subcription:&nbsp;&nbsp;&nbsp;
        <input type="number" name="duration" value=<?php echo (isset($_GET['duration'])) ? $_GET['duration'] : 1; ?> min=1 />
        <label>
        	<input type="radio" name="type" value=0 checked />Month/s
		</label>
        <label>
        	<input type="radio" name="type" value=1 <?php echo (isset($_GET['type']) && $_GET['type'] == 1) ? "checked" : ""; ?> />Year/s
		</label>
        <input type="text" id="client-name" name="client-name" placeholder="Clients Name" />
        &nbsp;&nbsp;&nbsp;For This Software&nbsp;&nbsp;&nbsp;
        <?php
			$assoc = $all_assoc[$_REQUEST['software']];
        	$price_i = count($json_dec_price_assoc[0][$assoc])-1;
			//print_r($json_dec_price_assoc[0]["nkabom_ye"][$price_i][0]);
			$sel_price = $json_dec_price_assoc[0][$assoc][$price_i][0];
		?>
        Price: <input type="text" name="price" value="<?php echo $sel_price; ?>" />
        <input type="hidden" name="software" value="<?php echo $_REQUEST['software']; ?>" />
        <!--<select name="software">-->
        	<?php
            	/*for($i=0; $i<count($all_softs); $i++){
					echo "<option value={$i} ";
					echo (isset($_POST['software']) && $_POST['software'] == $i) ? "selected" : "";
					echo ">{$all_softs[$i]}</option>";
				}*/
			?>
        	<!--<option value=0>Nkabom Ye</option>
        	<option value=1 <?php //echo (isset($_GET['software']) && $_GET['software'] == 1) ? "selected" : ""; ?>>Other Soft 1</option>-->
        <!--</select>-->
        <input type="submit" value="GENERATE" />
    </form>
    <a href="client-manager.php">UNSELECT</a>
    <?php } ?>
    <br /><br />
    <a href="index.php">FINISH</a>
    
<script type="text/javascript" src="_js/jquery-1.9.1.min.js"></script>
<script type="text/javascript" src="_js/js_processor_main.js"></script>
</body>
</html>
<?php $database->close_connection(); ?>
<?php require_once("classes.php"); ?>
<?php require_once("db_config.php"); ?>
<?php require_once("db_connection.php"); ?>
<?php require_once("mysqldump_objects_2.php"); ?>

<?php
	//$db = $misceObjs->openLog_file("r", "db", "db.txt");
	$table = $db[1];
	$fields = "_logs".DS."fields";
	$make_dir_struct = $fields.DS."structure";
	$make_dir_data = $fields.DS."data";
	
	$dir_struct = array("fields", "structure", "field_names");
	$dir_data = array("fields", "data", "tmp_data");
	$copy_struct = array("fields", "structure", "copy_field_names"); // Works but was not used
	$copy_data = array("fields", "data", "copy_tmp_data"); // Works but was not used
		
	$dir_1 = $make_dir_struct.DS."field_names";
	$dir_2 = $make_dir_data.DS."tmp_data";
	$copy_dir_1 = $make_dir_struct.DS."copy_field_names"; // Works but was not used
	$copy_dir_2 = $make_dir_data.DS."copy_tmp_data"; // Works but was not used
	
	$all_data_rows = array();
	$new_row = array();
	$each_field = array();
	
	$change_mode = (isset($_REQUEST['mode'])) ? $_REQUEST['mode'] : false;
	
	function get_fieldVal($tbl, $fields){
		global $database;
		
		$get_fields = array();
		$get_values = array();
		
		//$sql = " select * from ".$tbl;
		$sql = " select ";
		foreach($fields as $key => $fld){
			$sql .= $fld;
			$sql .= ($key < (count($fields)-1)) ? ", " : "";
			$get_fields[] = $fld;
		}
		$sql .= " from ".$tbl;
		
		$records = $database->all_Queries($sql);
		
		// Number fields returned.
		$num_rows = $database->get_numOFrows($records);
		
		// Number of properties in each field.
		$num_fields = @mysqli_num_fields($records);
		
		$cnt = 0;
		while($result = $database->get_associativeResults($records)){
			foreach($result as $key => $value){
				//$get_values[$cnt][] = ($value == "") ? "''" : "'".$value."'";
				$this_val;
				if(preg_match("/^\d+$/", $value)){
					$this_val = $value;
				}else{
					$this_val = "'".$database->escape_value($value)."'";
				}
				$get_values[$cnt][] = ($value == "") ? "''" : $this_val;
			}
			$cnt++;
		}
		
		return $get_values;
	}
	
	function dir_factory($this_dir, $state){
		if($state){
			if(is_array($this_dir)){
				foreach($this_dir as $dir){
					mkdir($dir, 0744, true);
				}
			}else{
				mkdir($dir, 0744, true);
			}
		}else{
			if(is_array($this_dir)){
				foreach($this_dir as $dir){
					array_map('unlink', glob("$dir/*.*"));
					//array_map('unlink', glob("$dir.*"));
					rmdir($dir);
				}
			}else{
				array_map('unlink', glob("$this_dir/*.*"));
				rmdir($this_dir);
			}
		}
	}
	
	if(isset($_REQUEST['request_data'])){
		$all_fields = $database->get_tableFields($table);
		$all_data = get_fieldVal($table, $all_fields);
		
		$this_dir = array($dir_1, $dir_2);
		dir_factory($this_dir, true);
		
		$misceObjs->log_file("w", $all_fields, $dir_struct, "structure.txt");
		$all_data_num = count($all_data);
		save_data_rows($all_data_num, 0, $all_data);
		
		// All Data Number
		header("Location: ".$_SERVER['PHP_SELF']."?received_data&adn={$all_data_num}");
	}
	if(isset($_REQUEST['end_data'])){
		$db_name = $_POST['db-name'];
		$table_name = $_POST['table-name'];
		$content = array($db_name, $table_name);
		if(!empty($db_name) && !empty($table_name)){
			$misceObjs->log_file("w", $content, "db", "db.txt");
		}
		
		$this_dir = array($dir_1, $dir_2);
		dir_factory($this_dir, false);
		$this_dir = array($copy_dir_1, $copy_dir_2);
		dir_factory($this_dir, false);
		
		header("Location: ".$_SERVER['PHP_SELF']."?done");
	}
	
	function save_data_rows($all_data_num, $n, $data){
		global $misceObjs;
		global $dir_data;
		
		if($n < $all_data_num){
			$f_num = $n+1;
			$f = "{$f_num}.txt";
			if($misceObjs->log_file("w", $data[$n], $dir_data, $f)){
				save_data_rows($all_data_num, $n+=1, $data);
			}
		}
	}
	function open_data_rows($n, $cnt_1){
		global $misceObjs;
		global $dir_data;
		global $all_data_rows;
		
		$f = "{$cnt_1}.txt";
		if($cnt_1 <= $n){ // $cnt_1 & $n both begins from 1 so must end equal
			if($row = $misceObjs->openLog_file("r", $dir_data, $f)){
				$all_data_rows[] = $row;
			}
			open_data_rows($n, $cnt_1+=1);
		}
	}
	function add_position($row_num, $row_data, $index, $count, $pos){
		global $new_row;
		global $each_field;
		
		if($count < $row_num){
			if($count == $pos){
				$each_field[] = "''";
			}else{
				$each_field[] = $row_data[$index];
				$index+=1;
			}
			add_position($row_num, $row_data, $index, $count+=1, $pos);
		}else{
			$new_row[] = $each_field;
			$each_field = array(); // Clear/Empty array for next set
		}
	}
	function replace_position($n, $data, $pos, $all_data){
		global $misceObjs;
		global $dir_data;
		
		if($n < count($all_data)){
			//echo "Row: ".$n." => ".$all_data[$n][$pos]."<br />";
			//echo $data[$n][0]."<br />";
			$f = $n+1;
			$f .= ".txt";
			$all_data[$n][$pos] = $data[$n][0];
			$misceObjs->log_file("w", $all_data[$n], $dir_data, $f);
			replace_position($n+=1, $data, $pos, $all_data);
		}
	}
	function remove_position($row, $pos){
		global $new_row;
		
		array_splice($row, $pos, 1);
		$new_row[] = $row;
	}
	
	/*You may find this a little more intuitive. It only requires one function call to array_splice:

$original = array( 'a', 'b', 'c', 'd', 'e' );
$inserted = array( 'x' ); // not necessarily an array, see manual quote

array_splice( $original, 3, 0, $inserted ); // splice in at position 3
// $original is now a b c x d e
If replacement is just one element it is not necessary to put array() around it, unless the element is an array itself, an object or NULL.*/
	$field_names = $misceObjs->openLog_file("r", $dir_struct, "structure.txt");
	if(isset($_REQUEST['update_data'])){
		$pos = $_REQUEST['position'];
		if($pos == 0 && $change_mode != 1){
			echo "<h1>No, No, No! Not the ID..</h1>";
		}else{
			if($change_mode == 1){
				$pos = $pos+1;
				array_splice( $field_names, $pos, 0, "NewField" );
			}else{
				array_splice( $field_names, $pos, 1 );
			}
			
			open_data_rows($_REQUEST['adn'], 1);
			foreach($all_data_rows as $each_row){
				if($change_mode == 1){
					// 0 'index', 0 'count'
					add_position(count($each_row)+1, $each_row, 0, 0, $pos);
				}else{
					remove_position($each_row, $pos);
				}
			}
			save_data_rows($_REQUEST['adn'], 0, $new_row);
			
			$misceObjs->log_file("w", $field_names, $dir_struct, "structure.txt");
			
			$backupfile = DS.DATABASE . "_".date("Y-m-d") . '.sql.zip';
			//$backupfile = DS.DATABASE . "_".date("Y-m-d") . '.sql';
			//$backupfile = DATABASE . "_".date("Y-m-d") . '.sql';
			$backupdir = $make_dir_data . $backupfile;
			$dumper = new dumpFactory($backupdir, true, true);
			//$dumper = new dumpFactory($backupdir, false, true);
			$sql_data = $dumper->compose_data($table, $field_names, $new_row);
			$dumper->saveTo_file($sql_data);
			
			header("Location: ".$_SERVER['PHP_SELF']."?received_data&adn={$_REQUEST['adn']}");
		}
	}
	
	if(isset($_REQUEST['grant_data_copy'])){
		//$this_dir = array($copy_dir_1, $copy_dir_2);
		//dir_factory($this_dir, true);
		
		$data_1 = get_fieldVal($_REQUEST['tb_1'], array($_POST['copy_from']));
		$pos;
		if($_REQUEST['tb_1'] == $table){
			if($misceObjs->val_exist($_POST['copy_from'], $field_names)){
				$to_index = $misceObjs->val_exist[0];
			}
			$pos = $to_index;
		}else{
			$pos = $_POST['copy_to'];
		}
		
		// This function will set $all_data_rows
		open_data_rows($_REQUEST['adn'], 1);
		replace_position(0, $data_1, $pos, $all_data_rows);
		$all_data_rows = array();
		open_data_rows($_REQUEST['adn'], 1);
		
		$backupfile = DS.DATABASE . "_".date("Y-m-d") . '.sql.zip';
		//$backupfile = DS.DATABASE . "_".date("Y-m-d") . '.sql';
		//$backupfile = DATABASE . "_".date("Y-m-d") . '.sql';
		$backupdir = $make_dir_data . $backupfile;
		$dumper = new dumpFactory($backupdir, true, true);
		//$dumper = new dumpFactory($backupdir, false, true);
		$sql_data = $dumper->compose_data($table, $field_names, $all_data_rows);
		$dumper->saveTo_file($sql_data);
			
		header("Location: ".$_SERVER['PHP_SELF']."?received_data&adn={$_REQUEST['adn']}");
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
</style>
</head>

<body>
    
    <?php
    	if(isset($_REQUEST['received_data'])){
	?>
			<form method="post" action="<?php echo $_SERVER['PHP_SELF']."?update_data".(isset($_REQUEST['received_data']) ? "&adn=".$_REQUEST['adn']:false); ?>">
            	<h3>Add or Remove column</h3>
                <label><input type="radio" name="mode" value="1" checked />Add</label> One Data-Space After <strong>OR</strong>
                <label><input type="radio" name="mode" value="0" />Remove</label>
                &nbsp;&nbsp; This Field &nbsp;&nbsp;
                <select name="position">
                <?php
                    for($i=0; $i<count($field_names); $i++){
                        echo "<option value={$i}>$field_names[$i]</option>";
                    }
                ?>
                </select>&nbsp;&nbsp;
                
                <input type="submit" value="Now" />
            </form>&nbsp;&nbsp;
        	
            <?php
            	$data_copy;
				$from_table;
				$to_table;
				if(isset($_REQUEST['request_data_copy'])){
					//print_r($_POST);
					$tables_1 = $database->get_tableFields($_POST['copy_from']);
					$tablse_2 = $database->get_tableFields($table);
					$data_copy = true;
					$from_table = "From";
					$to_table = "To";
				}else{
					$table_names = $database->all_tables();
					$data_copy = false;
					$from_table = "Copy Data-Values On This Table";
					$to_table = "To This Table ";
				}
			?>
        	<form method="post" action="<?php echo $_SERVER['PHP_SELF']."?";
			if(isset($_REQUEST['request_data_copy'])){
				echo "grant_data_copy";
				echo "&tb_1=".$_POST['copy_from'];
				//echo "&tb_2=".$_POST['copy_to'];
			}else{
				echo "request_data_copy";
			}
			echo "&received_data&adn=".$_REQUEST['adn']; ?>">
            	<h3>Copy &amp; Replace data</h3>
                <p><strong>Note:</strong> To RESTORE a changed data, set FROM table to be same as TO. <em>Repeat for the fields</em></p>
                <p>Number of rows on the FROM table must be equal to the TO</p>
            
                <?php
                	echo $from_table;
				?>
                <select name="copy_from">
                <?php
					if($data_copy){
						for($i=0; $i<count($tables_1); $i++){
							echo "<option value={$tables_1[$i]}>{$tables_1[$i]}</option>";
						}
					}else{
						for($i=0; $i<count($table_names); $i++){
							echo "<option value={$table_names[$i]}>$table_names[$i]</option>";
						}
					}
                ?>
				</select>&nbsp;&nbsp;
				
                <?php
                	echo $to_table;
					if($data_copy){
						echo "<select name='copy_to'>";
						for($i=0; $i<count($field_names); $i++){
							echo "<option value={$i}>$field_names[$i]</option>";
						}
						echo "</select>";
					}else{
						echo "<strong>( ".$table." )</strong>";
					}
				?>
                
                <input type="submit" value="Now" />
            </form>
            <?php
            	if($data_copy){
			?>
            		<a href="<?php echo $_SERVER['PHP_SELF']."?received_data&adn=".$_REQUEST['adn']; ?>">RESET</a>
			<?php	
				}else{
			?>
					<a href="<?php echo $_SERVER['PHP_SELF']."?end_data"; ?>">END DATA UPDATE</a>&nbsp;&nbsp;
	<?php
				}
		}
		
		if(isset($_REQUEST['end_data']) || isset($_REQUEST['done'])){
	?>
		<a href="<?php echo $_SERVER['PHP_SELF']."?request_data"; ?>">START DATA UPDATE</a>&nbsp;&nbsp;
		<a href="index.php">CLOSE DB FIELDS</a>
    <?php
		}
		
		if(isset($_REQUEST['next_data'])){
	?>
		<a href="<?php echo $_SERVER['PHP_SELF']."?next_data&adn=".$_REQUEST['adn']."&position=".$_REQUEST['position']."&count=".(!isset($_REQUEST['count']) ? 1 : $_REQUEST['count']+1); ?>">NEXT</a>&nbsp;&nbsp; 
        <a href="<?php echo $_SERVER['PHP_SELF']."?received_data"; ?>">DONE</a>
    <?php
		}
	?>
    
</body>
</html>
<?php $database->close_connection(); ?>
<?php
	
	class MySQLDatabase{
		
		private $connection;
		public $last_query;
		
		// Escape special characters
		private $magic_quotes_active;
		private $mysql_real_escape_string_exist;
		
		// Run the following first automatically
		function __construct(){
			// Run the connection
			$this->open_connection();
			
			// Turn on Magic Quotes
			$this->magic_quotes_active = get_magic_quotes_gpc();
			
			// Only if this function exists in this version of PHP
			$this->mysql_real_escape_string_exist = function_exists( "mysql_real_escape_string" );
		}
		
		public function open_connection(){
			// If this is used, the else statement can be ignored.
			$this->connection = mysqli_connect(SERVER, USER, PASS, DATABASE);
			//$this->connection = mysqli_connect(SERVER, USER, PASS);
			if(mysqli_connect_errno()){
				die("Failed to connect to the database.".mysqli_connect_error());
			}
		}
		
		public function close_connection(){
			if(isset($this->connection)){
				mysqli_close($this->connection);
				unset($this->connection);
			}
		}
		
		
		
		//**********************************************//
		//**********************************************//
		// Common Database Methods
		public function all_Queries($query){
			$this->last_query = $query;
			$result = mysqli_query($this->connection, $query);
			
			// Was this query successfull?
			$this->query_status($result);
			
			return $result;
		}
		
		private function query_status($result){
			if(!$result){
				$output = "<strong>Sorry, this request has failed:</strong> ".mysql_error()."<br /><br />";
				$output .= "<strong>You requested for:</strong> ".$this->last_query;
				die($output);
			}
		}
		
		public function escape_value( $value ){
			if( $this->mysql_real_escape_string_exist ){
				// PHP v4.3.0 or higher
				// Undo any magic quote effects so mysql_real_escape_string can do the work
				if( $this->magic_quotes_active ){
					$value = stripslashes( $value );
				}
				// Get the stripped slashes value into mysql_real_escape_string()
				$value = mysql_real_escape_string( $value );
			}else{
				// before PHP v4.3.0
				// If magic quotes aren't already on then add slashes manually
				if( !$this->magic_quotes_active ){
					$value = addslashes( $value );
				}
				// If magic quotes are active, then the slashes already exist
			}
			return $value;
		}
			
		public function all_tables(){
			//global $tables;
			
			$tables = array();
			//if(count($tables) == 0){
				$records = $this->all_Queries('SHOW TABLES');
				if ( $this->get_numOFrows($records) == 0 )
					return false;
				
				while ( $record = @mysqli_fetch_row($records) ) {
					//table_fields($record[0]);
					$tables[] = $record[0];
				}
			//}
			
			return $tables;
		}
		
		public function get_tableFields($table){
			/*$query = " select * from ".$table." ";
			$result = $this->all_Queries($query);
		
			$fields = array();
			while($record = $this->get_associativeResults($result)){
				while(list($fieldname) = each($record)){
					$fields[] = $fieldname;
				}
			}*/
			
			$fields = array();
			
			$sql = "SHOW FIELDS FROM ".$table;
			$records = $this->all_Queries($sql);
				
			while($result = $this->get_associativeResults($records)){
				$fields[] = $result["Field"];
			}
			return $fields;
		}
		
		public function backup_db_1($backup){
			$dir = ROOT_FOLDER.DS.'logs'.DS.'backups'.DS;
			
			$backupfile = DATABASE . "_".date("Y-m-d") . '.sql.zip';
			//$backupfile = DATABASE . "_".date("Y-m-d") . '.sql';
			$backupdir = $dir . $backupfile;
			
			//Creates a new instance of MySQLDump: it exports a compressed and base-16 file
			$dumper = new MySQLDump(DATABASE, $backupdir, true, $hex=false);
			
			//Use this for plain text and not compressed file
			//$dumper = new MySQLDump(DATABASE, $backupdir, false, false);
			
			//Dumps all the database
			//return ($dumper->doDump()) ? true : false;
			  
			//Dumps all the database structure only (no data)
			//$dumper->getDatabaseStructure();
			
			//Dumps all the database data only (no structure)
			//$dumper->getDatabaseData();
			
			//Dumps "mytable" table structure only (no data)
			//$dumper->getTableStructure('adminlogin');
			
			//Dumps "mytable" table data only (no structure)
			//$dumper->getTableData('adminlogin');
			
			if($backup){
				//$dumper->getTableStructure('members');
				//$dumper->getTableData('members');
				$dumper->getDatabaseStructure();
				$dumper->getDatabaseData();
				return true;
			}else{
				return false;
			}
		}
		
		public function backup_db_2($backup){
			$dir = ROOT_FOLDER.DS.'logs'.DS.'backups'.DS;
			
			$backupfile = DATABASE . "_".date("Y-m-d") . '.sql.zip';
			//$backupfile = DATABASE . "_".date("Y-m-d") . '.sql';
			$backupdir = $dir . $backupfile;
			
			// Creates a new instance of dumpFactory:
			// it exports a compressed and base-16 file
			// Param 2 Compress
			// Param 3 With/Without data
			$dumper = new dumpFactory($backupdir, true, true);
			
			if($backup){
				$dumper->dumpAll();
				//$dumper->table_fields($tables="members");
				return true;
			}else{
				return false;
			}
		}
		
		public function get_lastID(){
			return mysqli_insert_id($this->connection);
		}
		
		public function get_numOFrows($result_set){
			return mysqli_num_rows($result_set);
		}
		
		public function get_selectedResults($result_set){
			return mysqli_fetch_array($result_set);
		}
		
		public function get_associativeResults($result_set){
			return mysqli_fetch_assoc($result_set);
		}
		
		public function get_objectResults($result_set){
			return mysqli_fetch_object($result_set);
		}
		
		private function get_affectedRow(){
			return mysqli_affected_rows($this->connection);
		}
		
		public function confirm_affectedRow(){
			return ($this->get_affectedRow() >= 1) ? true : false;
		}
	}
	$database = new MySQLDatabase();
?>
<?php
	
	defined('DS') ? null : define('DS', DIRECTORY_SEPARATOR);
	
	defined('ROOT_FOLDER') ? null : define('ROOT_FOLDER', 'D:'.DS.'PERSONALZ'.DS.'WEB_PROJECTS'.DS.'htdocs'.DS.'Admin_Manager');
	
	/*	*** THESE ONLY CONTAINS MANY DIRRERENT KINDS OF OBJECTS ***	*/
	// ***************************************************** //
	class miscellaneousObjs{
		
		public $combine_all_messages = array();
		
		public $base_expDate;
		public $warn_expDate;
		public $end_expDate;
		public $val_exist;
		
		public $get_dir;
		
		public $arr = array();
		
		
		// Contents read from files comes with \n & others, remove all
		public function filterFile_contents($content){
			return trim(preg_replace('/\s\s+/', '', $content));
		}
		
		public function compose_name($id, $time, $type){
			$name = $id."_";
			$name .= $time."_";
			$name .= $type;
			$name .= ".txt";
			return $name;
		}
		
		public function val_exist($val, $arr){
			if(count($arr) >= 1){
				foreach($arr as $k => $v){
					if($v == $val){
						$this->val_exist[] = $k;
						//$this->val_exist[] = $v;
						return true;
					}
				}
				return false;
			}else{
				return false;
			}
		}
		
		public function val_exist_2($n, $val, $arr){
			if($n < count($arr)){
				if($val == $arr[$n]){
					return array(1, $n);
				}else{
					return $this->val_exist_2($n+=1, $val, $arr);
				}
			}else{
				return array(0, 0);
			}
		}
		
		public function date_difference($date){
			$date1 = $this->nowDt_InUnixTS(time());
			$date2 = strtotime($date);
			$diff = abs($date1 - $date2);
			
			$years = floor($diff / (365*60*60*24));
			$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
			$days = floor(($diff - $years * 365*60*60*24 - $months * 30*60*60*24) / (60*60*24));
			$hours = floor(($diff - $years * 365*60*60*24 - $months * 30*60*60*24 - $days * 60*60*24) / (60*60));
			$minutes = floor(($diff - $years * 365*60*60*24 - $months * 30*60*60*24 - $days * 60*60*24 - $hours * 60*60) / 60);
			$seconds = floor(($diff - $years * 365*60*60*24 - $months * 30*60*60*24 - $days * 60*60*24 - $hours * 60*60 - $minutes*60));
			
			$date_diff = array();
			$date_diff[] = $years;
			$date_diff[] = $months;
			$date_diff[] = $days;
			$date_diff[] = $hours;
			$date_diff[] = $minutes;
			$date_diff[] = $seconds;
			
			return $date_diff;
		}
		
		public function dateTo_string($date_string){
			// l 'day name', F 'month name', d 'date' & Y 'year'
			$this_string = date("l F d, Y", strtotime($date_string));
			return $this_string;
		}
		
		public function nowDt_InUnixTS($date){
			return date($date);
		}
		
		// DECODE/ENCODE CHARACTERS
		public function d_p($n, $p, $composer, $mode=false){
			if($mode){
				$replacement = array("-", "a", "b", "c", "d", "e", "f", "g", "h", "i", "j", "k", "l", "m", "n", "o", "p", "q", "r", "s", "t", "u", "v", "w", "x", "y", "z");
					
				if($n < count($p)){
					if(is_numeric($p[$n])){
						$composer[] = $replacement[$p[$n]];
					}else{
						$composer[] = $p[$n];
					}
					return $this->d_p($n+=1, $p, $composer, true);
				}else{
					$stringify = "";
					for($i=0; $i<count($composer); $i++){
						$stringify .= $composer[$i];
					}
					return $stringify;
				}
			}else{
				$replacement = array();
				$replacement[0] = array("-", "a", "b", "c", "d", "e", "f", "g", "h", "i");
				$replacement[1] = array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9");
				//$replacement = array(array("-", "a", "b", "c", "d", "e", "f", "g", "h", "i"), array("0", "1", "2", "3", "4", "5", "6", "7", "8", "9"));
				
				if($n < count($p)){
					$get_equiv = $this->val_exist_2(0, $p[$n], $replacement[0]);
					if($get_equiv[0] == 1){
						$composer[] = $replacement[1][$get_equiv[1]];
					}else{
						$composer[] = $p[$n];
					}
					return $this->d_p($n+=1, $p, $composer);
				}else{
					$stringify = "";
					for($i=0; $i<count($composer); $i++){
						$stringify .= $composer[$i];
					}
					return $stringify;
				}
			}
		}
		
		public function log_file($mode, $content, $directory, $file_name){
			
			$logfile = $this->get_dir($directory).DS.$file_name;
			
			$success;
			if($handle = fopen($logfile, $mode)){ // Mode of action
				$each_line = "";
				if(is_array($content)){
					foreach($content as $cont){
						$each_line .= $cont."\n";
					}
				}else{
					$each_line .= $content."\n";
				}
				$success = (fwrite($handle, $each_line)) ? true : false;
				fclose($handle);
				//if($new){
				if($this->fileExists($file_name, $directory)){
					// 7 'user can r, w & x'
					// 5 'group can r & x'
					// 5 'other can r & x'
					chmod($logfile, 0755);
				}
			}else{
				$success = false;
			}
			return $success;
		}
		public function openLog_file($mode, $directory, $filename){
			
			$logfile = $this->get_dir($directory).DS.$filename;
			
			if(file_exists($logfile) && is_readable($logfile) && $handle = fopen($logfile, $mode)){ // read
				// While we're not equal to the end of the file
				$count=0;
				$content = array();
				while(!feof($handle)){
					$count++;
					// Get every information line by line
					$entry = fgets($handle);
					
					// Is there a new line empty with nothing?
					// Then clear it
					if(trim($entry) != ""){
						$content[] = $this->filterFile_contents($entry);
					}
				}
				fclose($handle);
			}else{
				$content[] = "Cannot read from or find {$logfile}.";
			}
			return $content;
		}
		public function rawLog_file($mode, $content, $directory, $file_name){
			
			$logfile = $this->get_dir($directory).DS.$file_name;
			
			$success;
			if($handle = fopen($logfile, $mode)){ // Mode of action
				$each_line = $content;
				$success = (fwrite($handle, $each_line)) ? true : false;
				fclose($handle);
				//if($new){
				if($this->fileExists($file_name, $directory)){
					// 7 'user can r, w & x'
					// 5 'group can r & x'
					// 5 'other can r & x'
					chmod($logfile, 0755);
				}
			}else{
				$success = false;
			}
			return $success;
			//return $outcome;
		}
		public function raw_textLog($mode, $directory, $filename){
			
			$logfile = $this->get_dir($directory).DS.$filename;
			
			if(file_exists($logfile) && is_readable($logfile) && $handle = fopen($logfile, $mode)){ // read
				// While we're not equal to the end of the file
				$count=0;
				$content = "";
				while(!feof($handle)){
					$count++;
					// Get every information line by line
					$entry = fgets($handle);
					
					$content .= $entry;
				}
				fclose($handle);
			}else{
				$content .= "Cannot read from or find {$logfile}.";
			}
			return $content;
		}
		
		public function remove_file($file_name, $directory){
			$logfile = $this->get_dir($directory).DS.$file_name;
			
			$file = file_exists($logfile) ? true : false;	
			if($file){
				unlink($logfile);
				return true;
			}
		}
		
		public function fileExists($file_name, $directory){
			$logfile = $this->get_dir($directory).DS.$file_name;
			
			return file_exists($logfile) ? true : false;
		}
		
		public function request_dir($directory){
			$this->get_dir($directory);
		}
		
		private function get_dir($directory){
			$dir = $this->root_path().$this->get_subDirs($directory);
			$this->get_dir = $dir;
			return $dir;
		}
		
		public function root_path(){
			return ROOT_FOLDER.DS.'_logs'.DS;
		}
		
		private function get_subDirs($directory){
			// $directory can be an array from parent to grand-children
			// beginning from children folders inside logs folder
			
			$get_folders = "";
			if(is_array($directory)){
				$folder_num = count($directory);
				for($i=0; $i<$folder_num; $i++){
					if($i != $folder_num-1){
						$get_folders .= $directory[$i].DS;
					}else{
						$get_folders .= $directory[$i];
					}
				}
			}else{
				$get_folders = $directory;
			}
			return $get_folders;
		}
	}
	$misceObjs	= new miscellaneousObjs();
	// ***************************************************** //
?>
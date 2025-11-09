<?php
	$db = $misceObjs->openLog_file("r", "db", "db.txt");
	defined("SERVER") ? null : define("SERVER", "localhost");
	defined("USER") ? null : define("USER", "root");
	defined("PASS") ? null : define("PASS", "");
	defined("DATABASE") ? null : define("DATABASE", $db[0]);
?>
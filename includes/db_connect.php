<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "organic_garden_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// FIX: Check if constant is already defined before defining it
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/organic_garden/');
}


?>
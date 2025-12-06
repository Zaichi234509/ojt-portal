<?php
$dbHost = 'localhost';
$dbName = 'ojt';
$dbUser  = 'root';
$dbPass = '';

$conn = new mysqli($dbHost, $dbUser , $dbPass, $dbName);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

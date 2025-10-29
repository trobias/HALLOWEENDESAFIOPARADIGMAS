<?php
session_start();

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';       // por defecto en XAMPP
$DB_NAME = 'halloween';

$con = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$con) {
  die('Error de conexión: ' . mysqli_connect_error());
}
mysqli_set_charset($con, 'utf8mb4');

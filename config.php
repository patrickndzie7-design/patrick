<?php
const DB_HOST='localhost', DB_NAME='bgtech_site', DB_USER='root', DB_PASS='';
const CLE_INSTALLATION='bgcolor'; // Écrivez ici un mot secret avant d'ouvrir installer.php
$db=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,
 [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

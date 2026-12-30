<?php
// Crée la base, importe les articles et le compte administrateur
$src=file_get_contents(__DIR__.'/config.php');
foreach(['DB_HOST','DB_NAME','DB_USER','DB_PASS','CLE_INSTALLATION'] as $k){preg_match("/$k='([^']*)'/",$src,$m);$c[$k]=$m[1];}
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if($c['CLE_INSTALLATION']===''||!hash_equals($c['CLE_INSTALLATION'],$_POST['cle'])) $msg='Clé incorrecte (voir config.php).';
 elseif(strlen($_POST['mdp'])<8) $msg='Mot de passe : 8 caractères minimum.';
 else{
  $db=new PDO("mysql:host={$c['DB_HOST']};charset=utf8mb4",$c['DB_USER'],$c['DB_PASS'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $db->exec("CREATE DATABASE IF NOT EXISTS `{$c['DB_NAME']}` CHARACTER SET utf8mb4");
  $db->exec("USE `{$c['DB_NAME']}`");
  $db->exec('CREATE TABLE IF NOT EXISTS admins(id INT AUTO_INCREMENT PRIMARY KEY,login VARCHAR(50) UNIQUE,mdp VARCHAR(255))');
  $db->exec('CREATE TABLE IF NOT EXISTS articles(id INT AUTO_INCREMENT PRIMARY KEY,nom VARCHAR(120) UNIQUE,marque VARCHAR(50),cat VARCHAR(30),famille VARCHAR(30),etat VARCHAR(30),variantes TEXT,photos TEXT)');
  if($db->query('SELECT COUNT(*) FROM admins')->fetchColumn()) $msg='Installation déjà faite.';
  else{
   $q=$db->prepare('INSERT IGNORE INTO articles(nom,marque,cat,famille,etat,variantes,photos) VALUES(?,?,?,?,?,?,?)');
   foreach(json_decode(file_get_contents(__DIR__.'/seed.json'),true) as $a)
    $q->execute([$a['nom'],$a['marque'],$a['cat'],$a['famille']??'',$a['etat'],json_encode($a['variantes'],JSON_UNESCAPED_UNICODE),json_encode($a['photos'])]);
   $db->prepare('INSERT INTO admins(login,mdp) VALUES(?,?)')->execute([trim($_POST['login']),password_hash($_POST['mdp'],PASSWORD_DEFAULT)]);
   header('Location: admin.php');exit;
  }
 }
}
?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="admin.css">
<h1>Installation BG-TECH</h1><p><?=htmlspecialchars($msg)?></p>
<form method="post"><label>Identifiant<input name="login" required></label><label>Mot de passe<input type="password" name="mdp" required></label>
<label>Clé d’installation<input type="password" name="cle" required></label><button>Installer</button></form>

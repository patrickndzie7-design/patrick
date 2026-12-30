<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict']);
require 'config.php';
$_SESSION['csrf']??=bin2hex(random_bytes(16));
$jeton='<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
$msg='';$act='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf'],$_POST['csrf']??'')){http_response_code(403);exit('Session expirée ou photos trop lourdes. Revenez en arrière.');}
 $act=$_POST['action']??'';
}
function haut(){echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administration BG-TECH</title><link rel="stylesheet" href="admin.css"><h1>Administration BG-TECH</h1>';}
if($act==='connexion'){
 $s=$db->prepare('SELECT * FROM admins WHERE login=?');$s->execute([$_POST['login']]);$a=$s->fetch();
 if($a&&password_verify($_POST['mdp'],$a['mdp'])){session_regenerate_id(true);$_SESSION['admin']=1;header('Location: admin.php');exit;}
 sleep(2);$msg='Identifiants incorrects.';
}
if(empty($_SESSION['admin'])){
 haut();echo '<p>'.e($msg).'</p><form method="post">'.$jeton.'<label>Identifiant<input name="login" required></label><label>Mot de passe<input type="password" name="mdp" required></label><button name="action" value="connexion">Connexion</button></form>';exit;
}
if($act==='sortir'){session_destroy();header('Location: admin.php');exit;}
if($act==='supprimer'){$db->prepare('DELETE FROM articles WHERE id=?')->execute([(int)$_POST['id']]);$msg='Article supprimé.';}
if($act==='enregistrer'){
 $net=fn($v)=>trim(str_replace(['<','>','"','`','|'],'',$v));
 $var=[];
 foreach(explode(';',$_POST['variantes']) as $p){
  if(trim($p)==='')continue;
  [$cap,$prix]=array_pad(explode(':',$p,2),2,'');
  $var[]=[$net($cap),(int)preg_replace('/\D/','',$prix)];
 }
 if(!$var)$var=[['',0]];
 $id=(int)$_POST['id'];$photos=[];
 if($id){$s=$db->prepare('SELECT photos FROM articles WHERE id=?');$s->execute([$id]);$photos=json_decode($s->fetchColumn()?:'[]',true);}
 if(!empty($_POST['vider']))$photos=[];
 foreach($_FILES['photos']['tmp_name']??[] as $k=>$tmp){
  if($_FILES['photos']['error'][$k]!==0)continue;
  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][@getimagesize($tmp)['mime']??'']??null;
  if($ext&&$_FILES['photos']['size'][$k]<=2000000){
   $f='img/'.bin2hex(random_bytes(8)).".$ext";
   if(move_uploaded_file($tmp,__DIR__.'/'.$f))$photos[]=$f;
  }else $msg='Une photo a été refusée (JPG, PNG ou WebP, 2 Mo maximum). ';
 }
 $v=[$net($_POST['nom']),$net($_POST['marque']),$_POST['cat'],$_POST['famille'],$net($_POST['etat']),json_encode($var,JSON_UNESCAPED_UNICODE),json_encode($photos)];
 try{
  if($id)$db->prepare('UPDATE articles SET nom=?,marque=?,cat=?,famille=?,etat=?,variantes=?,photos=? WHERE id=?')->execute([...$v,$id]);
  else $db->prepare('INSERT INTO articles(nom,marque,cat,famille,etat,variantes,photos) VALUES(?,?,?,?,?,?,?)')->execute($v);
  $msg.='Article enregistré.';
 }catch(PDOException $x){$msg='Ce nom existe déjà ou une valeur est trop longue.';}
}
$a=['id'=>0,'nom'=>'','marque'=>'','cat'=>'Téléphones','famille'=>'','etat'=>'À confirmer','variantes'=>'[]'];
if(isset($_GET['id'])){$s=$db->prepare('SELECT * FROM articles WHERE id=?');$s->execute([(int)$_GET['id']]);$a=$s->fetch()?:$a;}
$texte=implode('; ',array_map(fn($v)=>$v[0].':'.$v[1],json_decode($a['variantes'],true)));
function choix($nom,$l,$sel){echo "<select name=\"$nom\">";foreach($l as $o)echo '<option value="'.e($o).'"'.($o===$sel?' selected':'').'>'.e($o===''?'Aucune':$o).'</option>';echo '</select>';}
haut();?>
<p><?=e($msg)?></p><p><a href="index.php">Voir le site</a> · <a href="admin.php">Nouvel article</a></p>
<form method="post" enctype="multipart/form-data" action="admin.php"><?=$jeton?><input type="hidden" name="id" value="<?=(int)$a['id']?>">
<h2><?=$a['id']?'Modifier':'Ajouter'?> un article</h2>
<label>Nom<input name="nom" value="<?=e($a['nom'])?>" required></label>
<label>Marque<input name="marque" value="<?=e($a['marque'])?>" required></label>
<label>Catégorie<?php choix('cat',['Téléphones','Ordinateurs','Tablettes','Montres'],$a['cat']) ?></label>
<label>Onglet de marque<?php choix('famille',['','Pixel','iPhone','Redmi'],$a['famille']) ?></label>
<label>État<input name="etat" value="<?=e($a['etat'])?>"></label>
<label>Capacités et prix (ex. 128 Go:150000; 256 Go:180000)<input name="variantes" value="<?=e($texte)?>" required></label>
<label>Ajouter des photos<input type="file" name="photos[]" multiple accept="image/*"></label>
<label><input type="checkbox" name="vider" value="1"> Retirer les anciennes photos</label>
<button name="action" value="enregistrer">Enregistrer</button></form>
<h2>Mes articles</h2>
<?php foreach($db->query('SELECT id,nom FROM articles ORDER BY nom') as $r): ?>
<form method="post" class="ligne" onsubmit="return confirm('Supprimer cet article ?')"><?=$jeton?><input type="hidden" name="id" value="<?=(int)$r['id']?>">
<a href="admin.php?id=<?=(int)$r['id']?>"><?=e($r['nom'])?> (modifier)</a><button name="action" value="supprimer">Supprimer</button></form>
<?php endforeach ?>
<form method="post"><?=$jeton?><button name="action" value="sortir">Se déconnecter</button></form>

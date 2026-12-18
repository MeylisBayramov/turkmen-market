<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
function db(): PDO { static $db = null; if (!$db) { $db = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); } return $db; }
function query(string $sql,array $params=[]): PDOStatement { $st=db()->prepare($sql); $st->execute($params); return $st; }
function all(string $sql,array $params=[]):array {return query($sql,$params)->fetchAll();}
function one(string $sql,array $params=[]):?array {$r=query($sql,$params)->fetch();return $r?:null;}
function e($v):string {return htmlspecialchars((string)($v??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money($v):string{return number_format((float)$v,2,',','.').' ₺';}
function csrf():string {if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function check_post():void {if($_SERVER['REQUEST_METHOD']!=='POST')throw new RuntimeException('Geçersiz istek yöntemi.'); if(!hash_equals(csrf(),(string)($_POST['csrf']??''))) throw new RuntimeException('Güvenlik doğrulaması başarısız.');}
function redirect(string $url):never {header('Location: '.$url, true,303);exit;}
function flash(string $msg,string $kind='success'):void {$_SESSION['flash']=['message'=>$msg,'kind'=>$kind];}
function notice():void {if(!empty($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);echo '<div class="notice '.e($f['kind']).'">'.e($f['message']).'</div>';}}
function field(string $name, $default=''):string {return trim((string)($_POST[$name]??$default));}
function int_field(string $name):int {return filter_var($_POST[$name]??null,FILTER_VALIDATE_INT)?:0;}
function valid_phone(string $s):bool{return (bool)preg_match('/^[0-9+()\s-]{10,25}$/',$s);}
function fail(string $message):never {throw new RuntimeException($message);}
function product_price(array $p):float {return (float)($p['indirimli_fiyat']??$p['fiyat']);}
function basket():array {return $_SESSION['cart']??[];}
function cart_count():int {return array_sum(array_map('intval',basket()));}
function cart_lines():array {$cart=basket();if(!$cart)return []; $ids=array_keys($cart);$ph=implode(',',array_fill(0,count($ids),'?'));$rows=all("SELECT * FROM urun WHERE urun_no IN ($ph)",$ids);foreach($rows as &$r){$r['quantity']=(int)($cart[$r['urun_no']]??0);$r['line_total']=$r['quantity']*product_price($r);}return $rows;}
function staff():?array {return $_SESSION['staff']??null;}
function require_staff():void {if(!staff())redirect('admin.php?page=login');}
function manager():bool {return staff() && staff()['rol']==='yonetici';}
function require_manager():void {require_staff();if(!manager()) fail('Bu işlem için yönetici yetkisi gerekiyor.');}
function page_start(string $title='Türkmen Market',bool $admin=false):void { $user=staff(); ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> · Türkmen Market</title><link rel="stylesheet" href="assets/style.css"></head><body><header class="topbar"><div class="shell nav"><a class="brand" href="index.php"><span class="brand-icon">TM</span><span>Türkmen <b>Market</b></span></a><nav><a href="index.php">Mağaza</a><?php if($admin):?><a href="admin.php">Panel</a><a href="admin.php?page=products">Ürünler</a><a href="admin.php?page=orders">Siparişler</a><?php else: ?><a href="index.php?page=track">Sipariş Takip</a><a href="index.php?page=cart">Sepet <span class="counter"><?=cart_count()?></span></a><?php endif;?><a href="admin.php"><?= $user ? e($user['ad']):'Personel'?></a></nav></div></header><main class="shell content"><?php notice(); ?><?php }
function page_end():void {?><footer class="footer"><div class="shell">Türkmen Market · Öğrenci projesi · Kapıda nakit ödeme</div></footer><script src="assets/app.js"></script></body></html><?php }
function token_input():void {echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function order_states():array{return ['yeni'=>'Yeni','onaylandi'=>'Onaylandı','hazirlaniyor'=>'Hazırlanıyor','yolda'=>'Yolda','teslim_edildi'=>'Teslim edildi','iptal_edildi'=>'İptal edildi'];}
function status_badge(string $s):string {return '<span class="status status-'.e($s).'">'.e(order_states()[$s]??$s).'</span>';}
function product_icon(string $name):string {$n=mb_strtolower($name,'UTF-8');foreach(['süt'=>'🥛','yoğurt'=>'🥣','ekmek'=>'🍞','yumurta'=>'🥚','su '=>'💧','meyve'=>'🧃','makarna'=>'🍝','deterjan'=>'🧼'] as $k=>$v){if(mb_strpos($n,$k)!==false)return $v;}return '🛒';}
function product_image(array $p):string { $path=__DIR__.'/'.($p['gorsel']??''); if(!empty($p['gorsel']) && str_starts_with($p['gorsel'],'images/') && is_file($path))return '<img src="'.e($p['gorsel']).'" alt="'.e($p['ad']).'">';return '<span class="product-emoji">'.product_icon($p['ad']).'</span>'; }
function problem(Throwable $e):void {if(db()->inTransaction())db()->rollBack();flash($e instanceof PDOException ? 'Veritabanı işlemi tamamlanamadı. İlişkili kayıtları veya stok durumunu kontrol edin.' : $e->getMessage(),'error');}

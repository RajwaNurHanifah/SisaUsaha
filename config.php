<?php
if (!defined('SISAUSAHA_ENTRY')) { http_response_code(403); exit; }
session_start();
try {$db=new PDO('mysql:host=127.0.0.1;dbname=sisausaha;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);} catch(PDOException $e){exit('Database belum siap. Jalankan MySQL dan import sisausaha.sql dari paket backup melalui phpMyAdmin.');}
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function rows($sql,$args=[]){return q($sql,$args)->fetchAll();}
function val($sql,$args=[]){return q($sql,$args)->fetchColumn();}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function rp($n){return 'Rp'.number_format((float)$n,0,',','.');}
function go($page='home'){header('Location: index.php?page='.urlencode($page));exit;}
function csrf(){return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
$_SESSION['csrf']??=bin2hex(random_bytes(32));

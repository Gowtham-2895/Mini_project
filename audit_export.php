<?php
// audit_export.php — CSV download
require_once __DIR__ . '/config/auth.php';
require_login();

$from=$_GET['from']??date('Y-m-d',strtotime('-30 days'));
$to=$_GET['to']??date('Y-m-d');
$table=$_GET['table']??''; $user=$_GET['user']??''; $act=$_GET['action']??'';

$sql="SELECT * FROM audit_log WHERE changed_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)";
$p=[$from,$to];
if($table){ $sql.=" AND table_name=?"; $p[]=$table; }
if($user){ $sql.=" AND (changed_by_name LIKE ? OR changed_by_email LIKE ?)"; $p[]="%$user%"; $p[]="%$user%"; }
if($act){ $sql.=" AND action=?"; $p[]=$act; }
$sql.=" ORDER BY changed_at DESC";

$st=db()->prepare($sql); $st->execute($p);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="audit-'.date('Ymd-His').'.csv"');
$out=fopen('php://output','w');
fputcsv($out,['id','table','record_id','action','changed_at','user','email','old_values','new_values']);
while($r=$st->fetch()){
    fputcsv($out,[$r['id'],$r['table_name'],$r['record_id'],$r['action'],$r['changed_at'],
        $r['changed_by_name'],$r['changed_by_email'],$r['old_values'],$r['new_values']]);
}
fclose($out);

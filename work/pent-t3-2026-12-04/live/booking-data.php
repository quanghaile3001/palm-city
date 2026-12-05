<?php
declare(strict_types=1);
require __DIR__.'/booking-lib.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, max-age=0');header('X-Content-Type-Options: nosniff');
$db=null;
try{$db=bk_db();bk_begin($db);bk_expire($db,time());$data=bk_snapshot($db);bk_commit($db);echo bk_json($data);}
catch(Throwable $e){if($db)bk_rollback($db);http_response_code(503);echo bk_json(['ok'=>false,'booking_enabled'=>false,'error'=>'Không tải được bảng hàng hiện tại. Vui lòng thử lại sau.']);}

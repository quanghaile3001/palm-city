<?php
declare(strict_types=1);
require __DIR__.'/booking-lib.php';
require __DIR__.'/quote-programs-lib.php';
require __DIR__.'/quote-formulas-lib.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, max-age=0');header('X-Content-Type-Options: nosniff');
$db=null;
try{
    $db=bk_db();bk_begin($db);bk_expire($db,time());$data=bk_snapshot($db);$meta=bk_quote_meta($db);
    $data['quote_event']=bk_program_public(bk_program_state($meta));
    $formulas=bk_formula_state($meta);
    $data['quote_formula']=['revision'=>$formulas['revision'],'compiled'=>(object)$formulas['compiled']];
    // Quote clients without formula support must refresh before exporting custom prices.
    if ($formulas['compiled'] && ($_GET['quote_formula'] ?? null) !== '1') unset($data['quote_event']['programs']);
    bk_commit($db);echo bk_json($data);
}
catch(Throwable $e){if($db)bk_rollback($db);http_response_code(503);echo bk_json(['ok'=>false,'booking_enabled'=>false,'error'=>'Không tải được bảng hàng hiện tại. Vui lòng thử lại sau.']);}

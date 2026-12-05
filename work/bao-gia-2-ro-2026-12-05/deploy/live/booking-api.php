<?php
declare(strict_types=1);
require __DIR__.'/booking-lib.php';
require __DIR__.'/booking-users-lib.php';
require __DIR__.'/booking-holds-lib.php';
require __DIR__.'/quote-programs-lib.php';
require __DIR__.'/quote-formulas-lib.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
$db=null;$tx=false;
function response(array $x,int $code=200): never { http_response_code($code);echo bk_json($x);exit; }
function session_ready(): void {
    if(session_status()===PHP_SESSION_ACTIVE)return;
    ini_set('session.use_strict_mode','1');session_name('PALM_BOOKING');
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Strict','path'=>dirname($_SERVER['SCRIPT_NAME']).'/']);session_start();
    if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));
}
function is_admin(): bool { return !empty($_SESSION['admin'])&&bk_session_access(bk_db(),$_SESSION)!==null; }
try{
    $action=(string)($_GET['action']??'');$method=$_SERVER['REQUEST_METHOD'];
    if($action==='sheet_export'){
        if($method!=='GET')response(['ok'=>false,'error'=>'Method not allowed'],405);
        $key=(string)($_SERVER['HTTP_X_BOOKING_SYNC_KEY']??'');
        if($key===''){$auth=(string)($_SERVER['HTTP_AUTHORIZATION']??'');$key=str_starts_with($auth,'Bearer ')?substr($auth,7):'';}
        if(empty(bk_config()['sheet_key_hash'])||!preg_match('/^[a-f0-9]{64}$/D',$key)||!hash_equals(bk_config()['sheet_key_hash'],hash('sha256',$key)))response(['ok'=>false,'error'=>'Unauthorized'],401);
        $db=bk_db();bk_begin($db);$tx=true;bk_expire($db,time());
        $rows=$db->query('SELECT id,unit_id,seller_name,phone,broker_code,customer_count,status,created_at,approved_by,approved_at,expires_at,updated_at,revision FROM bk_bookings ORDER BY created_at,id')->fetchAll();
        $revision=(int)$db->query('SELECT revision FROM bk_meta WHERE id=1')->fetchColumn();bk_commit($db);$tx=false;
        try{bk_backup($db);}catch(Throwable $e){error_log('Palm booking backup failed');}
        response(['ok'=>true,'revision'=>$revision,'generated_at'=>time(),'rows'=>$rows]);
    }
    session_ready();
    if($method==='POST'){
        if((int)($_SERVER['CONTENT_LENGTH']??0)>20000)response(['ok'=>false,'error'=>'Nội dung quá lớn.'],413);
        $origin=$_SERVER['HTTP_ORIGIN']??'';$expected=bk_config()['origin'];
        if($origin!==''&&!hash_equals($expected,$origin))response(['ok'=>false,'error'=>'Nguồn gửi không hợp lệ.'],403);
        $p=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
        if(!is_array($p)||!hash_equals($_SESSION['csrf'],(string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))response(['ok'=>false,'error'=>'Phiên đã hết hạn. Vui lòng tải lại trang.'],403);
        $action=(string)($p['action']??'');
    }elseif($method==='GET')$p=[];
    else response(['ok'=>false,'error'=>'Method not allowed'],405);
    if($action==='session'){$access=bk_session_access(bk_db(),$_SESSION);response(['ok'=>true,'csrf'=>$_SESSION['csrf'],'admin'=>$access!==null,'username'=>$access?$access['username']:null,'role'=>$access?$access['role']:null,'display_name'=>$access?$access['display_name']:null,'permissions'=>bk_user_permissions($access['role']??'')]);}
    if($action==='logout'&&$method==='POST'){$_SESSION=[];session_regenerate_id(true);response(['ok'=>true]);}
    if($action==='submit')response(['ok'=>false,'error'=>'Đăng ký công khai đã đóng. Vui lòng liên hệ quản lý.'],403);
    $public=['login','status'];
    if(!in_array($action,$public,true)&&!is_admin())response(['ok'=>false,'error'=>'Vui lòng đăng nhập admin.'],401);
    if(is_admin())$_SESSION['seen']=time();
    $db=bk_db();bk_begin($db);$tx=true;
    $access=bk_session_access($db,$_SESSION);
    $required=['admin_data'=>'view','act'=>'manage_bookings','block_unit'=>'manage_bookings','edit_unit'=>'manage_inventory','quote_programs'=>'manage_inventory','apply_quote_programs'=>'manage_inventory','quote_promotions'=>'manage_inventory','apply_quote_promotions'=>'manage_inventory','users'=>'manage_users','create_user'=>'manage_users','update_user'=>'manage_users'];
    if(isset($required[$action]))bk_user_require($access,$required[$action]);
    if (in_array($action,['quote_formulas','preview_quote_formulas','apply_quote_formulas'],true)) {
        bk_user_require($access,'manage_inventory');
        if ($action==='quote_formulas' && $method==='GET') {
            $result=['state'=>bk_formula_state(bk_quote_meta($db)), 'fields'=>bk_formula_fields()];
        } elseif ($action!=='quote_formulas' && $method==='POST') {
            $result=bk_formula_process($db,$p,$access['username'],$action==='apply_quote_formulas');
        } else response(['ok'=>false,'error'=>'Thao tác không hợp lệ.'],405);
        bk_commit($db);$tx=false;
        response(['ok'=>true]+$result);
    }
    if (in_array($action,['quote_promotions','apply_quote_promotions'],true)) {
        bk_commit($db);$tx=false;
        response(['ok'=>false,'error'=>'Trang quản lý ưu đãi đã có bản mới. Tải lại tab này để tiếp tục.'],409);
    }
    if ($action==='quote_programs' && $method==='GET') {
        $state=bk_program_state(bk_quote_meta($db));
        bk_commit($db);$tx=false;
        response(['ok'=>true,'state'=>$state]);
    }
    if ($action==='apply_quote_programs' && $method==='POST') {
        $state=bk_program_apply($db,$p,$access['username']);
        bk_commit($db);$tx=false;
        response(['ok'=>true,'state'=>$state]);
    }
    bk_expire($db,time());
    if($action==='login'&&$method==='POST'){
        bk_rate($db,'login',8,900);$user=trim((string)($p['username']??''));$row=bk_q($db,'SELECT a.*,u.role,u.active,u.auth_version,u.display_name FROM bk_admin a JOIN bk_user_access u ON a.username=u.username WHERE a.username=?',[$user])->fetch();
        $pass=(string)($p['password']??'');
        if(!$row||(int)$row['active']!==1||!in_array($row['role'],['admin','operator','viewer'],true)||strlen($pass)>256||!password_verify($pass,$row['password_hash'])){$result=['ok'=>false,'error'=>'Tên đăng nhập hoặc mật khẩu không đúng.'];$code=401;}
        else{session_regenerate_id(true);$_SESSION['admin']=$row['username'];$_SESSION['auth_version']=(int)$row['auth_version'];$_SESSION['seen']=time();$_SESSION['login_at']=time();$_SESSION['csrf']=bin2hex(random_bytes(24));$result=['ok'=>true,'csrf'=>$_SESSION['csrf'],'admin'=>true,'username'=>$row['username'],'display_name'=>$row['display_name'],'role'=>$row['role'],'permissions'=>bk_user_permissions($row['role'])];}
    }elseif($action==='block_unit'&&$method==='POST')$result=['ok'=>true,'booking'=>bk_block_unit($db,$p,$_SESSION['admin'])];
    elseif($action==='status'&&$method==='POST'){
        bk_rate($db,'lookup',100,600);$id=(string)($p['id']??'');$token=(string)($p['token']??'');$r=bk_q($db,'SELECT * FROM bk_bookings WHERE id=?',[$id])->fetch();
        if(!$r||!preg_match('/^[a-f0-9]{64}$/D',$token)||!hash_equals($r['token_hash'],hash('sha256',$token))){$result=['ok'=>false,'error'=>'Không tìm thấy yêu cầu hoặc link không hợp lệ.'];$code=404;}
        else $result=['ok'=>true,'booking'=>bk_public_booking($r),'server_time'=>time()];
    }elseif($action==='admin_data'&&$method==='GET'){
        bk_ensure_extra_units($db);$result=bk_snapshot($db,true);$result['bookings']=$db->query('SELECT id,unit_id,seller_name,phone,broker_code,customer_count,status,created_at,updated_at,approved_at,expires_at,approved_by,note,revision FROM bk_bookings ORDER BY created_at DESC,id DESC LIMIT 2000')->fetchAll();
        $result['events']=$db->query('SELECT id,booking_id,action,actor,created_at FROM bk_events ORDER BY created_at DESC,id DESC LIMIT 100')->fetchAll();
        $result['revision']=(int)$db->query('SELECT revision FROM bk_meta WHERE id=1')->fetchColumn();$result['sheet_url']=bk_config()['sheet_url']??'';
        $result['role']=$access['role'];$result['permissions']=bk_user_permissions($access['role']);
    }elseif($action==='act'&&$method==='POST'){$result=['ok'=>true,'booking'=>bk_action($db,$p,$_SESSION['admin'])];}
    elseif($action==='edit_unit'&&$method==='POST'){bk_edit_unit($db,$p,$_SESSION['admin']);$result=['ok'=>true];}
    elseif($action==='users'&&$method==='GET'){$result=['ok'=>true,'users'=>bk_users_list($db)];}
    elseif($action==='create_user'&&$method==='POST'){$result=['ok'=>true,'user'=>bk_user_create($db,$p,$_SESSION['admin'])];$userChanged=true;}
    elseif($action==='update_user'&&$method==='POST'){$result=['ok'=>true]+bk_user_update($db,$p,$_SESSION['admin']);$userChanged=true;}
    else{$result=['ok'=>false,'error'=>'Thao tác không hợp lệ.'];$code=400;}
    bk_commit($db);$tx=false;try{bk_backup($db);if(!empty($userChanged))bk_users_backup($db);}catch(Throwable $e){error_log('Palm booking backup failed');}response($result,$code??200);
}catch(BkAccessDenied $e){if($tx&&$db)bk_rollback($db);response(['ok'=>false,'error'=>$e->getMessage()],403);}
catch(BkSessionRevoked $e){if($tx&&$db)bk_rollback($db);response(['ok'=>false,'error'=>$e->getMessage()],401);
}catch(DomainException $e){if($tx&&$db){bk_commit($db);$tx=false;}response(['ok'=>false,'error'=>$e->getMessage()],409);}
catch(JsonException $e){if($tx&&$db)bk_rollback($db);response(['ok'=>false,'error'=>'Dữ liệu gửi chưa đúng định dạng.'],400);}
catch(Throwable $e){if($tx&&$db)bk_rollback($db);error_log('Palm booking error: '.get_class($e));response(['ok'=>false,'error'=>'Hệ thống booking chưa sẵn sàng. Vui lòng thử lại sau.'],503);}

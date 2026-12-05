<?php
declare(strict_types=1);

class BkAccessDenied extends RuntimeException {}
class BkSessionRevoked extends RuntimeException {}

function bk_user_permissions(string $role): array {
    return ['view'=>$role!=='','manage_users'=>$role==='admin','manage_inventory'=>$role==='admin','manage_bookings'=>in_array($role,['admin','operator'],true)];
}
function bk_users_schema(object $db,string $owner='admin',string $previousOwner=''): void {
    $hasOwner=(bool)bk_q($db,'SELECT username FROM bk_admin WHERE username=?',[$owner])->fetch();
    $hasPrevious=$previousOwner!==''&&(bool)bk_q($db,'SELECT username FROM bk_admin WHERE username=?',[$previousOwner])->fetch();
    if(!$hasOwner&&!$hasPrevious)throw new RuntimeException('OWNER_NOT_FOUND');
    if($hasOwner&&$hasPrevious&&$owner!==$previousOwner)throw new RuntimeException('OWNER_NAME_CONFLICT');
    $end=bk_driver($db)==='mysql'?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci':'';
    $db->exec('CREATE TABLE IF NOT EXISTS bk_user_access (username VARCHAR(60) PRIMARY KEY,display_name VARCHAR(400) NOT NULL,role VARCHAR(20) NOT NULL,active INTEGER NOT NULL,revision INTEGER NOT NULL,auth_version INTEGER NOT NULL,created_by VARCHAR(60) NOT NULL,created_at BIGINT NOT NULL,updated_at BIGINT NOT NULL)'.$end);
    bk_begin($db);
    try{
        if($hasPrevious&&$owner!==$previousOwner){
            bk_q($db,'UPDATE bk_admin SET username=? WHERE username=?',[$owner,$previousOwner]);
            bk_q($db,'UPDATE bk_user_access SET username=? WHERE username=?',[$owner,$previousOwner]);
        }
        foreach($db->query('SELECT username FROM bk_admin')->fetchAll() as $row){
            if(!bk_q($db,'SELECT username FROM bk_user_access WHERE username=?',[$row['username']])->fetch())
                bk_q($db,'INSERT INTO bk_user_access (username,display_name,role,active,revision,auth_version,created_by,created_at,updated_at) VALUES (?,?,?,1,1,1,?,?,?)',[$row['username'],$row['username'],$row['username']===$owner?'admin':'operator',$owner,time(),time()]);
        }
        bk_commit($db);
    }catch(Throwable $e){bk_rollback($db);throw $e;}
}
function bk_session_access(object $db,array $session,?int $now=null): ?array {
    $now=$now??time();$username=(string)($session['admin']??'');
    if($username===''||($session['seen']??0)<=$now-1800||($session['login_at']??0)<=$now-28800)return null;
    $row=bk_q($db,'SELECT u.* FROM bk_user_access u JOIN bk_admin a ON a.username=u.username WHERE u.username=?',[$username])->fetch();
    if(!$row||(int)$row['active']!==1||(int)$row['auth_version']!==(int)($session['auth_version']??1))return null;
    if(!in_array($row['role'],['admin','operator','viewer'],true))return null;
    return $row;
}
function bk_user_require(?array $access,string $permission): void {
    if(!$access)throw new BkSessionRevoked('Phiên đã hết hạn hoặc tài khoản bị khóa. Vui lòng đăng nhập lại.');
    if(empty(bk_user_permissions($access['role'])[$permission]))throw new BkAccessDenied('Tài khoản không có quyền thực hiện thao tác này.');
}
function bk_user_public(array $r): array {
    return ['username'=>$r['username'],'display_name'=>$r['display_name'],'role'=>$r['role'],'active'=>(int)$r['active']===1,'revision'=>(int)$r['revision'],'created_by'=>$r['created_by'],'created_at'=>(int)$r['created_at'],'updated_at'=>(int)$r['updated_at']];
}
function bk_users_list(object $db): array {
    return array_map('bk_user_public',$db->query('SELECT u.* FROM bk_user_access u JOIN bk_admin a ON a.username=u.username ORDER BY u.created_at,u.username')->fetchAll());
}
function bk_user_fields(array $p,bool $creating): array {
    $name=trim((string)($p['display_name']??''));$role=(string)($p['role']??'');$active=$p['active']??true;
    if(!preg_match('/^[^\x00-\x1F<>]{2,100}$/uD',$name))throw new DomainException('Tên hiển thị cần từ 2 đến 100 ký tự, không chứa thẻ HTML.');
    if(!in_array($role,['admin','operator','viewer'],true))throw new DomainException('Vai trò không hợp lệ.');
    if(!is_bool($active))throw new DomainException('Trạng thái tài khoản chưa hợp lệ.');
    $password=(string)($p['password']??'');
    if($creating||$password!==''){
        if(strlen($password)<14||strlen($password)>128)throw new DomainException('Mật khẩu cần từ 14 đến 128 ký tự.');
        if(!hash_equals($password,(string)($p['password_confirmation']??'')))throw new DomainException('Hai ô mật khẩu chưa trùng nhau.');
    }
    return [$name,$role,$active,$password];
}
function bk_user_create(object $db,array $p,string $actor): array {
    $access=bk_q($db,'SELECT * FROM bk_user_access WHERE username=?',[$actor])->fetch();bk_user_require($access&&$access['active']?$access:null,'manage_users');
    [$name,$role,$active,$password]=bk_user_fields($p,true);$username=strtolower(trim((string)($p['username']??'')));
    if(!preg_match('/^[a-z0-9][a-z0-9_.-]{2,39}$/D',$username))throw new DomainException('Tên đăng nhập cần 3-40 ký tự: chữ không dấu, số, dấu chấm, gạch ngang hoặc gạch dưới.');
    if(bk_q($db,'SELECT username FROM bk_admin WHERE username=?',[$username])->fetch()||bk_q($db,'SELECT username FROM bk_user_access WHERE username=?',[$username])->fetch())throw new DomainException('Tên đăng nhập đã tồn tại.');
    $hash=password_hash($password,PASSWORD_DEFAULT);$now=time();
    bk_q($db,'INSERT INTO bk_admin (username,password_hash) VALUES (?,?)',[$username,$hash]);
    bk_q($db,'INSERT INTO bk_user_access (username,display_name,role,active,revision,auth_version,created_by,created_at,updated_at) VALUES (?,?,?,?,1,1,?,?,?)',[$username,$name,$role,$active?1:0,$actor,$now,$now]);
    bk_event($db,'','user_created',$actor,['username'=>$username,'role'=>$role,'active'=>$active]);
    return bk_user_public(bk_q($db,'SELECT * FROM bk_user_access WHERE username=?',[$username])->fetch());
}
function bk_user_update(object $db,array $p,string $actor): array {
    $access=bk_q($db,'SELECT * FROM bk_user_access WHERE username=?',[$actor])->fetch();bk_user_require($access&&$access['active']?$access:null,'manage_users');
    $username=(string)($p['username']??'');$old=bk_q($db,'SELECT * FROM bk_user_access WHERE username=?',[$username])->fetch();
    if(!$old)throw new DomainException('Không tìm thấy tài khoản.');
    if((int)($p['revision']??0)!==(int)$old['revision'])throw new DomainException('Tài khoản vừa được cập nhật. Vui lòng tải lại trước khi lưu.');
    [$name,$role,$active,$password]=bk_user_fields($p,false);
    if($username===$actor&&(!$active||$role!=='admin'))throw new DomainException('Không thể tự khóa hoặc hạ quyền tài khoản đang sử dụng.');
    if($old['role']==='admin'&&(int)$old['active']===1&&(!$active||$role!=='admin')){
        if((int)$db->query("SELECT COUNT(*) FROM bk_user_access WHERE role='admin' AND active=1")->fetchColumn()<=1)throw new DomainException('Cần giữ ít nhất một quản trị viên hoạt động.');
    }
    $revoke=$old['role']!==$role||((int)$old['active']===1)!==$active||$password!=='';
    bk_q($db,'UPDATE bk_user_access SET display_name=?,role=?,active=?,revision=revision+1,auth_version=auth_version+?,updated_at=? WHERE username=?',[$name,$role,$active?1:0,$revoke?1:0,time(),$username]);
    if($password!=='')bk_q($db,'UPDATE bk_admin SET password_hash=? WHERE username=?',[password_hash($password,PASSWORD_DEFAULT),$username]);
    bk_event($db,'',$password!==''?'user_password_reset':'user_updated',$actor,['username'=>$username,'old_role'=>$old['role'],'role'=>$role,'active'=>$active,'sessions_revoked'=>$revoke]);
    return ['user'=>bk_user_public(bk_q($db,'SELECT * FROM bk_user_access WHERE username=?',[$username])->fetch()),'session_invalidated'=>$username===$actor&&$revoke];
}
function bk_users_backup(object $db): void {
    $dir=bk_private().'/backups';if(!is_dir($dir)&&!@mkdir($dir,0700,true))throw new RuntimeException('BACKUP_DIRECTORY');
    $lock=fopen($dir.'/users-backup.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('BACKUP_LOCK');
    try{
        bk_begin($db);$rows=$db->query('SELECT u.*,a.password_hash FROM bk_user_access u JOIN bk_admin a ON a.username=u.username')->fetchAll();bk_commit($db);
        $file=$dir.'/users-'.gmdate('Y-m-d').'.json.gz';$tmp=$file.'.pending';
        if(file_put_contents($tmp,gzencode(bk_json(['format'=>1,'created_at'=>time(),'users'=>$rows]),6),LOCK_EX)===false)throw new RuntimeException('BACKUP_WRITE');
        chmod($tmp,0600);if(!rename($tmp,$file))throw new RuntimeException('BACKUP_RENAME');
        foreach(glob($dir.'/users-????-??-??.json.gz') as $old)if(filemtime($old)<time()-14*86400)unlink($old);
    }catch(Throwable $e){bk_rollback($db);throw $e;}finally{flock($lock,LOCK_UN);fclose($lock);}
}

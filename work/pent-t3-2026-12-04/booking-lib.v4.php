<?php
declare(strict_types=1);

// MySQLi adapter for shared hosts without PDO. Prepared parameters and InnoDB
// transactions retain the same domain operations used by the local PDO tests.
class BkMysqliResult {
    private $result;
    function __construct($result){$this->result=$result;}
    function fetch(){return $this->result?($this->result->fetch_assoc()??false):false;}
    function fetchAll(): array {$rows=[];while($row=$this->fetch())$rows[]=$row;return $rows;}
    function fetchColumn(int $n=0){$row=$this->fetch();return $row?array_values($row)[$n]:false;}
}
class BkMysqliStatement extends BkMysqliResult {
    private $statement;
    function __construct($statement){$this->statement=$statement;parent::__construct(null);}
    function execute(array $values=[]): void {
        if($values){$types=str_repeat('s',count($values));$args=[$types];foreach($values as &$value)$args[]=&$value;unset($value);call_user_func_array([$this->statement,'bind_param'],$args);}
        $this->statement->execute();parent::__construct($this->statement->get_result());
    }
}
class BkMysqli {
    private $connection;private bool $transaction=false;
    function __construct(array $c){
        if(!class_exists('mysqli'))throw new DomainException('PHP chưa bật MySQLi hoặc PDO MySQL.');
        if(!preg_match('/^mysql:host=([^;]+);dbname=([^;]+);charset=utf8mb4$/D',$c['dsn'],$m))throw new RuntimeException('MYSQL_DSN');
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        $this->connection=new mysqli($m[1],$c['user'],$c['password'],$m[2]);$this->connection->set_charset('utf8mb4');
        if(!method_exists('mysqli_stmt','get_result'))throw new DomainException('MySQLi cần mysqlnd để đọc kết quả an toàn.');
    }
    function query(string $sql): object {$r=$this->connection->query($sql);return new BkMysqliResult($r instanceof mysqli_result?$r:null);}
    function exec(string $sql): void {$this->connection->query($sql);}
    function prepare(string $sql): object {return new BkMysqliStatement($this->connection->prepare($sql));}
    function beginTransaction(): void {$this->connection->begin_transaction();$this->transaction=true;}
    function commit(): void {$this->connection->commit();$this->transaction=false;}
    function rollBack(): void {$this->connection->rollback();$this->transaction=false;}
    function inTransaction(): bool {return $this->transaction;}
}
function bk_driver(object $db): string {return $db instanceof BkMysqli?'mysql':$db->getAttribute(PDO::ATTR_DRIVER_NAME);}
function bk_connect(array $c): object {
    if(str_starts_with($c['dsn'],'mysql:')&&(!class_exists('PDO')||!in_array('mysql',PDO::getAvailableDrivers(),true)))return new BkMysqli($c);
    $db=new PDO($c['dsn'],$c['user']??'', $c['password']??'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if(bk_driver($db)==='mysql'){$db->exec('SET NAMES utf8mb4');$db->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);}else $db->exec('PRAGMA busy_timeout=8000');
    return $db;
}

function bk_private(): string { return getenv('PALM_BOOKING_PRIVATE') ?: dirname(__DIR__, 2).'/palm-inventory-private/booking'; }
function bk_config(): array {
    static $c;
    if ($c === null) {
        $p=bk_private().'/config.php';
        if (!is_file($p)) throw new RuntimeException('BOOKING_NOT_CONFIGURED');
        $c=require $p;
    }
    return $c;
}
function bk_db(): object {
    static $db;
    if (!$db) {
        $db=bk_connect(bk_config());
    }
    return $db;
}
function bk_q(object $db,string $sql,array $v=[]): object { $s=$db->prepare($sql);$s->execute($v);return $s; }
function bk_json($x): string { return json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); }
function bk_begin(object $db): void {
    if(bk_driver($db)==='sqlite') $db->exec('BEGIN IMMEDIATE');
    else { $db->beginTransaction();$db->query('SELECT id FROM bk_meta WHERE id=1 FOR UPDATE')->fetch(); }
}
function bk_commit(object $db): void { if(bk_driver($db)==='sqlite')$db->exec('COMMIT');else $db->commit(); }
function bk_rollback(object $db): void { try { if(bk_driver($db)==='sqlite')$db->exec('ROLLBACK');elseif($db->inTransaction())$db->rollBack(); } catch(Throwable $e){} }
function bk_version(object $db): void { $db->exec('UPDATE bk_meta SET revision=revision+1 WHERE id=1'); }
function bk_event(object $db,string $id,string $action,string $actor,array $detail=[]): void {
    bk_q($db,'INSERT INTO bk_events (id,booking_id,action,actor,detail,created_at) VALUES (?,?,?,?,?,?)',[bin2hex(random_bytes(16)),$id,$action,$actor,bk_json($detail),time()]);
}
function bk_expire(object $db,int $now): void {
    $rs=bk_q($db,"SELECT id FROM bk_bookings WHERE status='approved' AND expires_at<=?",[$now])->fetchAll();
    foreach($rs as $r){bk_q($db,"UPDATE bk_bookings SET status='expired',updated_at=?,revision=revision+1 WHERE id=?",[$now,$r['id']]);bk_event($db,$r['id'],'expired','system');}
    if($rs)bk_version($db);
}
function bk_rate(object $db,string $scope,int $max,int $seconds): void {
    $now=time();$key=hash_hmac('sha256',$scope.'|'.($_SERVER['REMOTE_ADDR']??'local'),bk_config()['secret']);
    $r=bk_q($db,'SELECT hits,started_at FROM bk_rate WHERE id=?',[$key])->fetch();
    if(!$r)bk_q($db,'INSERT INTO bk_rate (id,hits,started_at) VALUES (?,1,?)',[$key,$now]);
    elseif((int)$r['started_at']+$seconds<=$now)bk_q($db,'UPDATE bk_rate SET hits=1,started_at=? WHERE id=?',[$now,$key]);
    elseif((int)$r['hits']>=$max)throw new DomainException('Bạn thao tác quá nhanh. Vui lòng thử lại sau.');
    else bk_q($db,'UPDATE bk_rate SET hits=hits+1 WHERE id=?',[$key]);
    bk_q($db,'DELETE FROM bk_rate WHERE started_at<?',[$now-86400]);
}
// Căn nằm trên tầng dải (vd. PENT Tháp 3/4) ở trạng thái Chưa mở chỉ hiện cho phiên quản trị; public vẫn thấy dải nhãn.
function bk_staff_only_unit(array $u,array $bandFloors): bool { return ($u[4]??'')==='l'&&isset($bandFloors[($u[0]??'').'|'.($u[1]??'')]); }
function bk_snapshot(object $db,bool $admin=false,bool $staff=false): array {
    $m=$db->query('SELECT * FROM bk_meta WHERE id=1')->fetch();$meta=json_decode($m['seed_json'],true);
    $staff=$staff||$admin;$bandFloors=[];foreach(($meta['bands']??[]) as $b)$bandFloors[$b[0].'|'.$b[1]]=1;
    $active=[];foreach(bk_q($db,"SELECT unit_id,id,expires_at FROM bk_bookings WHERE status='approved' AND expires_at>?",[time()])->fetchAll() as $b)$active[$b['unit_id']]=$b;
    $units=[];$shops=[];$rows=[];$holds=[];
    foreach($db->query('SELECT * FROM bk_units ORDER BY sort_order')->fetchAll() as $r){
        $u=json_decode($r['unit_json'],true);$u[4]=$r['base_status'];
        if($u[4]==='a'&&isset($active[$r['id']])){ $u[4]='b';$holds[$r['id']]=['expires_at'=>(int)$active[$r['id']]['expires_at']]; }
        if(!$staff&&bk_staff_only_unit($u,$bandFloors))continue;
        $units[]=$u;
        if($r['shop_json']){$x=json_decode($r['shop_json'],true);$x['status']=$u[4];if(in_array($u[4],['a','b'],true))$x['hide']=false;$shops[]=$x;}
        if($r['detail_json'])$rows[$r['id']]=json_decode($r['detail_json'],true);
    }
    $result=['ok'=>true,'units'=>$units,'shopItems'=>$shops,'rows'=>(object)$rows,'cols'=>$meta['cols'],'bands'=>$meta['bands'],'at'=>gmdate('c',(int)$m['updated_at']),'sourceTime'=>$meta['sourceTime']??null,'version'=>'booking-'.$m['revision'],'holds'=>(object)$holds,'booking_enabled'=>$admin,'server_time'=>time()];
    if($admin){$result['pending']=bk_q($db,"SELECT unit_id,COUNT(*) AS n FROM bk_bookings WHERE status='pending' GROUP BY unit_id")->fetchAll();$result['base_statuses']=$db->query('SELECT id,base_status FROM bk_units')->fetchAll();}
    return $result;
}
// Bổ sung căn Pent Tháp 3/4 (tầng 35) một lần, trạng thái Chưa mở. Idempotent, chạy trong transaction của admin_data.
const BK_EXTRA_UNITS=[['Tháp 3','35','2','T3-35-01','PENT'],['Tháp 3','35','5','T3-35-02','PENT'],['Tháp 4','35','5','T4-35-01','PENT'],['Tháp 4','35','2','T4-35-02','PENT']];
function bk_ensure_extra_units(object $db): void {
    $sort=null;$added=[];
    foreach(BK_EXTRA_UNITS as $x){
        $cur=bk_q($db,'SELECT unit_json FROM bk_units WHERE id=?',[$x[3]])->fetch();
        if($cur){ // giữ tên hiển thị PENT (u[7]) và cột vị trí (u[2]); mã căn, trạng thái, chi tiết không đổi
            $u=json_decode($cur['unit_json'],true);if(is_array($u)&&(($u[7]??'')!==$x[4]||(string)($u[2]??'')!==$x[2])){$u[7]=$x[4];$u[2]=$x[2];bk_q($db,'UPDATE bk_units SET unit_json=?,updated_at=? WHERE id=?',[bk_json($u),time(),$x[3]]);$added[]=$x[3];}
            continue;
        }
        if($sort===null)$sort=(int)$db->query('SELECT COALESCE(MAX(sort_order),0) FROM bk_units')->fetchColumn();
        $u=[$x[0],$x[1],$x[2],$x[3],'l','','',$x[4],false];
        bk_q($db,'INSERT INTO bk_units (id,base_status,unit_json,shop_json,detail_json,sort_order,updated_at) VALUES (?,?,?,?,?,?,?)',[$x[3],'l',bk_json($u),null,null,++$sort,time()]);$added[]=$x[3];
    }
    if($added){bk_event($db,'','unit_created','system',['unit_ids'=>$added]);bk_version($db);bk_q($db,'UPDATE bk_meta SET updated_at=? WHERE id=1',[time()]);}
}
function bk_phone(string $s): string {
    $s=preg_replace('/[\s().-]+/','',$s);if(str_starts_with($s,'+84'))$s='0'.substr($s,3);elseif(str_starts_with($s,'84')&&strlen($s)===11)$s='0'.substr($s,2);
    if(!preg_match('/^0[35789][0-9]{8}$/D',$s))throw new DomainException('Số điện thoại Việt Nam chưa hợp lệ.');return $s;
}
function bk_submit(object $db,array $p): array {
    $name=trim((string)($p['seller_name']??''));$phone=bk_phone((string)($p['phone']??''));$code=strtoupper(trim((string)($p['broker_code']??'')));
    $count=filter_var($p['customer_count']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>999]]);
    $unit=trim((string)($p['unit_id']??''));$key=(string)($p['request_key']??'');$token=(string)($p['token']??'');
    if(!preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\x{0027}-]{1,99}$/uD',$name))throw new DomainException('Vui lòng nhập họ tên từ 2 đến 100 ký tự.');
    if(!preg_match('/^[A-Z]{3}$/D',$code))throw new DomainException('Mã sàn cần đúng 3 chữ A-Z.');
    if(!$count)throw new DomainException('Số lượng khách cần từ 1 đến 999.');
    if(!preg_match('/^[a-f0-9]{32,64}$/D',$key)||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new DomainException('Phiên đăng ký không hợp lệ. Vui lòng tải lại trang.');
    if(!empty($p['website']))throw new DomainException('Không thể tiếp nhận yêu cầu.');
    $hash=hash('sha256',$token);$old=bk_q($db,'SELECT * FROM bk_bookings WHERE request_key=?',[$key])->fetch();
    if($old){if(!hash_equals($old['token_hash'],$hash)||$old['unit_id']!==$unit||$old['phone']!==$phone||$old['seller_name']!==$name||$old['broker_code']!==$code||(int)$old['customer_count']!==$count)throw new DomainException('Mã gửi đã được sử dụng cho nội dung khác.');return bk_public_booking($old);}
    bk_rate($db,'submit',8,600);
    $u=bk_q($db,'SELECT * FROM bk_units WHERE id=?',[$unit])->fetch();
    if(!$u||$u['base_status']!=='a'||bk_q($db,"SELECT id FROM bk_bookings WHERE unit_id=? AND status='approved' AND expires_at>?",[$unit,time()])->fetch())throw new DomainException('Căn này hiện không còn trống. Vui lòng chọn căn khác.');
    if(bk_q($db,"SELECT id FROM bk_bookings WHERE unit_id=? AND phone=? AND status='pending'",[$unit,$phone])->fetch())throw new DomainException('Số điện thoại này đã có yêu cầu chờ duyệt cho căn. Vui lòng xem yêu cầu đã gửi.');
    $id='BK'.strtoupper(bin2hex(random_bytes(8)));$now=time();
    bk_q($db,"INSERT INTO bk_bookings (id,unit_id,seller_name,phone,broker_code,customer_count,status,created_at,updated_at,approved_by,note,token_hash,request_key,revision) VALUES (?,?,?,?,?,?,'pending',?,?,'','',?,?,1)",[$id,$unit,$name,$phone,$code,$count,$now,$now,$hash,$key]);
    bk_event($db,$id,'submitted','seller');bk_version($db);
    return bk_public_booking(bk_q($db,'SELECT * FROM bk_bookings WHERE id=?',[$id])->fetch());
}
function bk_public_booking(array $r): array {
    return ['id'=>$r['id'],'unit_id'=>$r['unit_id'],'status'=>$r['status'],'created_at'=>(int)$r['created_at'],'updated_at'=>(int)$r['updated_at'],'approved_at'=>isset($r['approved_at'])?(int)$r['approved_at']:null,'expires_at'=>isset($r['expires_at'])?(int)$r['expires_at']:null];
}
function bk_action(object $db,array $p,string $actor): array {
    $id=(string)($p['id']??'');$action=(string)($p['decision']??'');$r=bk_q($db,'SELECT * FROM bk_bookings WHERE id=?',[$id])->fetch();
    if(!$r)throw new DomainException('Không tìm thấy booking.');
    if((int)($p['revision']??0)!==(int)$r['revision'])throw new DomainException('Yêu cầu vừa được cập nhật. Vui lòng tải lại trước khi xử lý.');
    $note=trim((string)($p['note']??''));if(strlen($note)>3000)throw new DomainException('Ghi chú quá dài.');
    $now=time();$expires=$r['expires_at'];$approved=$r['approved_at'];$by=$r['approved_by'];$status=$r['status'];
    if($action==='approve'){
        if(empty($p['verified']))throw new DomainException('Cần xác nhận đã đối chiếu thông tin seller và số điện thoại trước khi duyệt.');
        if($status!=='pending')throw new DomainException('Chỉ duyệt yêu cầu đang chờ.');
        $u=bk_q($db,'SELECT base_status FROM bk_units WHERE id=?',[$r['unit_id']])->fetch();
        if(!$u||$u['base_status']!=='a'||bk_q($db,"SELECT id FROM bk_bookings WHERE unit_id=? AND status='approved' AND expires_at>?",[$r['unit_id'],$now])->fetch())throw new DomainException('Căn đã được giữ hoặc không còn mở bán.');
        $status='approved';$approved=$now;$by=$actor;$expires=$now+1800;
    }elseif($action==='reject'){
        if($status!=='pending')throw new DomainException('Chỉ từ chối yêu cầu đang chờ.');$status='rejected';
    }elseif($action==='cancel'){
        if(!in_array($status,['pending','approved'],true))throw new DomainException('Yêu cầu đã kết thúc.');$status='cancelled';
    }elseif($action==='extend'){
        if($status!=='approved'||(int)$expires<=$now)throw new DomainException('Booking không còn trong thời gian giữ.');
        if(array_key_exists('extension_minutes',$p)){
            $minutes=filter_var($p['extension_minutes'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1440]]);
            if(is_bool($p['extension_minutes'])||!is_scalar($p['extension_minutes'])||$minutes===false)throw new DomainException('Gia hạn cần số phút nguyên từ 1 đến 1.440.');
            $expires=(int)$expires+$minutes*60;$hours=$minutes/60;
        }else{
        $hours=array_key_exists('extension_hours',$p)?$p['extension_hours']:0.5;
        if((!is_int($hours)&&!is_float($hours)&&!is_string($hours))||!preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/D',(string)$hours))throw new DomainException('Số giờ gia hạn phải là số, theo bước 0,5 giờ.');
        $hours=(float)$hours;
        if(!is_finite($hours)||$hours<0.5||$hours>24||abs($hours*2-round($hours*2))>0.000001)throw new DomainException('Gia hạn từ 0,5 đến 24 giờ, theo bước 0,5 giờ.');
        $expires=(int)$expires+(int)round($hours*3600);
        }
        if($expires>$now+86400)throw new DomainException('Thời gian giữ tối đa 24 giờ kể từ hiện tại.');
    }else throw new DomainException('Thao tác không hợp lệ.');
    bk_q($db,'UPDATE bk_bookings SET status=?,approved_at=?,approved_by=?,expires_at=?,note=?,updated_at=?,revision=revision+1 WHERE id=?',[$status,$approved,$by,$expires,$note,$now,$id]);
    bk_event($db,$id,$action,$actor,['note'=>$note,'expires_at'=>$expires,'seller_verified'=>$action==='approve']+($action==='extend'?['extension_hours'=>$hours,'extension_minutes'=>(int)round($hours*60)]:[]));
    bk_version($db);bk_q($db,'UPDATE bk_meta SET updated_at=? WHERE id=1',[$now]);
    return bk_q($db,'SELECT * FROM bk_bookings WHERE id=?',[$id])->fetch();
}
function bk_edit_unit(object $db,array $p,string $actor): void {
    $id=(string)($p['unit_id']??'');$r=bk_q($db,'SELECT * FROM bk_units WHERE id=?',[$id])->fetch();if(!$r)throw new DomainException('Không tìm thấy căn.');
    $meta=$db->query('SELECT revision FROM bk_meta WHERE id=1')->fetch();if((int)($p['version']??-1)!==(int)$meta['revision'])throw new DomainException('Bảng hàng vừa thay đổi. Vui lòng tải lại.');
    $status=(string)($p['base_status']??'');if(!in_array($status,['a','s','l'],true))throw new DomainException('Trạng thái căn không hợp lệ.');
    $detail=$p['detail']??[];$cols=json_decode($db->query('SELECT seed_json FROM bk_meta WHERE id=1')->fetchColumn(),true)['cols'];
    if(!is_array($detail)||count($detail)!==count($cols))throw new DomainException('Chi tiết căn không đúng cấu trúc.');
    foreach($detail as $v)if(!is_scalar($v)&&$v!==null||strlen((string)$v)>2000)throw new DomainException('Thông tin chi tiết quá dài hoặc không hợp lệ.');
    if($status!=='a')foreach(bk_q($db,"SELECT id FROM bk_bookings WHERE unit_id=? AND status IN ('pending','approved')",[$id])->fetchAll() as $b){bk_q($db,"UPDATE bk_bookings SET status='cancelled',updated_at=?,revision=revision+1 WHERE id=?",[time(),$b['id']]);bk_event($db,$b['id'],'inventory_unavailable',$actor);}
    bk_q($db,'UPDATE bk_units SET base_status=?,detail_json=?,updated_at=? WHERE id=?',[$status,bk_json(array_values($detail)),time(),$id]);
    bk_event($db,'','unit_updated',$actor,['unit_id'=>$id,'old_status'=>$r['base_status'],'new_status'=>$status,'old_detail'=>$r['detail_json'],'new_detail'=>$detail]);bk_version($db);bk_q($db,'UPDATE bk_meta SET updated_at=? WHERE id=1',[time()]);
}
function bk_schema(object $db): void {
    $mysql=bk_driver($db)==='mysql';$end=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci':'';
    foreach([
      'CREATE TABLE bk_meta (id INTEGER PRIMARY KEY,revision INTEGER NOT NULL,updated_at BIGINT NOT NULL,seed_json LONGTEXT NOT NULL)',
      'CREATE TABLE bk_units (id VARCHAR(60) PRIMARY KEY,base_status CHAR(1) NOT NULL,unit_json LONGTEXT NOT NULL,shop_json LONGTEXT,detail_json LONGTEXT,sort_order INTEGER NOT NULL,updated_at BIGINT NOT NULL)',
      'CREATE TABLE bk_bookings (id VARCHAR(24) PRIMARY KEY,unit_id VARCHAR(60) NOT NULL,seller_name VARCHAR(400) NOT NULL,phone VARCHAR(20) NOT NULL,broker_code CHAR(3) NOT NULL,customer_count INTEGER NOT NULL,status VARCHAR(16) NOT NULL,created_at BIGINT NOT NULL,updated_at BIGINT NOT NULL,approved_at BIGINT NULL,expires_at BIGINT NULL,approved_by VARCHAR(100) NOT NULL,note TEXT NOT NULL,token_hash CHAR(64) NOT NULL,request_key CHAR(64) NOT NULL UNIQUE,revision INTEGER NOT NULL)',
      'CREATE TABLE bk_events (id CHAR(32) PRIMARY KEY,booking_id VARCHAR(24) NOT NULL,action VARCHAR(40) NOT NULL,actor VARCHAR(100) NOT NULL,detail LONGTEXT NOT NULL,created_at BIGINT NOT NULL)',
      'CREATE TABLE bk_admin (username VARCHAR(60) PRIMARY KEY,password_hash VARCHAR(255) NOT NULL)',
      'CREATE TABLE bk_rate (id CHAR(64) PRIMARY KEY,hits INTEGER NOT NULL,started_at BIGINT NOT NULL)',
    ] as $sql)$db->exec($sql.$end);
    $db->exec('CREATE INDEX bk_unit_status ON bk_bookings (unit_id,status,expires_at)');$db->exec('CREATE INDEX bk_updated ON bk_bookings (updated_at)');
}
function bk_seed(object $db,array $seed,string $username,string $hash): void {
    $shop=[];foreach($seed['shopItems'] as $x)$shop[$x['id']]=$x;
    $meta=['cols'=>$seed['cols'],'bands'=>$seed['bands'],'sourceTime'=>$seed['sourceTime']??null];
    bk_q($db,'INSERT INTO bk_meta (id,revision,updated_at,seed_json) VALUES (1,1,?,?)',[time(),bk_json($meta)]);
    foreach($seed['units'] as $i=>$u)bk_q($db,'INSERT INTO bk_units (id,base_status,unit_json,shop_json,detail_json,sort_order,updated_at) VALUES (?,?,?,?,?,?,?)',[$u[3],$u[4],bk_json($u),isset($shop[$u[3]])?bk_json($shop[$u[3]]):null,isset($seed['rows'][$u[3]])?bk_json($seed['rows'][$u[3]]):null,$i,time()]);
    bk_q($db,'INSERT INTO bk_admin (username,password_hash) VALUES (?,?)',[$username,$hash]);
}
function bk_backup(object $db): void {
    // Daily coherent data snapshot. Secrets/admin hashes are excluded; config stays private.
    $dir=bk_private().'/backups';if(!is_dir($dir)&&!@mkdir($dir,0700,true))throw new RuntimeException('BACKUP_DIRECTORY');
    $file=$dir.'/booking-'.gmdate('Y-m-d').'.json.gz';if(is_file($file))return;
    $lock=fopen($dir.'/.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return;
    try{
        if(is_file($file))return;
        bk_begin($db);$out=['format'=>1,'created_at'=>time(),'meta'=>$db->query('SELECT * FROM bk_meta')->fetchAll(),'units'=>$db->query('SELECT * FROM bk_units')->fetchAll(),'bookings'=>$db->query('SELECT * FROM bk_bookings')->fetchAll(),'events'=>$db->query('SELECT * FROM bk_events')->fetchAll()];bk_commit($db);
        $tmp=$file.'.pending';if(file_put_contents($tmp,gzencode(bk_json($out),6),LOCK_EX)===false)throw new RuntimeException('BACKUP_WRITE');chmod($tmp,0600);if(!rename($tmp,$file))throw new RuntimeException('BACKUP_RENAME');
        foreach(glob($dir.'/booking-????-??-??.json.gz') as $old)if(filemtime($old)<time()-14*86400)unlink($old);
    }catch(Throwable $e){bk_rollback($db);throw $e;}finally{flock($lock,LOCK_UN);fclose($lock);}
}

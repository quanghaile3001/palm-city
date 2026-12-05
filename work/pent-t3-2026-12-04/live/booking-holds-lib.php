<?php
declare(strict_types=1);

// Called only after server-side session and manage_bookings checks, under bk_begin.
function bk_block_unit(object $db,array $p,string $actor): array {
    if($actor==='')throw new DomainException('Vui lòng đăng nhập quản lý.');
    $unit=trim((string)($p['unit_id']??''));$key=(string)($p['request_key']??'');
    if(!preg_match('/^[a-f0-9]{32,64}$/D',$key))throw new DomainException('Mã thao tác không hợp lệ. Vui lòng mở lại căn.');
    $note=$p['note']??'';
    if(!is_string($note)||strlen($note)>1500)throw new DomainException('Ghi chú quá dài hoặc chưa đúng định dạng. Vui lòng rút gọn nội dung.');
    $note=trim($note);
    $key=hash('sha256','block|'.$actor.'|'.$key);
    $old=bk_q($db,'SELECT * FROM bk_bookings WHERE request_key=?',[$key])->fetch();
    if($old){if($old['unit_id']!==$unit||$old['note']!==$note)throw new DomainException('Mã thao tác đã được dùng cho căn hoặc ghi chú khác. Vui lòng làm mới để đối chiếu lần block đã lưu.');return bk_public_booking($old);}
    $u=bk_q($db,'SELECT base_status FROM bk_units WHERE id=?',[$unit])->fetch();$now=time();
    if(!$u||$u['base_status']!=='a'||bk_q($db,"SELECT id FROM bk_bookings WHERE unit_id=? AND status='approved' AND expires_at>?",[$unit,$now])->fetch())throw new DomainException('Căn này hiện không còn trống. Vui lòng làm mới bảng hàng.');
    bk_rate($db,'block:'.$actor,60,600);
    $id='BK'.strtoupper(bin2hex(random_bytes(8)));$expires=$now+1800;
    // Existing schema, no invented seller/phone/broker data. Internal holds have count 0.
    bk_q($db,"INSERT INTO bk_bookings (id,unit_id,seller_name,phone,broker_code,customer_count,status,created_at,updated_at,approved_at,expires_at,approved_by,note,token_hash,request_key,revision) VALUES (?,?, '','','',0,'approved',?,?,?,?,?,?,?,?,1)",[$id,$unit,$now,$now,$now,$expires,$actor,$note,hash('sha256',random_bytes(32)),$key]);
    bk_event($db,$id,'blocked',$actor,['unit_id'=>$unit,'minutes'=>30,'expires_at'=>$expires,'note'=>$note]);bk_version($db);bk_q($db,'UPDATE bk_meta SET updated_at=? WHERE id=1',[$now]);
    return bk_public_booking(bk_q($db,'SELECT * FROM bk_bookings WHERE id=?',[$id])->fetch());
}

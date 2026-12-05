<?php
declare(strict_types=1);
require_once __DIR__.'/quote-promotions-lib.php';

const BK_OPENING_EVENT = 'opening-event';

function bk_early3_default(): array {
    return ['label'=>'GĐ3 - iPhone Duo', 'amount'=>65000000, 'enabled'=>true,
            'start'=>'2026-10-01', 'end'=>'2026-10-08'];
}

function bk_early3_validate(mixed $value): array {
    if (!is_array($value) || !is_bool($value['enabled'] ?? null) || !is_int($value['amount'] ?? null)
        || $value['amount'] <= 0 || $value['amount'] > 9007199254740991) {
        throw new DomainException('Mức giảm GĐ3 phải là số nguyên dương bằng đồng.');
    }
    [$start, $end] = bk_program_dates($value);
    if (!$start || !$end) throw new DomainException('Nhập đủ ngày booking bắt đầu và kết thúc của GĐ3.');
    return ['label'=>bk_quote_label($value['label'] ?? null), 'amount'=>$value['amount'],
            'enabled'=>$value['enabled'], 'start'=>$start, 'end'=>$end];
}

function bk_program_state(array $meta): array {
    if (isset($meta['quote_programs'])) return $meta['quote_programs'] + ['early3'=>bk_early3_default()];
    $event = bk_quote_state($meta);
    return [
        'revision'=>$event['revision'], 'updated_at'=>$event['updated_at'], 'updated_by'=>$event['updated_by'],
        'early3'=>bk_early3_default(),
        'programs'=>[[
            'id'=>BK_OPENING_EVENT, 'title'=>$event['title'], 'enabled'=>true,
            'start'=>'', 'end'=>'', 'rules'=>$event['rules'],
        ]],
    ];
}

function bk_program_public(array $state, ?DateTimeImmutable $now = null): array {
    $programs = [];
    $legacy = ['revision'=>$state['revision'], 'title'=>bk_quote_defaults()['title'], 'offers'=>[]];
    $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);
    $today = $now->format('Y-m-d');
    foreach ($state['programs'] as $program) {
        if ($program['id'] === BK_OPENING_EVENT) $legacy['title'] = $program['title'];
        if (!$program['enabled'] || ($program['start'] && $today < $program['start'])
            || ($program['end'] && $today > $program['end'])) continue;
        $public = bk_quote_public($program + ['revision'=>$state['revision']], $now);
        if ($program['id'] === BK_OPENING_EVENT) $legacy = $public;
        if ($public['offers']) {
            $programs[] = ['id'=>$program['id'], 'title'=>$public['title'], 'offers'=>$public['offers']];
        }
    }
    // GĐ3 eligibility follows the customer's booking period, not today's quote date.
    return $legacy + ['programs'=>$programs, 'early3'=>$state['early3']['enabled'] ? $state['early3'] : null];
}

function bk_program_dates(array $item): array {
    $start = bk_quote_date($item['start'] ?? null);
    $end = bk_quote_date($item['end'] ?? null);
    if ($start && $end && $start > $end) throw new DomainException('Ngày kết thúc phải từ ngày bắt đầu trở đi.');
    return [$start, $end];
}

function bk_program_rule(array $rule, string $id, bool $tiered): array {
    $kind = $rule['kind'] ?? null;
    $value = $rule['value'] ?? null;
    if (($rule['id'] ?? null) !== $id || !is_bool($rule['enabled'] ?? null)
        || !in_array($kind, ['vnd','percent'], true) || !is_int($value) || $value <= 0
        || $value > ($kind === 'percent' ? 9999 : 9007199254740991)) {
        throw new DomainException('Kiểm tra mức giảm. Số tiền là số nguyên dương, tỷ lệ từ 0,01% đến 99,99%.');
    }
    [$start, $end] = bk_program_dates($rule);
    return [
        'id'=>$id, 'label'=>$tiered ? bk_quote_label($rule['label'] ?? null) : 'Mức áp dụng',
        'kind'=>$kind, 'value'=>$value, 'enabled'=>$tiered ? $rule['enabled'] : true,
        'start'=>$tiered ? $start : '', 'end'=>$tiered ? $end : '',
    ];
}

function bk_program_apply(object $db, array $input, string $actor): array {
    $meta = bk_quote_meta($db);
    $current = bk_program_state($meta);
    if (($input['revision'] ?? null) !== $current['revision']) {
        throw new DomainException('Ưu đãi đã được cập nhật ở phiên khác. Tải lại để xem bản mới.');
    }
    $items = $input['programs'] ?? null;
    if (array_key_exists('remove_ids', $input) && $input['remove_ids'] !== []) {
        throw new DomainException('Ưu đãi đã lưu chỉ có thể bật hoặc tắt. Tải lại trang để dùng giao diện mới.');
    }
    $existing = $current['programs'];
    if (!is_array($items) || !array_is_list($items) || count($items) < count($existing)
        || count($items) > 24) {
        throw new DomainException('Danh sách chương trình không hợp lệ. Có thể cấu hình tối đa 24 chương trình.');
    }
    $ids = [];
    $next = [];
    foreach ($items as $index => $item) {
        $id = is_array($item) ? ($item['id'] ?? null) : null;
        $prior = $existing[$index] ?? null;
        if (!is_string($id) || isset($ids[$id]) || !is_bool($item['enabled'] ?? null)
            || ($prior ? $id !== $prior['id'] : !preg_match('/^p-[a-f0-9]{32}$/D', $id))) {
            throw new DomainException('Chương trình hoặc trạng thái không hợp lệ.');
        }
        $ids[$id] = true;
        [$start,$end] = bk_program_dates($item);
        $tiered = $id === BK_OPENING_EVENT;
        $expected = $tiered ? array_column($prior['rules'], 'id') : ['discount'];
        $rules = $item['rules'] ?? null;
        if (!is_array($rules) || !array_is_list($rules) || count($rules) !== count($expected)) {
            throw new DomainException('Số mức giảm của chương trình không hợp lệ.');
        }
        $validated = [];
        foreach ($expected as $i => $ruleId) {
            if (!is_array($rules[$i])) throw new DomainException('Mức giảm không hợp lệ.');
            $validated[] = bk_program_rule($rules[$i], $ruleId, $tiered);
        }
        $next[] = ['id'=>$id, 'title'=>bk_quote_label($item['title'] ?? null), 'enabled'=>$item['enabled'],
                   'start'=>$start, 'end'=>$end, 'rules'=>$validated];
    }
    $early3 = array_key_exists('early3', $input) ? bk_early3_validate($input['early3']) : $current['early3'];
    if ($current['programs'] === $next && $current['early3'] === $early3) return $current;
    $state = ['revision'=>$current['revision']+1, 'updated_at'=>time(), 'updated_by'=>$actor,
              'programs'=>$next, 'early3'=>$early3];
    $meta['quote_programs'] = $state;
    bk_q($db, 'UPDATE bk_meta SET seed_json=? WHERE id=1', [bk_json($meta)]);
    bk_event($db, '', 'quote_event_updated', $actor, ['before'=>$current, 'after'=>$state]);
    return $state;
}

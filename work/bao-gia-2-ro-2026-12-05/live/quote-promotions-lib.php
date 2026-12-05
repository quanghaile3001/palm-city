<?php
declare(strict_types=1);

function bk_quote_defaults(): array {
    return [
        'revision' => 0,
        'title' => 'Ưu đãi Sự kiện mở đặc quyền',
        'rules' => [
            bk_quote_rule('2pn', '2PN', 'vnd', 368000000),
            bk_quote_rule('2pn-special-3pn', '2PN đặc biệt & 3PN', 'vnd', 468000000),
            bk_quote_rule('3pn-special', '3PN đặc biệt', 'vnd', 68000000),
            bk_quote_rule('shoplots', 'Shoplots', 'percent', 250),
        ],
        'updated_at' => null,
        'updated_by' => null,
    ];
}

function bk_quote_rule(string $id, string $label, string $kind, int $value): array {
    return ['id'=>$id, 'label'=>$label, 'kind'=>$kind, 'value'=>$value,
            'enabled'=>true, 'start'=>'', 'end'=>''];
}

function bk_quote_meta(object $db): array {
    return json_decode($db->query('SELECT seed_json FROM bk_meta WHERE id=1')->fetchColumn(), true, 32, JSON_THROW_ON_ERROR);
}

function bk_quote_state(array $meta): array {
    return $meta['quote_event'] ?? bk_quote_defaults();
}

function bk_quote_public(array $state, ?DateTimeImmutable $now = null): array {
    $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $today = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz)->format('Y-m-d');
    $offers = [];
    foreach ($state['rules'] as $rule) {
        if (!$rule['enabled'] || ($rule['start'] && $today < $rule['start'])
            || ($rule['end'] && $today > $rule['end'])) {
            continue;
        }
        $percent = $rule['kind'] === 'percent';
        $offers[] = ['id'=>$rule['id'], 'label'=>$rule['label'],
                     'amount'=>$percent ? null : $rule['value'],
                     'rate'=>$percent ? $rule['value'] / 10000 : null];
    }
    return ['revision'=>$state['revision'], 'title'=>$state['title'], 'offers'=>$offers];
}

function bk_quote_label(mixed $input): string {
    $text = is_string($input) ? trim($input) : '';
    if (!preg_match('/^[^\x00-\x1F<>]{1,100}$/uD', $text)) {
        throw new DomainException('Tên ưu đãi và loại căn cần từ 1 đến 100 ký tự, không chứa thẻ HTML.');
    }
    return $text;
}

function bk_quote_date(mixed $date): string {
    if ($date === '') return '';
    if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m)
        || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        throw new DomainException('Ngày hiệu lực không hợp lệ.');
    }
    return $date;
}

function bk_quote_apply(object $db, array $input, string $actor): array {
    $meta = bk_quote_meta($db);
    $current = bk_quote_state($meta);
    if (($input['revision'] ?? null) !== $current['revision']) {
        throw new DomainException('Ưu đãi đã được cập nhật ở phiên khác. Tải lại để lấy bản mới.');
    }
    $title = bk_quote_label($input['title'] ?? null);
    $rules = $input['rules'] ?? null;
    if (!is_array($rules) || !array_is_list($rules) || count($rules) !== count($current['rules'])) {
        throw new DomainException('Cần gửi đủ bốn mức ưu đãi.');
    }
    $next = [];
    foreach ($current['rules'] as $index => $old) {
        $rule = $rules[$index];
        if (!is_array($rule) || ($rule['id'] ?? null) !== $old['id'] || !is_bool($rule['enabled'] ?? null)) {
            throw new DomainException('Loại căn hoặc trạng thái ưu đãi không hợp lệ.');
        }
        $kind = $rule['kind'] ?? null;
        $value = $rule['value'] ?? null;
        if (!in_array($kind, ['vnd','percent'], true) || !is_int($value) || $value <= 0
            || $value > ($kind === 'percent' ? 9999 : 9007199254740991)) {
            throw new DomainException('Nhập mức giảm dương. Tỷ lệ tối đa 99,99% và có tối đa hai số thập phân.');
        }
        $start = bk_quote_date($rule['start'] ?? null);
        $end = bk_quote_date($rule['end'] ?? null);
        if ($start && $end && $start > $end) throw new DomainException('Ngày kết thúc phải từ ngày bắt đầu trở đi.');
        $next[] = ['id'=>$old['id'], 'label'=>bk_quote_label($rule['label'] ?? null),
                   'kind'=>$kind, 'value'=>$value, 'enabled'=>$rule['enabled'], 'start'=>$start, 'end'=>$end];
    }
    if ($current['title'] === $title && $current['rules'] === $next) return $current;
    $state = ['revision'=>$current['revision'] + 1, 'title'=>$title, 'rules'=>$next,
              'updated_at'=>time(), 'updated_by'=>$actor];
    $meta['quote_event'] = $state;
    bk_q($db, 'UPDATE bk_meta SET seed_json=? WHERE id=1', [bk_json($meta)]);
    bk_event($db, '', 'quote_event_updated', $actor, ['before'=>$current, 'after'=>$state]);
    return $state;
}

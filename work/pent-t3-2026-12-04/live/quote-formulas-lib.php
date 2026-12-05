<?php
declare(strict_types=1);

function bk_formula_fields(): array {
    return [
        'base'=>['Giá cơ sở tính chiết khấu %', 'gia_niem_yet - giam_iphone', ['gia_niem_yet', 'giam_iphone']],
        'net'=>['Giá thuần sau ưu đãi', 'gia_niem_yet - tong_uu_dai', ['gia_niem_yet', 'giam_iphone', 'gia_co_so', 'tong_uu_dai']],
        'vat'=>['Thuế VAT', 'gia_thuan * ty_le_vat', ['gia_niem_yet', 'giam_iphone', 'gia_co_so', 'tong_uu_dai', 'gia_thuan', 'ty_le_vat']],
        'maintenance'=>['Phí bảo trì', 'gia_thuan * ty_le_bao_tri', ['gia_niem_yet', 'giam_iphone', 'gia_co_so', 'tong_uu_dai', 'gia_thuan', 'tien_vat', 'ty_le_bao_tri']],
    ];
}

// Compile arithmetic only into a bounded postfix list shared with the quote renderer.
function bk_formula_compile(string $expression, array $variables): array {
    if (!preg_match('/^\s*=?\s*(.+)$/D', $expression, $start)) throw new DomainException('Nhập công thức.');
    $source = trim($start[1]);
    preg_match_all('/\d+(?:[.,]\d+)?%?|[a-z_][a-z_0-9]*|[+*\/()\-]|\S/', $source, $matches);
    $tokens = $matches[0];
    $priority = ['+'=>1, '-'=>1, '*'=>2, '/'=>2, 'neg'=>3];
    $out = [];
    $operators = [];
    $operand = true;
    foreach ($tokens as $token) {
        if ($operand) {
            if ($token === '(' || $token === '-') {
                $operators[] = $token === '-' ? 'neg' : '(';
                continue;
            }
            if (in_array($token, $variables, true)) $out[] = $token;
            elseif (preg_match('/^\d+(?:[.,]\d+)?%?$/D', $token)) {
                $number = (float)str_replace(',', '.', $token);
                if ($number > 9007199254740991) throw new DomainException('Số trong công thức quá lớn.');
                $out[] = str_ends_with($token, '%') ? $number / 100 : $number;
            } else throw new DomainException('Kiểm tra biến hoặc phép tính: '.$token);
            $operand = false;
        } elseif ($token === ')') {
            while ($operators && end($operators) !== '(') $out[] = array_pop($operators);
            if (!$operators) throw new DomainException('Dấu ngoặc chưa khớp.');
            array_pop($operators);
        } elseif (isset($priority[$token]) && $token !== 'neg') {
            while ($operators && ($priority[end($operators)] ?? 0) >= $priority[$token]) $out[] = array_pop($operators);
            $operators[] = $token;
            $operand = true;
        } else throw new DomainException('Thiếu phép tính hoặc có ký tự không hợp lệ: '.$token);
    }
    if ($operand) throw new DomainException('Công thức chưa hoàn chỉnh.');
    foreach (array_reverse($operators) as $operator) {
        if ($operator === '(') throw new DomainException('Dấu ngoặc chưa khớp.');
        $out[] = $operator;
    }
    return $out;
}

function bk_formula_evaluate(array $tokens, array $values): float {
    $stack = [];
    foreach ($tokens as $token) {
        if (is_numeric($token)) $stack[] = (float)$token;
        elseif (array_key_exists($token, $values)) $stack[] = $values[$token];
        elseif ($token === 'neg') $stack[] = -array_pop($stack);
        else {
            $right = array_pop($stack);
            $left = array_pop($stack);
            $stack[] = match ($token) {
                '+'=>$left + $right, '-'=>$left - $right, '*'=>$left * $right,
                '/'=>$right == 0 ? throw new DomainException('Công thức chia cho 0.') : $left / $right,
            };
        }
        if (!is_finite(end($stack))) throw new DomainException('Kết quả công thức vượt giới hạn.');
    }
    return $stack[0];
}

function bk_formula_state(array $meta): array {
    return $meta['quote_formulas'] ?? [
        'revision'=>0, 'updated_at'=>0, 'updated_by'=>'',
        'expressions'=>array_map(static fn(array $field) => $field[1], bk_formula_fields()),
        'compiled'=>[],
    ];
}

function bk_formula_preview(array $compiled, array $sample, array $rates): array {
    foreach (['price', 'iphone', 'fixed', 'rate'] as $key) {
        if (!is_int($sample[$key] ?? null) || $sample[$key] < 0 || $sample[$key] > 9007199254740991) {
            throw new DomainException('Kiểm tra giá và ưu đãi dùng để tính thử.');
        }
    }
    if ($sample['price'] <= $sample['iphone'] || $sample['rate'] >= 10000) {
        throw new DomainException('Giá phải lớn hơn mức giảm iPhone. Tỷ lệ thử phải dưới 100%.');
    }
    $values = ['gia_niem_yet'=>$sample['price'], 'giam_iphone'=>$sample['iphone'],
               'ty_le_vat'=>$rates['vat'], 'ty_le_bao_tri'=>$rates['maintenance']];
    $base = bk_formula_evaluate($compiled['base'], $values);
    $discount = $sample['iphone'] + $sample['fixed'] + $base * ($sample['rate'] / 10000);
    $values += ['gia_co_so'=>$base, 'tong_uu_dai'=>$discount];
    $net = bk_formula_evaluate($compiled['net'], $values);
    if ($base < 0 || $base > 9007199254740991 || $discount >= $sample['price'] || $net <= 0 || $net > $sample['price']) {
        throw new DomainException('Kiểm tra giá cơ sở và giá thuần. Giá thuần phải lớn hơn 0 và tối đa bằng giá niêm yết.');
    }
    $values['gia_thuan'] = $net;
    $vat = bk_formula_evaluate($compiled['vat'], $values);
    $values['tien_vat'] = $vat;
    $maintenance = bk_formula_evaluate($compiled['maintenance'], $values);
    $gross = $net + $vat;
    $total = $gross + $maintenance;
    if ($vat < 0 || $maintenance < 0 || $total > 9007199254740991) {
        throw new DomainException('VAT và phí bảo trì phải từ 0 trở lên. Tổng giá trị phải trong giới hạn.');
    }
    return compact('base', 'discount', 'net', 'vat', 'maintenance', 'gross', 'total');
}

function bk_formula_process(object $db, array $input, string $actor, bool $apply): array {
    $fields = bk_formula_fields();
    $submitted = $input['expressions'] ?? null;
    $sample = $input['sample'] ?? null;
    if (!is_array($submitted) || !is_array($sample)) throw new DomainException('Thiếu công thức hoặc dữ liệu tính thử.');
    $expressions = $compiled = [];
    foreach ($fields as $key => [$label, , $variables]) {
        $expression = $submitted[$key] ?? null;
        if (!is_string($expression) || strlen($expression) > 256) throw new DomainException($label.': Công thức tối đa 256 ký tự.');
        $expressions[$key] = trim($expression);
        try {
            $compiled[$key] = bk_formula_compile($expressions[$key], $variables);
        } catch (DomainException $error) {
            throw new DomainException($label.': '.$error->getMessage());
        }
    }
    $rates = json_decode(file_get_contents(__DIR__.'/quote-policy-r12.json'), true, 32, JSON_THROW_ON_ERROR);
    $preview = bk_formula_preview($compiled, $sample, $rates);
    if (!$apply) return ['preview'=>$preview];

    $meta = bk_quote_meta($db);
    $current = bk_formula_state($meta);
    if (($input['revision'] ?? null) !== $current['revision']) {
        throw new DomainException('Công thức đã được cập nhật ở phiên khác. Tải lại trang để xem phiên bản mới.');
    }
    // Check both eligible and non-eligible cases before loading this revision on public quotes.
    foreach ([['price'=>8000000000, 'iphone'=>0, 'fixed'=>0, 'rate'=>0],
              ['price'=>10000000000, 'iphone'=>65000000, 'fixed'=>368000000, 'rate'=>1200]] as $check) {
        bk_formula_preview($compiled, $check, $rates);
    }
    if ($expressions === $current['expressions']) return ['state'=>$current, 'preview'=>$preview];
    $defaults = array_map(static fn(array $field) => $field[1], $fields);
    $next = ['revision'=>$current['revision'] + 1, 'updated_at'=>time(), 'updated_by'=>$actor,
             'expressions'=>$expressions, 'compiled'=>array_filter($compiled,
                 static fn(string $key) => $expressions[$key] !== $defaults[$key], ARRAY_FILTER_USE_KEY)];
    $meta['quote_formulas'] = $next;
    bk_q($db, 'UPDATE bk_meta SET seed_json=? WHERE id=1', [bk_json($meta)]);
    bk_event($db, '', 'quote_formulas_updated', $actor, ['before'=>$current, 'after'=>$next]);
    return ['state'=>$next, 'preview'=>$preview];
}

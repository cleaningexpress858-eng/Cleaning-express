<?php
// Formadan gələn dəyərlərin yoxlanması. Səhv olanda istifadəçiyə göstərilən mesajla RuntimeException atır.
declare(strict_types=1);

function clean_field(array $field, $value)
{
    [$label, $type, $options] = $field;
    if ($type === 'rows') {
        return clean_rows($field, $value);
    }
    $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
    if ($value === '') {
        if (!empty($options['required'])) {
            throw new RuntimeException("“{$label}” sahəsini doldurun.");
        }
        return $type === 'lines' ? [] : '';
    }
    if (!mb_check_encoding($value, 'UTF-8')) {
        throw new RuntimeException("“{$label}” sahəsində oxunmayan simvol var.");
    }
    $max = $options['max'] ?? ['textarea' => 1000, 'lines' => 3000, 'html' => 200000, 'icon' => 16, 'url' => 500][$type] ?? 120;
    if (mb_strlen($value) > $max) {
        throw new RuntimeException("“{$label}” çox uzundur: ən çoxu $max simvol ola bilər.");
    }

    switch ($type) {
        case 'textarea':
            return $value;
        case 'lines':
            return array_values(array_filter(array_map('trim', explode("\n", $value)), 'strlen'));
        case 'select':
            if (!isset($options['options'][$value])) {
                throw new RuntimeException("“{$label}” üçün siyahıdan seçin.");
            }
            return $value;
        case 'number':
            $number = str_replace(',', '.', $value);
            if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $number)) {
                throw new RuntimeException("“{$label}” üçün düzgün qiymət yazın. Məs: 40 və ya 2,5");
            }
            return $number + 0;
        case 'hours':
            if (!preg_match('/^\d{1,2}$/', $value) || $value < 1 || $value > 24) {
                throw new RuntimeException("“{$label}” 1 ilə 24 arasında tam rəqəm olmalıdır.");
            }
            return (int) $value;
        case 'phone':
            if (!preg_match('/^[+\d][\d\s()-]{6,24}$/', $value)) {
                throw new RuntimeException("“{$label}” düzgün deyil. Məs: 055 626 00 28");
            }
            return $value;
        case 'whatsapp':
            $digits = preg_replace(['/\D/', '/^00/', '/^0/'], ['', '', '994'], $value);
            if (!preg_match('/^\d{10,15}$/', $digits)) {
                throw new RuntimeException("“{$label}” düzgün deyil. Məs: 055 626 00 28");
            }
            return $digits;
        case 'url':
            $url = preg_match('#^https?://#i', $value) ? $value : "https://$value";
            if (!filter_var($url, FILTER_VALIDATE_URL) || !strpos((string) parse_url($url, PHP_URL_HOST), '.')) {
                throw new RuntimeException("“{$label}” düzgün deyil. Səhifənin linkini tam yapışdırın.");
            }
            return $url;
        case 'youtube':
            if (!preg_match('#^(?:.*(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/))?([\w-]{11})(?![\w-])#', $value, $match)) {
                throw new RuntimeException('YouTube linki düzgün deyil. Videonun linkini tam yapışdırın.');
            }
            return $match[1];
        case 'date':
            $date = DateTime::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                throw new RuntimeException("“{$label}” düzgün deyil.");
            }
            return $value;
        case 'html':
            $html = clean_html($value);
            if ($html === '') {
                throw new RuntimeException("“{$label}” sahəsini doldurun.");
            }
            return $html;
    }
    return preg_replace('/\s+/u', ' ', $value);
}

function clean_rows(array $field, $rows): array
{
    [$label, , $options] = $field;
    $clean = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
        $item = [];
        foreach ($options['fields'] as $name => $column) {
            $item[$name] = clean_field($column, $row[$name] ?? '');
        }
        $clean[] = $item;
    }
    if (!$clean || count($clean) > 50) {
        throw new RuntimeException("“{$label}”: ən azı bir, ən çoxu 50 sətir olmalıdır.");
    }
    $unique = $options['unique'] ?? null;
    if ($unique && count(array_unique(array_column($clean, $unique))) < count($clean)) {
        throw new RuntimeException("“{$label}”: eyni sətir iki dəfə yazılıb.");
    }
    return $clean;
}

const HTML_TAGS = [
    'p' => 'p', 'h1' => 'h2', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3',
    'ul' => 'ul', 'ol' => 'ol', 'li' => 'li', 'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'a' => 'a',
];
const HTML_BLOCKS = ['p', 'h2', 'h3', 'ul', 'ol'];
const HTML_DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'title', 'textarea', 'select', 'button'];

// Məqalənin mətnində yalnız sadə təqlər qalır: başqa hər şey (skript, atribut, stil) atılır.
function clean_html(string $html): string
{
    $document = new DOMDocument();
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET);
    libxml_clear_errors();
    $body = $document->getElementsByTagName('body')->item(0);
    return $body ? clean_blocks($body) : '';
}

// Blok səviyyəsi: bloklardan kənarda qalan mətn abzasa yığılır.
function clean_blocks(DOMNode $parent): string
{
    $out = '';
    $inline = '';
    $flush = function () use (&$out, &$inline): void {
        if (trim(strip_tags($inline), " \n\t\u{a0}") !== '') {
            $out .= '<p>' . trim($inline) . "</p>\n";
        }
        $inline = '';
    };
    foreach ($parent->childNodes as $node) {
        $name = strtolower($node->nodeName);
        $tag = HTML_TAGS[$name] ?? null;
        if (in_array($tag, HTML_BLOCKS, true)) {
            $flush();
            $content = $tag === 'ul' || $tag === 'ol' ? clean_items($node) : trim(clean_inline($node));
            if (trim(strip_tags($content), " \n\t\u{a0}") !== '') {
                $out .= "<$tag>$content</$tag>\n";
            }
        } elseif ($tag === null && $node instanceof DOMElement && $name !== 'br' && has_block($node)) {
            $flush();
            $out .= clean_blocks($node);
        } elseif ($name === 'div') {
            $flush();
            $inline = clean_inline($node);
            $flush();
        } else {
            $inline .= clean_node($node);
        }
    }
    $flush();
    return $out;
}

function has_block(DOMElement $element): bool
{
    foreach ($element->getElementsByTagName('*') as $child) {
        $name = strtolower($child->nodeName);
        if ($name === 'div' || in_array(HTML_TAGS[$name] ?? null, HTML_BLOCKS, true)) {
            return !in_array(strtolower($element->nodeName), HTML_DROPPED, true);
        }
    }
    return false;
}

function clean_items(DOMNode $list): string
{
    $out = '';
    foreach ($list->childNodes as $node) {
        $content = trim(clean_node($node));
        if (strtolower($node->nodeName) === 'li' && $content !== '<li></li>') {
            $out .= $content;
        }
    }
    return $out;
}

function clean_inline(DOMNode $parent): string
{
    $out = '';
    foreach ($parent->childNodes as $node) {
        $out .= clean_node($node);
    }
    return $out;
}

function clean_node(DOMNode $node): string
{
    if ($node instanceof DOMText) {
        return htmlspecialchars($node->data, ENT_NOQUOTES, 'UTF-8');
    }
    $name = strtolower($node->nodeName);
    if (!$node instanceof DOMElement || in_array($name, HTML_DROPPED, true)) {
        return '';
    }
    if ($name === 'br') {
        return '<br/>';
    }
    $content = clean_inline($node);
    $tag = HTML_TAGS[$name] ?? null;
    if ($tag === 'a') {
        $href = trim($node->getAttribute('href'));
        return preg_match('#^(https?://|mailto:|tel:|/(?![/\\\\]))#i', $href) ? '<a href="' . h($href) . '">' . $content . '</a>' : $content;
    }
    return in_array($tag, ['strong', 'em', 'li'], true) ? "<$tag>$content</$tag>" : $content;
}

function slugify(string $text): string
{
    $latin = strtr(mb_strtolower(strtr($text, ['İ' => 'i', 'I' => 'ı']), 'UTF-8'), [
        'ə' => 'e', 'ı' => 'i', 'ö' => 'o', 'ü' => 'u', 'ğ' => 'g', 'ş' => 's', 'ç' => 'c',
    ]);
    $slug = trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', $latin), '-'), 0, 70), '-');
    return $slug === '' ? 'sehife' : $slug;
}

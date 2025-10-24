<?php /** @var array $langs */ /** @var string $cur */ ?>
<ul class="synlang-switcher synlang-no-translate">
<?php
$core = class_exists('Synlang_Lite') ? \Synlang_Lite::instance() : null;
$base = home_url('/', is_ssl() ? 'https' : 'http');
$raw  = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
// compute tail (path without any language prefix)
$tail = ltrim($raw, '/');
if ($core && !empty($core->opts['languages'])) {
    foreach ((array)$core->opts['languages'] as $c) {
        $c = strtolower(trim($c));
        if ($c && (stripos($tail, $c . '/') === 0 || $tail === $c)) {
            $tail = ltrim(substr($tail, strlen($c)), '/');
            break;
        }
    }
}
$def = $core && isset($core->opts['default_lang']) ? strtolower($core->opts['default_lang']) : '';
// meta mapping for prefixes
$meta = function_exists('synlang_lite_enabled_langs') ? (array)synlang_lite_enabled_langs() : [];
foreach ($langs as $code):
    $code = strtolower(trim($code));
    if (!$code) continue;
    $is_default = ($def && $code === $def);
    $prefix = '/';
    if ($is_default) {
        $prefix = '/'; // default has no lang prefix
    } else {
        if (!empty($meta[$code]['prefix'])) {
            // e.g. '/fr/' from mapping
            $prefix = rtrim($meta[$code]['prefix'], '/') . '/';
        } else {
            $prefix = '/' . $code . '/';
        }
    }
    $href = rtrim($base, '/') . $prefix;
    if ($tail !== '' && $tail !== '/') $href .= ltrim($tail, '/');
    $href = trailingslashit($href);

    // label
    $label = strtoupper($code);
    if (!empty($meta[$code]['native'])) $label = $meta[$code]['native'];
    elseif (!empty($meta[$code]['name'])) $label = $meta[$code]['name'];

    $active = (strtolower($code) === strtolower($cur));
    ?>
    <li<?php echo $active ? ' class="active"' : ''; ?>>
        <a <?php echo $active ? 'aria-current="true"' : ''; ?> href="<?php echo esc_url($href); ?>" data-synurl="<?php echo esc_url($href); ?>"><?php echo esc_html($label); ?></a>
    </li>
<?php endforeach; ?>
</ul>

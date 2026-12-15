<?php
/**
 * Smoke test for the Jevix core (modx-pro/jevix, restored for modx-pro/modx-jevix#6).
 *
 * Restored from core/components/jevix/model/jevix/jevix.test.php
 * (removed in 19b18b9 when the core became a composer dependency):
 * same configuration, same input text, expectations taken from the
 * commented expected output in that file, turned into assertions.
 *
 * Usage: php tests/jevix.smoke.php   (exit code 0 = pass, 1 = fail)
 */

error_reporting(-1);
ini_set('display_errors', '1');

require dirname(__DIR__) . '/src/Jevix.php';

$jevix = new Jevix();

// 1. Allowed tags (everything not listed is forbidden)
$jevix->cfgAllowTags(['a', 'img', 'i', 'b', 'u', 'em', 'strong', 'nobr', 'li', 'ol', 'ul', 'sup', 'abbr', 'pre', 'acronym', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'adabracut', 'br', 'code', 'video']);

// 2. Short tags (no closing tag)
$jevix->cfgSetTagShort(['br', 'img']);

// 3. Preformatted tags (content becomes HTML entities)
$jevix->cfgSetTagPreformatted(['pre']);

// 4. Tags cut together with their content
$jevix->cfgSetTagCutWithContent(['script', 'object', 'iframe', 'style']);

// 5. Allowed tag params
$jevix->cfgAllowTagParams('a', ['title', 'href']);
$jevix->cfgAllowTagParams('img', ['src', 'alt' => '#text', 'title', 'align' => ['right', 'left', 'center'], 'width' => '#int', 'height' => '#int', 'hspace' => '#int', 'vspace' => '#int']);

// 6. Required tag params
$jevix->cfgSetTagParamsRequired('img', 'src');
$jevix->cfgSetTagParamsRequired('a', 'href');

// 8. Auto-added attributes
$jevix->cfgSetTagParamDefault('a', 'rel', null, true);
$jevix->cfgSetTagParamDefault('img', 'width', '300px');
$jevix->cfgSetTagParamDefault('img', 'height', '300px');

// 9. Auto-replace
$jevix->cfgSetAutoReplace(['+/-', '(c)', '(r)'], ['±', '©', '®']);

// 10-12. Modes
$jevix->cfgSetXHTMLMode(true);
$jevix->cfgSetAutoBrMode(true);
$jevix->cfgSetAutoLinkMode(true);

// 13. No typography inside <code>
$jevix->cfgSetTagNoTypography('code');

// 14. Tag callback
$jevix->cfgSetTagCallback('h6', 'test_callback');
function test_callback($content)
{
    return mb_strtoupper($content, 'UTF-8');
}

// 15. YouTube <video> -> <iframe> auto-replace by regex
$jevix->cfgSetAutoPregReplace(
    [
        '/<video>http:\/\/(?:www\.|)youtube\.com\/watch\?v=([a-zA-Z0-9_\-]+)(&.+)?<\/video>/Ui',
        '/<video>http:\/\/(?:www\.|)youtu\.be\/([a-zA-Z0-9_\-]+)(&.+)?<\/video>/Ui',
    ],
    [
        '<iframe width="700" height="394" src="http://www.youtube.com/embed/$1" frameborder="0" allowfullscreen></iframe>',
        '<iframe width="700" height="394" src="http://www.youtube.com/embed/$1" frameborder="0" allowfullscreen></iframe>',
    ]
);

$text = 'Обработка "кавычек" и "вложенных "друг в друга" кавычек".
Расстановка пробелов после запятых,двоеточия,знаков вопроса , и восклицания !Круто?
А после точек - нет.....Зато,парсер понимает тире,отличает его от-дефиса и знает про многоточие!!!!!
Не больше 3-х восклицательных знаков подряд (c).
В этих случаях лишние пробелы не появятся: 2,35%,смайлики ;-? или :-> (да, html теги фильтровать мы умеем)
- диалог +/-5<br>
- првет,лишние br нам не страшны
- автозамена ссылок с http:// и www: www.habrahabr.ru, http://google.com

BEGIN XSS test <img src=hhh="onclick="alert(document.cookie)> END XSS test

переходим к <тегам>
<a>список требуемых</a>
список <b>разрешённых</b> и <notag>запрещённых тегов</notag>, их параметров и другие настройки можно задать в <a href="#" rel="123">конфигурации</a>
защита от XSS <script>alert("XSS")</script>
<code>в теге "code" (c) ничего не - типогрфируем</code>
<pre>в теге "pre"
<b>всё</b> преобразуем в HTML сущности. Оставляем пробелы      и переносы строк</pre>
<ol><li>Этот список</li><li>&nbsp;думаю станет</li><li>&nbsp;просто текстом.</li></ol>
<ul><li>А этот список</li><li>должен</li><li>отобразится нормально.</li></ul>
<img src="www.jpg" width="javascript:alert(1)" height="13" title="у этой картинки ширина будет 300px" onload="alert(1)" hspace="50%"/>
<h6>Этот текст должен обработаться callback-функцией</h6>
(c)2008 ur001(r)
<pre><pre>Проверка вложенных преформатированных тегов</pre></pre>
Знаки препинания на конце автоматических url: http://jevix.ru!
Вставка видео <video>http://www.youtube.com/watch?v=iDkrSD8fOBo</video> через автозамену регулярками

Проверка прохождения url
<img src="yandex.st/morda-logo/i/logo.svg" />
<img src="//yandex.st/morda-logo/i/logo.svg" />
<img src="http://yandex.st/morda-logo/i/logo.svg" />
<img src="https://yandex.st/morda-logo/i/logo.svg" />
<a href="path/">Относительная ссылка</a>
<a href="../path">Относительная ссылка наверх</a>
<a href="/path/">Относительная ссылка от корня</a>
<a href="//yandex.st/morda-logo/i/logo.svg">Ссылка ipv6</a>
<a href="yandex.st">Ссылка без указания протокола</a>
<a href="mailto:mail@yandex.ru">Почта с указанием mailto</a>
<a href="mail@yandex.ru">Почта без указания mailto</a>

<a href="ur001.ru">а ещё парсер сам закрывает теги
';

$errors = null;
$res = $jevix->parse($text, $errors);

$failures = 0;
$check = function ($label, $needle, $haystack) use (&$failures) {
    if (strpos($haystack, $needle) === false) {
        $failures++;
        echo "FAIL: {$label}\n  expected to contain: {$needle}\n";
    } else {
        echo "OK: {$label}\n";
    }
};
$checkAbsent = function ($label, $needle, $haystack) use (&$failures) {
    if (strpos($haystack, $needle) !== false) {
        $failures++;
        echo "FAIL: {$label}\n  expected to NOT contain: {$needle}\n";
    } else {
        echo "OK: {$label}\n";
    }
};

// Typography
$check('quotes', 'Обработка «кавычек» и «вложенных „друг в друга“ кавычек».', $res);
$check('exclamations capped + (c) replaced', 'Не больше 3-х восклицательных знаков подряд ©.', $res);
$check('dash', 'понимает тире, отличает его от-дефиса', $res);
$check('auto-replace +/-', 'диалог ±5', $res);

// Auto-links and punctuation at the end (1.2.3 fix)
$check('www autolink', '<a href="http://www.habrahabr.ru">www.habrahabr.ru</a>', $res);
$check('http autolink', '<a href="http://google.com">google.com</a>', $res);
$check('punctuation outside autolink', '<a href="http://jevix.ru">jevix.ru</a>!', $res);

// XSS
$checkAbsent('script cut with content', '<script>alert("XSS")</script>', $res);
$checkAbsent('onclick handler dropped', 'onclick="alert(document.cookie)"', $res);
$check('img XSS attrs dropped, defaults applied',
    '<img src="www.jpg" height="13" title="у этой картинки ширина будет 300px" width="300px"/>', $res);
$checkAbsent('javascript: in width dropped', 'width="javascript:alert(1)"', $res);

// Tags and callbacks
$check('forbidden tag stripped, content kept', 'запрещённых тегов', $res);
$checkAbsent('notag stripped', '<notag>', $res);
$check('a without required href stripped', 'список требуемых', $res);
$check('preformatted escapes inner tags', '&lt;b&gt;всё&lt;/b&gt;', $res);
$check('h6 callback uppercases', '<h6>ЭТОТ ТЕКСТ ДОЛЖЕН ОБРАБОТАТЬСЯ CALLBACK-ФУНКЦИЕЙ</h6>', $res);

// AutoPregReplace: YouTube video -> iframe
$check('youtube embed',
    '<iframe width="700" height="394" src="http://www.youtube.com/embed/iDkrSD8fOBo" frameborder="0" allowfullscreen></iframe>', $res);

// URL checks (incl. relative links without leading dot or slash, 1.2.4)
$check('img domain without protocol gets http://', '<img src="http://yandex.st/morda-logo/i/logo.svg"', $res);
$check('img protocol-relative kept', '<img src="//yandex.st/morda-logo/i/logo.svg"', $res);
$check('relative link path/', '<a href="path/">Относительная ссылка</a>', $res);
$check('relative link ../path', '<a href="../path">Относительная ссылка наверх</a>', $res);
$check('root-relative link /path/', '<a href="/path/">Относительная ссылка от корня</a>', $res);
$check('protocol-relative link kept', '<a href="//yandex.st/morda-logo/i/logo.svg">Ссылка ipv6</a>', $res);
$check('domain without protocol gets http://', '<a href="http://yandex.st">Ссылка без указания протокола</a>', $res);
$check('mailto kept', '<a href="mailto:mail@yandex.ru">Почта с указанием mailto</a>', $res);
$check('bare email gets mailto:', '<a href="mailto:mail@yandex.ru">Почта без указания mailto</a>', $res);

// rel merge for target="_blank" (1.2.6): author tokens preserved except
// opener, noopener/noreferrer enforced
$jevix2 = new Jevix();
$jevix2->cfgAllowTags(['a']);
$jevix2->cfgAllowTagParams('a', ['href', 'target', 'rel']);
$errors2 = null;
$relOut = $jevix2->parse('<a href="http://example.com" target="_blank" rel="opener nofollow">x</a>', $errors2);
$check('target=_blank rel merged', 'rel="nofollow noopener noreferrer"', $relOut);
$checkAbsent('target=_blank opener stripped', 'rel="opener', $relOut);

// Idempotence (1.2.7): repeated processing must not double-encode
// ampersands in text or attribute values.
$idempotentCases = [
    'href amp' => '<a href="http://x.test/?a=1&b=2" title="a & b">l</a>',
    'href quot entity' => '<a href="http://x.test/?a=&quot;x&quot;">l</a>',
    'numeric entity in href' => '<a href="http://x.test/?a=1&#38;b=2">l</a>',
    'text amp' => 'Tom & Jerry',
];
foreach ($idempotentCases as $label => $input) {
    $err1 = null;
    $once = $jevix->parse($input, $err1);
    $err2 = null;
    $twice = $jevix->parse($once, $err2);
    if ($twice === $once) {
        echo "OK: idempotent {$label}\n";
    } else {
        $failures++;
        echo "FAIL: idempotent {$label}\n  once:  {$once}\n  twice: {$twice}\n";
    }
}

// Entity-obfuscated javascript: URLs must be dropped (1.2.8): validation
// runs on the decoded value, browsers decode character references before
// handling the URL, and URL parsers strip tab/CR/LF anywhere in the URL.
$jsEntityCases = [
    'jav&#97;script:alert(1)',
    'javascript&#58;alert(1)',
    'java&Tab;script:alert(1)',
    'java&#9;script:alert(1)',
    'JAV&#65;SCRIPT:alert(1)',
    'JAV&#X41;SCRIPT:alert(1)',
    "java\tscript:alert(1)",
];
foreach ($jsEntityCases as $jsHref) {
    $errJs = null;
    $jsOut = $jevix->parse('<a href="' . $jsHref . '">x</a>', $errJs);
    $checkAbsent('entity-obfuscated javascript: dropped: ' . $jsHref, 'href=', $jsOut);
}
$errMail = null;
$mailOut = $jevix->parse('<a href="mail&#64;yandex.ru">x</a>', $errMail);
$check('entity-encoded email gets mailto:', 'mailto:mail&#64;yandex.ru', $mailOut);
$errDom = null;
$domOut = $jevix->parse('<a href="yandex&#46;st">x</a>', $errDom);
$check('entity-encoded domain gets http://', 'http://yandex&#46;st', $domOut);

// Stray closing tags of short elements must be skipped, not treated as
// closing the parent (1.2.9): <col></col> inside colgroup, </img> in text.
$jevix3 = new Jevix();
$jevix3->cfgAllowTags(['table', 'colgroup', 'col', 'tbody', 'tr', 'td', 'th', 'p', 'img']);
$jevix3->cfgSetTagShort(['col', 'img']);
$jevix3->cfgSetTagChilds('table', ['colgroup', 'tbody'], false, true);
$jevix3->cfgSetTagChilds('colgroup', ['col'], false, true);
$jevix3->cfgSetTagChilds('tbody', ['tr'], false, true);
$jevix3->cfgSetTagChilds('tr', ['td', 'th'], false, true);
$jevix3->cfgAllowTagParams('img', ['src']);
$jevix3->cfgAllowTagParams('td', ['colspan' => '#int']);
$jevix3->cfgAllowTagParams('th', ['scope' => ['row', 'col']]);
$errStray = null;
$strayOut = $jevix3->parse('<table><colgroup><col></col></colgroup><tbody><tr><td>x</td></tr></tbody></table>', $errStray);
$check('stray </col> does not break the table', '<tbody><tr><td>x</td></tr></tbody></table>', $strayOut);
$errImg = null;
$imgOut = $jevix3->parse('<p>a <img src="x.jpg"></img> b</p>', $errImg);
$check('stray </img> skipped inside paragraph', '<p>a <img src="x.jpg"/> b</p>', $imgOut);
$errInt = null;
$intOut = $jevix3->parse('<table><tbody><tr><td colspan="2.5">x</td></tr></tbody></table>', $errInt);
$checkAbsent('non-integer colspan dropped', 'colspan=', $intOut);
$errScope = null;
$scopeOut = $jevix3->parse('<table><tbody><tr><th scope="COL">h</th></tr></tbody></table>', $errScope);
$check('scope allowlist is case-insensitive', 'scope="COL"', $scopeOut);

// Parser errors: invalid img width (javascript:) and hspace (50%)
if (is_array($errors) && count($errors) === 2) {
    echo "OK: exactly 2 parser errors (img width/hspace)\n";
} else {
    $failures++;
    echo 'FAIL: expected exactly 2 parser errors, got ' . (is_array($errors) ? count($errors) : var_export($errors, true)) . "\n";
}

if ($failures > 0) {
    echo "\n{$failures} assertion(s) FAILED\n";
    echo "--- output ---\n{$res}\n";
    exit(1);
}

echo "\nAll smoke assertions passed\n";
exit(0);

<?php
declare(strict_types=1);

require dirname(__DIR__) . '/plugin/src/Audit/InputReader.php';
require dirname(__DIR__) . '/plugin/src/Audit/HtmlInspector.php';
use Webs\Plugin\Console\SeoInspector\Audit\HtmlInspector;
use Webs\Plugin\Console\SeoInspector\Audit\InputReader;

$passed = 0;
function check(bool $condition, string $name): void
{
    global $passed;
    if (!$condition) {
        throw new RuntimeException("FAIL: $name");
    }
    $passed++;
    echo "PASS: $name\n";
}
function rejects(callable $call, string $name): void
{
    try {
        $call();
    } catch (InvalidArgumentException) {
        check(true, $name);
        return;
    }
    check(false, $name);
}
$root = dirname(__DIR__);
$good = InputReader::read($root . '/examples/healthy.html');
$bad = InputReader::read($root . '/examples/issues.html');
$inspector = new HtmlInspector();
$report = $inspector->inspect($good, 'https://example.org/sample');
check($report['summary'] === ['error'=>0,'warning'=>0,'info'=>0], 'healthy HTML');
$report = $inspector->inspect($bad, 'https://example.org/sample');
$codes = array_column($report['findings'], 'code');
foreach (['TITLE_MISSING_OR_MULTIPLE','DESCRIPTION_MISSING_OR_MULTIPLE','H1_REVIEW','LANG_MISSING','CANONICAL_MISMATCH','ROBOTS_NOINDEX','IMAGE_ALT_MISSING','IMAGE_DIMENSIONS_NOT_EXPLICIT','HREFLANG_REVIEW','HREFLANG_DUPLICATE','JSONLD_INVALID','DUPLICATE_ID','OG_TITLE_MISSING','OG_DESCRIPTION_MISSING','OG_IMAGE_MISSING'] as $code) {
    check(in_array($code, $codes, true), "detect $code");
}
check($report['summary']['error'] === 3, 'exact error count');
check($report['summary']['warning'] === 7, 'exact warning count');
check($report['summary']['info'] === 5, 'exact informational count');
check(!str_contains(json_encode($report), 'https://example.org/wrong'), 'no canonical contents leaked');
$report = $inspector->inspect(str_replace('<h1>Sample</h1>', '<h1>Пример</h1>', $good));
check($report['summary']['error'] === 0, 'UTF-8 Cyrillic');
$report = $inspector->inspect(str_replace('alt=""', 'alt="Декоративное"', $good));
check(!in_array('IMAGE_ALT_MISSING', array_column($report['findings'],'code'), true), 'explicit alt preserved');
$report = $inspector->inspect(str_replace('<title>', '<title>One</title><title>', $good));
check(in_array('TITLE_MISSING_OR_MULTIPLE', array_column($report['findings'],'code'), true), 'duplicate title');
$report = $inspector->inspect(str_replace('href="https://example.org/sample"', 'href="/sample"', $good));
check(in_array('CANONICAL_NOT_ABSOLUTE', array_column($report['findings'],'code'), true), 'relative canonical advisory');
$report = $inspector->inspect(str_replace('<title>', '<meta name="googlebot" content="none"><title>', $good));
check(in_array('GOOGLEBOT_NOINDEX', array_column($report['findings'],'code'), true), 'none directive');
$report = $inspector->inspect(str_replace('<title>', '<meta name="robots" content="noindexing"><title>', $good));
check(!in_array('ROBOTS_NOINDEX', array_column($report['findings'],'code'), true), 'no partial directive match');
$report = $inspector->inspect(str_replace('{"@context":"https://schema.org","@type":"WebPage","name":"Sample"}', 'null', $good));
check(in_array('JSONLD_INVALID', array_column($report['findings'],'code'), true), 'JSON scalar not document');
$report = $inspector->inspect(str_replace('{"@context":"https://schema.org","@type":"WebPage","name":"Sample"}', '[{"@type":"WebPage"}]', $good));
check(!in_array('JSONLD_INVALID', array_column($report['findings'],'code'), true), 'JSON array valid');
rejects(fn() => $inspector->inspect(''), 'empty HTML rejected');
rejects(fn() => $inspector->inspect('<h1>fragment</h1>'), 'fragment rejected');
rejects(fn() => $inspector->inspect($good, 'ftp://example.org/'), 'non-HTTP canonical rejected');
rejects(fn() => $inspector->inspect($good, 'https://user@example.org/'), 'credential canonical rejected');
rejects(fn() => $inspector->inspect($good, 'https://example.org/#fragment'), 'fragment canonical rejected');
rejects(fn() => $inspector->inspect($good . str_repeat('x', InputReader::MAX_BYTES)), 'oversized markup rejected');
rejects(fn() => $inspector->inspect($good . "\xff"), 'invalid UTF-8 rejected');
rejects(fn() => $inspector->inspect($good . "\0"), 'binary text rejected');
rejects(fn() => InputReader::read('https://example.org/secret'), 'network input denied');
rejects(fn() => InputReader::read('php://filter'), 'PHP wrapper denied');
rejects(fn() => InputReader::read($root), 'directory denied');
rejects(fn() => InputReader::read($root . '/not-existing'), 'missing file denied');
$custom = str_replace('<!doctype html>', '<!DOCTYPE html SYSTEM "https://example.invalid/external.dtd">', $good);
check($inspector->inspect($custom)['summary']['error'] === 0, 'external DTD does not affect result');
echo "$passed checks passed.\n";

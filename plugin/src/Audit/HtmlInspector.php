<?php
declare(strict_types=1);

namespace Webs\Plugin\Console\SeoInspector\Audit;

/** Checks rendered markup without fetching resources or retaining page content. */
final class HtmlInspector
{
    public function inspect(string $html, ?string $expectedCanonical = null): array
    {
        if (trim($html) === '' || strlen($html) > InputReader::MAX_BYTES || preg_match('//u', $html) !== 1 || str_contains($html, "\0")) {
            throw new \InvalidArgumentException('Input must be nonempty UTF-8 HTML, no larger than 5 MiB.');
        }
        if ($expectedCanonical !== null && !self::isAbsoluteHttpUrl($expectedCanonical)) {
            throw new \InvalidArgumentException('Expected canonical must be an absolute HTTP(S) URL without credentials or fragment.');
        }
        if (!preg_match('/<html(?:\s|>)/i', $html)) {
            throw new \InvalidArgumentException('Input must contain a complete HTML document.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            $document->validateOnParse = false;
            if (!$document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                throw new \InvalidArgumentException('HTML could not be parsed.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($document);
        $findings = [];
        $add = static function (string $severity, string $code, string $message, int $count = 1) use (&$findings): void {
            $findings[] = compact('severity', 'code', 'message', 'count');
        };
        $nodes = static fn (string $expression): \DOMNodeList => $xpath->query($expression);
        $lower = static fn (string $attribute): string => "translate(normalize-space(@$attribute),'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')";

        $titles = $nodes('/html/head/title');
        if ($titles->length !== 1 || trim($titles->item(0)?->textContent ?? '') === '') {
            $add('error', 'TITLE_MISSING_OR_MULTIPLE', 'Provide exactly one nonempty document title.', $titles->length);
        }
        $description = $nodes('/html/head/meta[' . $lower('name') . "='description']");
        if ($description->length !== 1 || trim($description->item(0)?->getAttribute('content') ?? '') === '') {
            $add('warning', 'DESCRIPTION_MISSING_OR_MULTIPLE', 'Provide one useful meta description.', $description->length);
        }
        $h1 = $nodes('//body//h1');
        if ($h1->length !== 1 || trim($h1->item(0)?->textContent ?? '') === '') {
            $add('warning', 'H1_REVIEW', 'Review the page heading structure; one descriptive H1 is a useful convention.', $h1->length);
        }
        $lang = $nodes('/html')->item(0)?->getAttribute('lang') ?? '';
        if (trim($lang) === '') {
            $add('warning', 'LANG_MISSING', 'Declare the document language with html lang.');
        }
        $links = $nodes('/html/head/link[contains(concat(" ", ' . $lower('rel') . ', " "), " canonical ")]');
        if ($links->length !== 1) {
            $add('warning', 'CANONICAL_MISSING_OR_MULTIPLE', 'Review the canonical declaration.', $links->length);
        } else {
            $canonical = trim($links->item(0)->getAttribute('href'));
            if (!self::isAbsoluteHttpUrl($canonical)) {
                $add('warning', 'CANONICAL_NOT_ABSOLUTE', 'Prefer an absolute HTTP(S) canonical without a fragment.');
            } elseif ($expectedCanonical !== null && $canonical !== $expectedCanonical) {
                $add('error', 'CANONICAL_MISMATCH', 'Canonical differs from the exact expected URL.');
            }
        }
        foreach (['robots', 'googlebot', 'bingbot'] as $agent) {
            foreach ($nodes('/html/head/meta[' . $lower('name') . "='$agent']") as $meta) {
                if (preg_match('/(?:^|[\s,;])(?:noindex|none)(?:$|[\s,;])/i', $meta->getAttribute('content'))) {
                    $add('info', strtoupper($agent) . '_NOINDEX', 'Indexing is explicitly restricted for ' . $agent . '; verify intent.');
                    break;
                }
            }
        }
        $missingAlt = $nodes('//body//img[not(@alt)]')->length;
        if ($missingAlt > 0) {
            $add('warning', 'IMAGE_ALT_MISSING', 'Images without an alt attribute. Decorative images can use alt="".', $missingAlt);
        }
        $missingDimensions = $nodes('//body//img[not(@width) or not(@height)]')->length;
        if ($missingDimensions > 0) {
            $add('info', 'IMAGE_DIMENSIONS_NOT_EXPLICIT', 'Check that layout space is reserved with dimensions or CSS.', $missingDimensions);
        }
        $languages = [];
        $duplicates = $invalid = 0;
        foreach ($nodes('/html/head/link[contains(concat(" ", ' . $lower('rel') . ', " "), " alternate ") and @hreflang]') as $link) {
            $code = strtolower(trim($link->getAttribute('hreflang')));
            if (!preg_match('/^(?:x-default|[a-z]{2,3}(?:-[a-z0-9]{2,8})*)$/D', $code) ||
                !self::isAbsoluteHttpUrl(trim($link->getAttribute('href')))) {
                $invalid++;
            }
            if (isset($languages[$code])) {
                $duplicates++;
            }
            $languages[$code] = true;
        }
        if ($invalid > 0) {
            $add('warning', 'HREFLANG_REVIEW', 'Review language tags and absolute alternate URLs.', $invalid);
        }
        if ($duplicates > 0) {
            $add('warning', 'HREFLANG_DUPLICATE', 'A hreflang value is declared more than once.', $duplicates);
        }
        $invalidJson = 0;
        foreach ($nodes('//script[' . $lower('type') . "='application/ld+json']") as $script) {
            try {
                $value = json_decode($script->textContent, false, 512, JSON_THROW_ON_ERROR);
                if (!is_object($value) && !is_array($value)) {
                    $invalidJson++;
                }
            } catch (\JsonException) {
                $invalidJson++;
            }
        }
        if ($invalidJson > 0) {
            $add('error', 'JSONLD_INVALID', 'JSON-LD must contain syntactically valid JSON objects or arrays.', $invalidJson);
        }
        $ids = [];
        $duplicateIds = 0;
        foreach ($nodes('//*[@id and normalize-space(@id)!=""]') as $element) {
            $id = $element->getAttribute('id');
            if (isset($ids[$id])) {
                $duplicateIds++;
            }
            $ids[$id] = true;
        }
        if ($duplicateIds > 0) {
            $add('warning', 'DUPLICATE_ID', 'Repeated HTML ids can break anchors, labels and scripts.', $duplicateIds);
        }
        foreach (['og:title', 'og:description', 'og:image'] as $property) {
            if ($nodes('/html/head/meta[' . $lower('property') . "='$property' and normalize-space(@content)!='']")->length === 0) {
                $add('info', 'OG_' . strtoupper(substr($property, 3)) . '_MISSING', 'Optional social preview metadata is missing: ' . $property . '.');
            }
        }
        $summary = ['error' => 0, 'warning' => 0, 'info' => 0];
        foreach ($findings as $finding) {
            $summary[$finding['severity']]++;
        }
        return ['schema_version' => 1, 'summary' => $summary, 'findings' => $findings];
    }

    private static function isAbsoluteHttpUrl(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($value);
        return is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !empty($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['fragment']);
    }
}

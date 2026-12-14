<?php

namespace Tests\Concerns;

/**
 * Read a form from rendered HTML and fill every control with a recognisable
 * value, so a test can post exactly what the screen offers and read each
 * column back (QA tick lists: C / R / U / U2 / D).
 */
trait FillsRenderedForms
{
    /**
     * @return array{action:string, method:string, fields:array<string,string>, types:array<string,string>}
     */
    protected function formFromHtml(string $html, string $actionContains, string $seed = 'QA', bool $asRendered = false): array
    {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $xp = new \DOMXPath($doc);
        foreach ($xp->query('//form') as $form) {
            $action = (string) $form->getAttribute('action');
            if (! str_contains($action, $actionContains)) {
                continue;
            }
            $fields = [];
            $types = [];
            $method = strtoupper($form->getAttribute('method') ?: 'GET');
            foreach ($xp->query('.//input|.//select|.//textarea', $form) as $el) {
                $name = $el->getAttribute('name');
                if ($name === '' || $name === '_token' || str_ends_with($name, '[]')) {
                    continue;
                }
                if ($name === '_method') {
                    $method = strtoupper($el->getAttribute('value'));
                    continue;
                }
                $tag = strtolower($el->nodeName);
                $type = $tag === 'input' ? strtolower($el->getAttribute('type') ?: 'text') : $tag;
                if (in_array($type, ['submit', 'button', 'file', 'search'], true)) {
                    continue;
                }
                $types[$name] = $type;
                if ($asRendered) {
                    $cur = $this->currentValue($xp, $el, $type);
                    if ($cur !== null || ! array_key_exists($name, $fields)) {
                        $fields[$name] = $cur ?? '';
                    }
                    continue;
                }
                $fields[$name] = $this->sampleValue($xp, $el, $type, $name, $seed, $fields[$name] ?? null);
            }

            return ['action' => $action, 'method' => $method, 'fields' => $fields, 'types' => $types];
        }
        throw new \RuntimeException('No form with action containing '.$actionContains);
    }

    private function sampleValue(\DOMXPath $xp, \DOMElement $el, string $type, string $name, string $seed, ?string $previous): ?string
    {
        return match ($type) {
            'hidden' => $previous ?? $el->getAttribute('value'),
            'checkbox' => $el->getAttribute('value') ?: '1',
            'radio' => $previous ?? $el->getAttribute('value'),
            'number' => match (true) {
                str_contains($name, 'fiscal_year') => '2025',
                str_contains($name, 'period') || str_contains($name, 'year') || str_contains($name, 'order') || str_contains($name, 'life') => '7',
                $el->getAttribute('step') === '' && $el->getAttribute('min') !== '' => (string) max(1, (int) $el->getAttribute('min')),
                default => '123.45',
            },
            'date' => '2025-03-15',
            'datetime-local' => '2025-03-15T10:00',
            'email' => strtolower($seed).'-'.str_replace('_', '-', $name).'@example.test',
            'url' => 'https://example.test/'.$name,
            'color' => '#123456',
            'range' => '0.5',
            'select' => $this->lastOption($xp, $el),
            default => $seed.' '.$name,
        };
    }

    /** The value the browser would submit as the form stands (null = not sent). */
    private function currentValue(\DOMXPath $xp, \DOMElement $el, string $type): ?string
    {
        if ($type === 'checkbox' || $type === 'radio') {
            return $el->hasAttribute('checked') ? ($el->getAttribute('value') ?: 'on') : null;
        }
        if ($type === 'textarea') {
            return $el->textContent;
        }
        if ($type === 'select') {
            $first = null;
            foreach ($xp->query('.//option', $el) as $opt) {
                $v = $opt->hasAttribute('value') ? $opt->getAttribute('value') : trim($opt->textContent);
                $first ??= $v;
                if ($opt->hasAttribute('selected')) {
                    return $v;
                }
            }

            return $first ?? '';
        }

        return $el->getAttribute('value');
    }

    private function lastOption(\DOMXPath $xp, \DOMElement $select): ?string
    {
        $value = null;
        foreach ($xp->query('.//option', $select) as $opt) {
            $v = $opt->hasAttribute('value') ? $opt->getAttribute('value') : trim($opt->textContent);
            if ($v !== '') {
                $value = $v;
            }
        }

        return $value;
    }
}

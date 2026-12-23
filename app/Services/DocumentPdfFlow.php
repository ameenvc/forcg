<?php

namespace App\Services;

/** Keep real tables, but divide oversized cells into printable continuation rows. */
class DocumentPdfFlow
{
    public function render(string $html, bool $instructionTable = false) : string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="pdf-flow-root">' . $html . '</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $dom->getElementById('pdf-flow-root');
        if (!$root) {
            return $html;
        }
        $xpath = new \DOMXPath($dom);
        // Dompdf cannot split nested tables. Lift them out of their containing cells,
        // retaining each cell's heading and content; ordinary instruction tables stay intact.
        while ($table = $xpath->query('.//table[.//table]', $root)->item(0)) {
            $flow = $dom->createElement('div');
            $flow->setAttribute('class', 'pdf-instructions');
            $caption = $xpath->query('./caption', $table)->item(0);
            if ($caption) {
                $label = $dom->createElement('h4');
                foreach ($caption->childNodes as $child) {
                    $label->appendChild($child->cloneNode(true));
                }
                $flow->appendChild($label);
            }
            $head = $dom->createElement('thead');
            $dataRows = [];
            foreach ($xpath->query('./thead/tr|./tbody/tr|./tfoot/tr|./tr', $table) as $row) {
                $cells = $xpath->query('./td|./th', $row);
                if ($xpath->query('./th', $row)->length === $cells->length) {
                    $head->appendChild($row->cloneNode(true));
                } else {
                    $dataRows[] = $row;
                }
            }
            $currentPart = null;
            foreach ($dataRows as $row) {
                $cells = iterator_to_array($xpath->query('./td|./th', $row));
                $contents = [];
                $pending = [];
                foreach ($cells as $column => $cell) {
                    $contents[$column] = [];
                    $afterTable = false;
                    foreach ($cell->childNodes as $child) {
                        foreach ($this->unnest($child) as $piece) {
                            if ($piece instanceof \DOMElement && strtolower($piece->tagName) === 'table') {
                                $afterTable = true;
                            }
                            if ($afterTable) {
                                $pending[] = [$column, $piece];
                            } else {
                                $contents[$column][] = $piece;
                            }
                        }
                    }
                }
                // Column labels always remain together in an actual repeating header.
                $part = $this->tablePart($table, $head, $cells, $contents);
                if ($currentPart) {
                    $currentPart->lastChild->appendChild($part->lastChild->firstChild);
                } else {
                    $currentPart = $flow->appendChild($part);
                }
                $run = [];
                foreach ($pending as [$column, $piece]) {
                    if ($piece instanceof \DOMElement && strtolower($piece->tagName) === 'table') {
                        if ($run) {
                            $flow->appendChild($this->tablePart($table, $head, $cells, $run));
                            $run = [];
                        }
                        $flow->appendChild($piece);
                        $currentPart = null;
                    } else {
                        $run[$column][] = $piece;
                    }
                }
                if ($run) {
                    $currentPart = $flow->appendChild($this->tablePart($table, $head, $cells, $run));
                }
            }
            $table->parentNode->replaceChild($flow, $table);
        }
        foreach (iterator_to_array($root->getElementsByTagName('table')) as $table) {
            $rows = $xpath->query('./tbody/tr|./tfoot/tr|./tr', $table);
            // Keep the native grid for compact tables so merged cells survive export.
            $mergedCells = $xpath->query('./tbody/tr/*[@rowspan]|./tr/*[@rowspan]|./tfoot/tr/*[@rowspan]', $table);
            if ($mergedCells->length && $this->fitsMergedTable($rows)) {
                $table->setAttribute('class', trim($table->getAttribute('class') . ' pdf-merged-table'));
                continue;
            }

            $columns = 1;
            foreach ($xpath->query('./thead/tr|./tbody/tr|./tr', $table) as $row) {
                $width = 0;
                foreach ($xpath->query('./td|./th', $row) as $cell) {
                    $width += max(1, (int) $cell->getAttribute('colspan'));
                }
                $columns = max($columns, $width);
            }
            $body = $dom->createElement('tbody');
            $occupied = [];
            foreach ($rows as $rowIndex => $row) {
                $parts = [];
                $column = 0;
                foreach ($xpath->query('./td|./th', $row) as $cell) {
                    while (isset($occupied[$column]) && $occupied[$column]['until'] >= $rowIndex) {
                        $span = $occupied[$column]['span'];
                        $parts[$column] = [$occupied[$column]['cell'], []];
                        $column += $span;
                    }
                    $span = min(100, max(1, (int) $cell->getAttribute('colspan')));
                    $rowspan = min(100, max(1, (int) $cell->getAttribute('rowspan')));
                    $template = $cell->cloneNode(false);
                    $template->removeAttribute('rowspan');
                    $template->removeAttribute('height');
                    $template->setAttribute('style', preg_replace('/(?:^|;)\\s*(?:height|min-height|max-height|overflow|white-space)\\s*:[^;]*/i', '', $template->getAttribute('style')));
                    $width = $cell->getAttribute('width');
                    $fraction = $instructionTable && preg_match('/^(\d+)%$/', $width, $match)
                        ? (int) $match[1] / 100
                        : $span / $columns;
                    $chunks = $this->chunks($cell, max(80, min(500, (int) (1800 * $fraction))));
                    $parts[$column] = [$template, $chunks];
                    if ($rowspan > 1) {
                        $occupied[$column] = ['until' => $rowIndex + $rowspan - 1, 'span' => $span, 'cell' => $template];
                    }
                    $column += $span;
                }
                foreach ($occupied as $index => $entry) {
                    if ($index >= $column && $entry['until'] >= $rowIndex) {
                        $parts[$index] = [$entry['cell'], []];
                    }
                }
                ksort($parts);
                $count = 1;
                foreach ($parts as $part) {
                    $count = max($count, count($part[1]));
                }
                for ($i = 0; $i < $count; $i++) {
                    $continuation = $dom->createElement('tr');
                    foreach ($parts as [$template, $chunks]) {
                        $cell = $template->cloneNode(false);
                        if (isset($chunks[$i])) {
                            foreach ($chunks[$i] as $child) {
                                $cell->appendChild($child->cloneNode(true));
                            }
                        }
                        $continuation->appendChild($cell);
                    }
                    $body->appendChild($continuation);
                }
            }
            foreach (iterator_to_array($rows) as $row) {
                $row->parentNode->removeChild($row);
            }
            foreach (iterator_to_array($table->childNodes) as $child) {
                if (in_array(strtolower($child->nodeName), ['tbody', 'tfoot'], true)) {
                    $table->removeChild($child);
                }
            }
            $table->appendChild($body);
        }
        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }
        return $result;
    }
    private function fitsMergedTable(\DOMNodeList $rows): bool
    {
        $size = 0;
        foreach ($rows as $row) {
            $size += max(120, $this->size($row, 1201));
            if ($size > 1200) {
                return false;
            }
        }
        return true;
    }

    private function tablePart(\DOMElement $source, \DOMElement $head, array $cells, array $contents) : \DOMElement
    {
        $table = $source->cloneNode(false);
        if ($head->hasChildNodes()) {
            $table->appendChild($head->cloneNode(true));
        }
        $body = $source->ownerDocument->createElement('tbody');
        $row = $source->ownerDocument->createElement('tr');
        foreach ($cells as $column => $original) {
            $cell = $original->cloneNode(false);
            $cell->removeAttribute('rowspan');
            foreach ($contents[$column] ?? [] as $child) {
                $cell->appendChild($child->cloneNode(true));
            }
            $row->appendChild($cell);
        }
        $body->appendChild($row);
        $table->appendChild($body);
        return $table;
    }
    /** Lift only nested tables; preserve rich-text wrappers around other content. */
    private function unnest(\DOMNode $node) : array
    {
        if (!$node instanceof \DOMElement || strtolower($node->tagName) === 'table' || !$node->getElementsByTagName('table')->length) {
            return [$node->cloneNode(true)];
        }
        $parts = [];
        $run = $node->cloneNode(false);
        foreach ($node->childNodes as $child) {
            foreach ($this->unnest($child) as $piece) {
                if ($piece instanceof \DOMElement && strtolower($piece->tagName) === 'table') {
                    if ($run->hasChildNodes()) {
                        $parts[] = $run;
                    }
                    $parts[] = $piece;
                    $run = $node->cloneNode(false);
                } else {
                    $run->appendChild($piece);
                }
            }
        }
        if ($run->hasChildNodes()) {
            $parts[] = $run;
        }
        return $parts;
    }
    private function chunks(\DOMNode $cell, int $limit) : array
    {
        $chunks = [];
        $current = [];
        $length = 0;
        foreach ($cell->childNodes as $child) {
            foreach ($this->split($child, $limit) as $piece) {
                // Count explicit line breaks as well as characters, so short stacked
                // lines cannot form an oversized row.
                $size = $this->size($piece, $limit);
                if ($length + $size > $limit && $current) {
                    $chunks[] = $current;
                    $current = [];
                    $length = 0;
                }
                $current[] = $piece;
                $length += $size;
            }
        }
        if ($current) {
            $chunks[] = $current;
        }
        return $chunks;
    }
    private function size(\DOMNode $node, int $limit) : int
    {
        if ($node instanceof \DOMElement) {
            if (strtolower($node->tagName) === 'img' || $node->getElementsByTagName('img')->length) {
                return $limit;
            }
            return max(30, mb_strlen($node->textContent), $node->getElementsByTagName('br')->length * 30);
        }
        return max(30, mb_strlen($node->textContent));
    }
    private function split(\DOMNode $node, int $limit) : array
    {
        if ($node instanceof \DOMText) {
            $text = $node->textContent;
            $result = [];
            while (mb_strlen($text) > $limit) {
                $cut = mb_strrpos(mb_substr($text, 0, $limit), ' ');
                $cut = $cut !== false && $cut > $limit / 2 ? $cut + 1 : $limit;
                $result[] = $node->ownerDocument->createTextNode(mb_substr($text, 0, $cut));
                $text = mb_substr($text, $cut);
            }
            $result[] = $node->ownerDocument->createTextNode($text);
            return $result;
        }
        if (!$node->hasChildNodes()) {
            return [$node->cloneNode(true)];
        }
        $result = [];
        $copy = $node->cloneNode(false);
        $length = 0;
        foreach ($node->childNodes as $child) {
            foreach ($this->split($child, $limit) as $piece) {
                $size = $this->size($piece, $limit);
                if ($length + $size > $limit && $copy->hasChildNodes()) {
                    $result[] = $copy;
                    $copy = $node->cloneNode(false);
                    $length = 0;
                }
                $copy->appendChild($piece);
                $length += $size;
            }
        }
        if ($copy->hasChildNodes()) {
            $result[] = $copy;
        }
        return $result;
    }
}

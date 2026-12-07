<?php
use CakeStart\Utility\HtmlSanitizer;

$this->loadHelper('CakeStart.CakeStart');

$content = $sectionContent ?? HtmlSanitizer::sanitize((string)$section->content);

foreach ($sectionCells as $item) {
    $name = $item->cell;

    if ($item->action && $item->action !== 'display') {
        $name .= '::' . $item->action;
    }

    $params = is_array($item->params) ? $item->params : [];

    $cell = $this->cell($name, $params);
    $content .= $cell->render($item->template ?: null);
}

foreach (array_reverse($layoutChain) as $layout) {
    $content = $this->element(
        'layouts/' . $layout->template,
        compact('section', 'navigation', 'breadcrumbs', 'content', 'pageMeta', 'sectionLocale', 'sectionHome', 'languageLinks')
    );
}

echo $content;

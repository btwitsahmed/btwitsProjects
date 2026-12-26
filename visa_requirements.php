<?php
/** Prints the visa requirements that scraping/scrape.py saved for one source in scraping/sources.json. */
function show_visa_requirements(string $source): void
{
    $sources = json_decode(file_get_contents(__DIR__ . '/scraping/sources.json'), true);
    // Scraped text comes from another site, so it is always escaped and never printed as HTML.
    $safe = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $link = '<a href="' . $safe($sources[$source]['url']) . '" target="_blank" rel="noopener">' . $safe($sources[$source]['label'] ?? 'official page') . '</a>';

    $file = __DIR__ . "/scraping/data/$source.json";
    $data = is_file($file) ? json_decode(file_get_contents($file), true) : null;
    if (empty($data['blocks'])) {
        echo "<p>We don't have these requirements yet. See the $link.</p>";
        return;
    }

    $checked = new DateTimeImmutable($data['checked']);
    echo '<p>Copied from the ' . $link . ' on ' . $checked->format('j F Y') . '. Rules change, so check there before you apply.';
    if ($checked < new DateTimeImmutable('-30 days')) {
        echo ' <strong>This copy is more than 30 days old.</strong>';
    }
    echo '</p>';

    $depth = 0;
    foreach ($data['blocks'] as $block) {
        $wanted = $block['type'] === 'item' ? $block['depth'] : 0;
        for (; $depth < $wanted; $depth++) echo '<ul>';
        for (; $depth > $wanted; $depth--) echo '</ul>';
        $text = $safe($block['text']);
        echo match ($block['type']) {
            'item' => "<li>$text</li>",
            'heading' => "<h3>$text</h3>",
            default => "<p>$text</p>",
        };
    }
    echo str_repeat('</ul>', $depth);
}

<?php
/**
 * Tick lists. checklists.json holds the items, written by hand from the official lists. "from" quotes the official
 * words behind an item, so we notice when they are gone.
 *
 * Ticks are saved in the account of a signed-in customer, and in the session of everyone else until they sign in.
 */
require_once __DIR__ . '/session.php';

function checklists(): array
{
    static $all = null;
    return $all ??= json_decode(file_get_contents(__DIR__ . '/../checklists.json'), true);
}

function countries(): array
{
    static $all = null;
    return $all ??= json_decode(file_get_contents(__DIR__ . '/../countries.json'), true);
}

/** All items for one source in scraping/sources.json, or an empty list. */
function checklist_items(string $source): array
{
    return checklists()['lists'][$source]['items'] ?? [];
}

/** The items that fit the answers. A question without an answer hides nothing. */
function items_for(array $items, array $answers): array
{
    return array_filter($items, function (array $item) use ($answers): bool {
        foreach ($item['if'] ?? [] as $question => $wanted) {
            if (isset($answers[$question]) && !in_array($answers[$question], $wanted, true)) {
                return false;
            }
        }
        return true;
    });
}

/** The questions that make a difference for these items. */
function questions_for(array $items): array
{
    return array_intersect_key(checklists()['questions'], array_merge([], ...array_column($items, 'if')));
}

/** Compares a checklist with the official text we have now: did anything change, and which items lost their words? */
function checklist_changes(string $source): array
{
    $file = __DIR__ . "/../scraping/data/$source.json";
    $data = is_file($file) ? json_decode(file_get_contents($file), true) : null;
    if (empty($data['blocks'])) {
        return ['changed' => false, 'items' => [], 'url' => null, 'checked' => null];
    }
    $lines = array_column($data['blocks'], 'text');
    $text = implode("\n", $lines); // scraping/scrape.py calculates the same number
    $lost = [];
    foreach (checklist_items($source) as $item) {
        foreach ($item['from'] ?? [] as $words) {
            if (!str_contains($text, $words)) {
                $lost[] = $item['id'];
            }
        }
    }
    return [
        'changed' => hash('sha256', $text) !== checklists()['lists'][$source]['reviewed'],
        'items' => $lost,
        'url' => $data['url'],
        'checked' => new DateTimeImmutable($data['checked']),
    ];
}

/** The signed-in customer's account id, or null. */
function my_account_id(): ?int
{
    static $id = false;
    if ($id === false) {
        $row = empty($_SESSION['user_id']) ? null : first_row(
            'SELECT account_id FROM account WHERE user_id = ? AND username = ?',
            [$_SESSION['user_id'], $_SESSION['username']]
        );
        $id = $row ? (int) $row['account_id'] : null;
        if ($id && !empty($_SESSION['checklists'])) {
            // They ticked things before signing in. Add those to what the account already has.
            foreach ($_SESSION['checklists'] as $slug => $guest) {
                $saved = checklist_state($slug);
                save_checklist($slug, [
                    'answers' => $guest['answers'] + $saved['answers'],
                    'ticked' => array_values(array_unique([...$saved['ticked'], ...$guest['ticked']])),
                ]);
            }
            unset($_SESSION['checklists']);
        }
    }
    return $id;
}

function checklist_state(string $slug): array
{
    $empty = ['answers' => [], 'ticked' => []];
    if (!my_account_id()) {
        return $_SESSION['checklists'][$slug] ?? $empty;
    }
    $row = first_row('SELECT state FROM checklist WHERE account_id = ? AND country = ?', [my_account_id(), $slug]);
    return $row ? json_decode($row['state'], true) : $empty;
}

function save_checklist(string $slug, array $state): void
{
    if (!my_account_id()) {
        $_SESSION['checklists'][$slug] = $state;
        return;
    }
    query(
        'INSERT INTO checklist (account_id, country, state) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE state = VALUES(state)',
        [my_account_id(), $slug, json_encode($state)]
    );
}

/** The signed-in customer's lists with their progress, last used first. */
function saved_checklists(): array
{
    $lists = [];
    if (my_account_id()) {
        foreach (query('SELECT country, state FROM checklist WHERE account_id = ? ORDER BY updated_at DESC', [my_account_id()])->get_result() as $row) {
            $country = countries()[$row['country']] ?? null;
            $state = json_decode($row['state'], true);
            $ids = $country ? array_column(items_for(checklist_items($country['source']), $state['answers']), 'id') : [];
            if ($ids) {
                $lists[$row['country']] = ['name' => $country['name'], 'ready' => count(array_intersect($ids, $state['ticked'])), 'total' => count($ids)];
            }
        }
    }
    return $lists;
}

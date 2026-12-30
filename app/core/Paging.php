<?php
/**
 * Lists that load about 10 rows at a time.
 * Models fetch one extra row, so we know whether a next page exists.
 * The next page starts "before" the last id shown. This never repeats or skips
 * a row, even when new rows are added in the meantime (E6).
 */
class Paging
{
    /** For a JavaScript request: send only the rows and stop. */
    public static function respond(string $view, array $items, int $before): void
    {
        if (isAjax()) {
            json(['ok' => true, 'html' => self::html($view, $items, $before > 0)]);
        }
    }

    public static function html(string $view, array $items, bool $isNextPage = false): string
    {
        $size = config('page_size');
        $rows = array_slice($items, 0, $size);
        if (!$rows) {
            return $isNextPage ? '' : View::partial('shared/empty');
        }
        $html = '';
        foreach ($rows as $row) {
            $html .= View::partial($view, ['row' => $row]);
        }
        if (count($items) > $size) {
            $html .= '<button type="button" class="btn ghost wide" data-more="' . (int) end($rows)['id'] . '">Load more</button>';
        }
        return $html;
    }
}

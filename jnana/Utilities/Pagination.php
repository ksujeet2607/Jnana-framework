<?php

namespace Jnana\Utilities;

class Pagination
{
    /** Links to "?page=N". The address may already have other values, such as a search. */
    public static function Generate(int $page = 1, int $total_pages = 10, string $href = '/', int $visiblePages = 5): string
    {
        $separator = str_contains($href, '?') ? '&' : '?';

        return self::build($page, $total_pages, $visiblePages, static fn(int $number): string => htmlspecialchars($href . $separator . 'page=' . $number, ENT_QUOTES, 'UTF-8'));
    }

    /** Links without an address; read data-page in JavaScript. */
    public static function GenerateForAjax(int $page = 1, int $total_pages = 10, int $visiblePages = 5): string
    {
        return self::build($page, $total_pages, $visiblePages, static fn(int $number): string => '#');
    }

    /** @param callable(int):string $link */
    private static function build(int $page, int $totalPages, int $visiblePages, callable $link): string
    {
        $totalPages = max(1, $totalPages);
        $page = max(1, min($page, $totalPages));
        $visiblePages = max(1, $visiblePages);

        $item = static fn(int $number, string $label, string $class): string => '<li class="page-item ' . $class . '"><a class="page-link" href="' . $link($number) . '" data-page="' . $number . '">' . $label . '</a></li>';
        $gap = '<li class="page-item"><span class="page-link">...</span></li>';
        $atStart = $page <= 1 ? 'disabled' : '';
        $atEnd = $page >= $totalPages ? 'disabled' : '';

        $last = min($totalPages, max(1, $page - intdiv($visiblePages, 2)) + $visiblePages - 1);
        $first = max(1, $last - $visiblePages + 1);

        $html = '<nav><ul class="pagination">' . $item(1, 'First', $atStart) . $item(max(1, $page - 1), 'Previous', $atStart);
        $html .= $first > 1 ? $gap : '';
        for ($number = $first; $number <= $last; $number++) {
            $html .= $item($number, (string) $number, $number === $page ? 'active' : '');
        }
        $html .= $last < $totalPages ? $gap : '';

        return $html . $item(min($totalPages, $page + 1), 'Next', $atEnd) . $item($totalPages, 'Last', $atEnd) . '</ul></nav>';
    }
}

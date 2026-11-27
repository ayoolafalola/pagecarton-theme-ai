<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class PaginationRules
{
    public const DATASETS = ['data-paginator_before','paginator_current_page_number','data-paginator_after'];

    public function parameters(array $props): array
    {
        return !empty($props['pagination']) ? ['no_of_post_to_show' => max(1, (int) ($props['page_size'] ?? 9)),'pc_module_url_values_request_fallback' => true] : [];
    }
}

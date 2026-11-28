<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

/** Copies every theme and its full version history from the JSON store into SQLite. */
final class StoreMigrator
{
    /**
     * @return array{themes:int,versions:int,skipped:list<string>} skipped = themes already in SQLite
     */
    public function migrate(JsonThemeStore $from, SqliteThemeStore $to): array
    {
        $report = ['themes' => 0, 'versions' => 0, 'skipped' => []];
        foreach ($from->list() as $summary) {
            $id = $summary['id'];
            if ($to->exists($id)) {
                $report['skipped'][] = $id;
                continue;
            }
            $pointers = $from->pointers($id);
            if ($pointers['latest'] < 1) {
                // A theme saved without history: import its current state as version 1.
                $to->importVersion($id, 1, null, [], $from->load($id), ['source' => 'import'], gmdate(DATE_ATOM));
                $report['themes']++;
                $report['versions']++;
                continue;
            }
            for ($version = 1; $version <= $pointers['latest']; $version++) {
                $event = $from->event($id, $version);
                $meta = is_array($event['meta'] ?? null) && $event['meta'] !== [] ? $event['meta'] : ['source' => $version === 1 ? 'create' : 'user'];
                $to->importVersion(
                    $id,
                    $version,
                    isset($event['parent_version']) ? (int) $event['parent_version'] : null,
                    is_array($event['operations'] ?? null) ? array_values($event['operations']) : [],
                    $from->version($id, $version),
                    $meta,
                    (string) ($event['created_at'] ?? ''),
                );
                $report['versions']++;
            }
            if ($pointers['current'] !== $pointers['latest']) {
                $to->setPointers($id, $pointers['current'], $pointers['latest']);
            }
            $report['themes']++;
        }

        return $report;
    }
}

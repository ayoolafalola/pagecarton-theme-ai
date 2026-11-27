<?php

declare(strict_types=1);

namespace PageCarton\Theme;

final class ThemeHistory
{
    private array $states = [];

    private int $cursor = -1;

    public function commit(ThemeState $state, array $operations = []): int
    {
        if ($this->cursor < count($this->states) - 1) {
            $this->states = array_slice($this->states, 0, $this->cursor + 1);
        }
        $version = count($this->states) + 1;
        $copy = $state->copy();
        $copy->theme['version'] = $version;
        $this->states[] = ['state' => $copy,'operations' => $operations];
        $this->cursor = count($this->states) - 1;
        return $version;
    }

    public function current(): ?ThemeState
    {
        return $this->cursor >= 0 ? $this->states[$this->cursor]['state']->copy() : null;
    }

    public function undo(): ?ThemeState
    {
        if ($this->cursor > 0) {
            $this->cursor--;
        }
        return $this->current();
    }

    public function redo(): ?ThemeState
    {
        if ($this->cursor < count($this->states) - 1) {
            $this->cursor++;
        }
        return $this->current();
    }

    public function versions(): array
    {
        return array_map(fn($i, $e) => ['version' => $i + 1,'operations' => $e['operations']], array_keys($this->states), $this->states);
    }
}

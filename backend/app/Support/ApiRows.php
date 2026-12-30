<?php

namespace App\Support;

trait ApiRows
{
    private function rows(array $rows): array
    {
        return array_map(fn ($row) => $this->row((array) $row), $rows);
    }

    private function row(array $row): array
    {
        $result = [];
        foreach ($row as $key => $value) {
            $result[strtolower((string) $key)] = $value;
        }
        return $result;
    }
}

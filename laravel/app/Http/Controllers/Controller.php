<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Apply a bounded, parenthesized OR-search across the given columns
     * so additional WHERE filters on the query preserve operator precedence.
     */
    protected function applySearch(Builder $query, Request $request, array $columns): void
    {
        if (! $request->filled('search') || empty($columns)) {
            return;
        }

        $search = mb_substr(trim((string) $request->input('search')), 0, 100);
        if ($search === '') {
            return;
        }

        $query->where(function (Builder $q) use ($columns, $search) {
            foreach ($columns as $i => $column) {
                if ($i === 0) {
                    $q->where($column, 'like', "%{$search}%");
                } else {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            }
        });
    }
}

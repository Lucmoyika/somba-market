<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaginationSize
{
    public const OPTIONS = [10, 20, 50, 100];

    public static function fromRequest(Request $request): int
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', Rule::in(self::OPTIONS)],
        ]);

        return (int) ($validated['per_page'] ?? self::OPTIONS[0]);
    }
}

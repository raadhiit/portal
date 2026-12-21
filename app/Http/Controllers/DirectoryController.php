<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = $request->query('q', '');
        $q = is_string($q) ? trim($q) : null;
        $employees = Employee::query();
        if ($q === null || ($q !== '' && mb_strlen($q) < 3) || mb_strlen($q) > 255) {
            $employees->whereRaw('1 = 0');
        } elseif ($q !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $employees
                ->whereRaw("nama LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$like]);
        }

        $results = $employees->orderBy('nama')->orderBy('id')->paginate(10, ['nama', 'email']);

        return response()->json([
            'data' => $results->items(),
            'page' => $results->currentPage(),
            'last' => $results->lastPage(),
            'total' => $results->total(),
        ], 200, [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}

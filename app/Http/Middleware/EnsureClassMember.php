<?php

namespace App\Http\Middleware;

use App\Models\Classroom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClassMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $classroom = $request->route('classroom');

        if (! $user || ! $classroom instanceof Classroom || ! $user->isMemberOf($classroom)) {
            abort(403, 'Anda bukan anggota kelas ini.');
        }

        return $next($request);
    }
}

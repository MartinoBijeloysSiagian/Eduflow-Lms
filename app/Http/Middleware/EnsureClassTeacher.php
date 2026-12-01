<?php

namespace App\Http\Middleware;

use App\Models\Classroom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClassTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $classroom = $request->route('classroom');

        if (! $user || ! $classroom instanceof Classroom || ! $user->isTeacherOf($classroom)) {
            abort(403, 'Akses khusus pengajar kelas ini.');
        }

        return $next($request);
    }
}

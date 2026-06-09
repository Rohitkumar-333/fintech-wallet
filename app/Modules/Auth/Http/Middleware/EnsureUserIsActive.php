<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Enums\UserStatus;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('api');

        if ($user !== null && $user->status === UserStatus::Suspended) {
            return ApiResponse::error('Account is suspended.', 403);
        }

        return $next($request);
    }
}

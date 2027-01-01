<?php

namespace App\Http\Middleware;

use App\Services\Auth\AdminGroupService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminGroup
{
    public function __construct(protected AdminGroupService $adminGroup)
    {
    }

    /**
     * Take admin away as soon as the identity provider no longer lists the user in the admin group.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user !== null && ! $this->adminGroup->recheck($user)) {
            Auth::logout();
        }

        return $next($request);
    }
}

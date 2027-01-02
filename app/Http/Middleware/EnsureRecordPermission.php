<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the role's permission for every company, driver and vehicle
 * route, based on the route name.
 *
 *   index, show            {records}.view
 *   create, store          {records}.create
 *   edit, update, status   {records}.edit
 *   destroy                {records}.delete
 *
 * So a Supervisor, who only holds the view permissions, can open records
 * but the server refuses any change, whatever the browser sends.
 */
class EnsureRecordPermission
{
    private const RECORDS = ['companies', 'drivers', 'vehicles'];

    private const ACTIONS = [
        'index' => 'view',
        'show' => 'view',
        'create' => 'create',
        'store' => 'create',
        'edit' => 'edit',
        'update' => 'edit',
        'status' => 'edit',
        'destroy' => 'delete',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $name = (string) $request->route()?->getName();
        [$records, $action] = array_pad(explode('.', $name, 2), 2, null);

        if (in_array($records, self::RECORDS, true) && isset(self::ACTIONS[$action])) {
            abort_unless(
                $request->user()?->hasPermission($records.'.'.self::ACTIONS[$action]),
                403,
                'Your role does not allow this.',
            );
        }

        return $next($request);
    }
}

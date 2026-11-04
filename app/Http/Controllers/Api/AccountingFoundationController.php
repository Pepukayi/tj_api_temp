<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class AccountingFoundationController extends Controller
{
    protected function permission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->can($permission), 403, 'Insufficient accounting permission.');
    }
}

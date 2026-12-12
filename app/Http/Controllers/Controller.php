<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;

abstract class Controller
{
    // Our SQL functions RAISE EXCEPTION when a rule is broken (SQLSTATE P0001), so this returns that message.
    // Anything else is a real error and keeps going up.
    protected function databaseRule(QueryException $exception): string
    {
        if (($exception->errorInfo[0] ?? null) !== 'P0001') {
            throw $exception;
        }

        return str($exception->errorInfo[2])->before("\n")->after('ERROR:')->trim()->toString();
    }
}

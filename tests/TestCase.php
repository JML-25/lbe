<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Les tests vident la base. Ils refusent donc toute base autre que celle
     * en mémoire, ou une base dont le nom finit par "_test".
     */
    protected function setUpTraits()
    {
        $database = (string) config('database.connections.' . config('database.default') . '.database');

        if ($database !== ':memory:' && !str_ends_with($database, '_test')) {
            throw new RuntimeException("Tests refusés sur la base \"{$database}\" : ils l'effaceraient.");
        }

        return parent::setUpTraits();
    }
}

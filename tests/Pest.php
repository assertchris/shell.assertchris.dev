<?php

use Illuminate\Foundation\Testing\TestCase;

pest()->extend(TestCase::class)->in('Feature');

require_once __DIR__.'/Feature/Linear/Helpers.php';

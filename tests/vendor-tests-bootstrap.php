<?php

declare(strict_types=1);

// Test autoload for the ControleOnline packages installed in api-ia.
// Package autoload-dev sections are not loaded from vendor/, so the shared
// test namespaces are registered here (people owns ControleOnline\Tests\).
$root = dirname(__DIR__);
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('ControleOnline\\Tests\\', $root . '/vendor/controleonline/people/tests', true);
$loader->addPsr4('ControleOnline\\Common\\Tests\\', $root . '/vendor/controleonline/common/tests', true);
$loader->addPsr4('ControleOnline\\Integration\\Tests\\', $root . '/vendor/controleonline/integration/tests', true);
$loader->addPsr4('ControleOnline\\Mcp\\Tests\\', $root . '/vendor/controleonline/mcp/tests', true);
$_SERVER['CONTROLEONLINE_TEST_APP_ROOT'] = $root;

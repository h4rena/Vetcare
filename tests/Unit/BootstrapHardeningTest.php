<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Guards the security switches we expect in bootstrap for new projects.
 */
class BootstrapHardeningTest extends TestCase
{
    public function testBootstrapEnablesViewPathRestrictionAndDisablesMethodOverride(): void
    {
        $bootstrap = file_get_contents(dirname(__DIR__, 2) . '/app/config/bootstrap.php');
        $this->assertNotFalse($bootstrap);
        $this->assertStringContainsString("set('flight.allow_method_override', false)", $bootstrap);
        $this->assertStringContainsString("set('flight.views.restrict_to_path', true)", $bootstrap);
    }

    public function testProductionErrorsUseTheBrandedPageInsteadOfTracy(): void
    {
        $services = file_get_contents(dirname(__DIR__, 2) . '/app/config/services.php');
        $this->assertNotFalse($services);
        // Tracy's extension loader disables Flight error handling; keep that debug-only
        // so production reaches our 500 template instead of Tracy's error page.
        $this->assertMatchesRegularExpression(
            '/if \(\s*\$config->isDebug\(\)\s*&& Debugger::\$showBar === true/s',
            $services
        );

        $bootstrap = file_get_contents(dirname(__DIR__, 2) . '/app/config/bootstrap.php');
        $this->assertNotFalse($bootstrap);
        $this->assertStringContainsString(
            "set('flight.handle_errors', \$config->isDebug() === false)",
            $bootstrap
        );

        $routes = file_get_contents(dirname(__DIR__, 2) . '/app/config/routes.php');
        $this->assertNotFalse($routes);
        $this->assertStringContainsString("\$app->map('error'", $routes);
        $this->assertStringContainsString("render('errors/500')", $routes);
    }
}

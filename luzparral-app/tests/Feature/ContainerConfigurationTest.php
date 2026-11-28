<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContainerConfigurationTest extends TestCase
{
    public function test_container_definition_contains_the_required_runtime(): void
    {
        $contents = file_get_contents(base_path('Containerfile'));

        $this->assertIsString($contents);
        $this->assertStringContainsString('FROM php:8.3.36-apache-bookworm AS runtime', $contents);
        $this->assertStringContainsString('pdo_mysql', $contents);
        $this->assertStringContainsString('intl', $contents);
        $this->assertStringContainsString('mbstring', $contents);
        $this->assertStringContainsString('EXPOSE 8080', $contents);
        $this->assertStringContainsString('http://127.0.0.1:8080/up', $contents);
    }

    public function test_container_context_excludes_secrets_and_local_dependencies(): void
    {
        foreach (['.dockerignore', '.containerignore'] as $ignoreFile) {
            $contents = file_get_contents(base_path($ignoreFile));

            $this->assertIsString($contents);
            $this->assertMatchesRegularExpression('/^\.env$/m', $contents);
            $this->assertMatchesRegularExpression('/^node_modules$/m', $contents);
            $this->assertMatchesRegularExpression('/^vendor$/m', $contents);
            $this->assertMatchesRegularExpression('/^CIOP_DATA$/m', $contents);
            $this->assertMatchesRegularExpression('/^luzparral-users\*\.json$/m', $contents);
        }
    }

    public function test_container_does_not_run_database_migrations_automatically(): void
    {
        $entrypoint = file_get_contents(base_path('deploy/container-entrypoint.sh'));

        $this->assertIsString($entrypoint);
        $this->assertStringNotContainsString('migrate', $entrypoint);
    }

    public function test_runtime_uses_the_patched_php_release_and_disables_session_upload_progress(): void
    {
        $container = file_get_contents(base_path('Containerfile'));
        $phpConfiguration = file_get_contents(base_path('deploy/php-production.ini'));

        $this->assertIsString($container);
        $this->assertIsString($phpConfiguration);
        $this->assertStringContainsString('FROM php:8.3.36-apache-bookworm AS runtime', $container);
        $this->assertMatchesRegularExpression('/^session\.upload_progress\.enabled\s*=\s*0$/m', $phpConfiguration);
        $this->assertMatchesRegularExpression('/^upload_max_filesize\s*=\s*20M$/m', $phpConfiguration);
        $this->assertMatchesRegularExpression('/^post_max_size\s*=\s*22M$/m', $phpConfiguration);
    }

    public function test_runtime_directories_are_not_accessible_to_other_users(): void
    {
        $entrypoint = file_get_contents(base_path('deploy/container-entrypoint.sh'));
        $container = file_get_contents(base_path('Containerfile'));

        $this->assertIsString($entrypoint);
        $this->assertIsString($container);
        $this->assertStringContainsString('umask 007', $entrypoint);
        $this->assertStringContainsString('chmod -R u=rwX,g=rwX,o= bootstrap/cache storage', $entrypoint);
        $this->assertStringContainsString('chmod -R u=rwX,g=rwX,o= bootstrap/cache storage', $container);
        $this->assertMatchesRegularExpression(
            '/view:cache\s+fi\s+.*chown -R www-data:www-data bootstrap\/cache storage/s',
            $entrypoint,
        );
    }
}

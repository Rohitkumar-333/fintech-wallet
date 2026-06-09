<?php

namespace App\Console\Commands;

use App\Shared\Console\ModuleGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MakeModuleCommand extends Command
{
    protected $signature = 'make:module
                            {name : The module name (e.g. Notifications)}
                            {--entity= : Singular entity name (defaults to singular module name)}
                            {--routes : Create API route file and register in routes/api.php}
                            {--test : Create a feature test scaffold}
                            {--register : Register repository and service bindings in RepositoryServiceProvider}
                            {--force : Overwrite existing files}';

    protected $description = 'Scaffold a new domain module under app/Modules';

    public function handle(): int
    {
        $generator = new ModuleGenerator(
            moduleName: (string) $this->argument('name'),
            entityName: $this->option('entity'),
        );

        $module = $generator->moduleNamespace();
        $basePath = $generator->basePath();

        if (File::isDirectory($basePath) && ! $this->option('force')) {
            $this->components->error("Module [{$module}] already exists. Use --force to overwrite files.");

            return self::FAILURE;
        }

        foreach ($generator->directories() as $directory) {
            File::ensureDirectoryExists($basePath.'/'.$directory);
        }

        foreach ($generator->files() as $templateKey => $relativePath) {
            $this->writeFile(
                $basePath.'/'.$relativePath,
                $generator->render($templateKey),
            );
        }

        if ($this->option('routes')) {
            $this->createRoutes($generator);
        }

        if ($this->option('test')) {
            $this->createFeatureTest($generator);
        }

        if ($this->option('register')) {
            $this->registerInProvider($generator);
        }

        $this->newLine();
        $this->components->info("Module [{$module}] created successfully.");
        $this->line("  <fg=gray>Path:</> app/Modules/{$module}");

        if (! $this->option('routes')) {
            $this->line('  <fg=yellow>Tip:</> re-run with <fg=cyan>--routes</> to generate API routes.');
        }

        if (! $this->option('register')) {
            $this->line('  <fg=yellow>Tip:</> re-run with <fg=cyan>--register</> to wire RepositoryServiceProvider.');
        }

        return self::SUCCESS;
    }

    private function writeFile(string $path, string $contents): void
    {
        if (File::exists($path) && ! $this->option('force')) {
            $this->components->warn('Skipped (exists): '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));

            return;
        }

        File::put($path, $contents);
        $this->components->info('Created: '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
    }

    private function createRoutes(ModuleGenerator $generator): void
    {
        $routePath = $generator->routeFilePath();

        $this->writeFile($routePath, $generator->render('routes'));
        $this->registerRouteFile($generator);
    }

    private function registerRouteFile(ModuleGenerator $generator): void
    {
        $apiRoutesPath = base_path('routes/api.php');
        $requireLine = $generator->routeRequireLine();

        $contents = File::get($apiRoutesPath);

        if (str_contains($contents, $requireLine)) {
            $this->components->warn('Route already registered in routes/api.php');

            return;
        }

        $needle = "    require __DIR__.'/api/admin.php';";
        $replacement = $needle.PHP_EOL.$requireLine;

        if (! str_contains($contents, $needle)) {
            $this->components->error('Could not auto-register route. Add manually to routes/api.php:');
            $this->line("  {$requireLine}");

            return;
        }

        File::put($apiRoutesPath, str_replace($needle, $replacement, $contents));
        $this->components->info('Registered route in routes/api.php');
    }

    private function createFeatureTest(ModuleGenerator $generator): void
    {
        $testPath = $generator->testFilePath();
        File::ensureDirectoryExists(dirname($testPath));
        $this->writeFile($testPath, $generator->render('feature_test'));
    }

    private function registerInProvider(ModuleGenerator $generator): void
    {
        $providerPath = app_path('Providers/RepositoryServiceProvider.php');
        $bindings = $generator->providerBindings();
        $contents = File::get($providerPath);

        if (str_contains($contents, $bindings['bind'])) {
            $this->components->warn('Bindings already present in RepositoryServiceProvider');

            return;
        }

        foreach (['use_interface', 'use_repository', 'use_service'] as $key) {
            $use = $bindings[$key];

            if (! str_contains($contents, $use)) {
                $contents = preg_replace(
                    '/(\nclass RepositoryServiceProvider)/',
                    "\n{$use}$1",
                    $contents,
                    1,
                ) ?? $contents;
            }
        }

        $bindNeedle = '        $this->app->bind(PayoutProcessorInterface::class, SimulatedPayoutProcessor::class);';
        $bindInsert = $bindNeedle.PHP_EOL.'        '.$bindings['bind'];

        if (str_contains($contents, $bindNeedle) && ! str_contains($contents, $bindings['bind'])) {
            $contents = str_replace($bindNeedle, $bindInsert, $contents);
        }

        $singletonNeedle = '        $this->app->singleton(AdminReportService::class);';
        $singletonInsert = $singletonNeedle.PHP_EOL.'        '.$bindings['singleton'];

        if (str_contains($contents, $singletonNeedle) && ! str_contains($contents, $bindings['singleton'])) {
            $contents = str_replace($singletonNeedle, $singletonInsert, $contents);
        }

        File::put($providerPath, $contents);
        $this->components->info('Registered bindings in RepositoryServiceProvider');
    }
}

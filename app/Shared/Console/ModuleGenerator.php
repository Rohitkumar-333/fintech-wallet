<?php

namespace App\Shared\Console;

use Illuminate\Support\Str;

final class ModuleGenerator
{
    private array $replacements = [];

    public function __construct(
        private readonly string $moduleName,
        private readonly ?string $entityName = null,
    ) {
        $module = Str::studly($moduleName);
        $entity = Str::studly($entityName ?? Str::singular($module));

        $this->replacements = [
            '{{ moduleNamespace }}' => $module,
            '{{ moduleVariable }}' => Str::camel($module),
            '{{ entityNamespace }}' => $entity,
            '{{ entityVariable }}' => Str::camel($entity),
            '{{ routePrefix }}' => Str::kebab(Str::pluralStudly($module)),
        ];
    }

    public function moduleNamespace(): string
    {
        return $this->replacements['{{ moduleNamespace }}'];
    }

    public function entityNamespace(): string
    {
        return $this->replacements['{{ entityNamespace }}'];
    }

    public function routePrefix(): string
    {
        return $this->replacements['{{ routePrefix }}'];
    }

    public function basePath(): string
    {
        return app_path('Modules/'.$this->moduleNamespace());
    }

    public function directories(): array
    {
        return [
            'DTOs',
            'Enums',
            'Exceptions',
            'Http/Controllers',
            'Http/Requests',
            'Http/Resources',
            'Models',
            'Repositories/Contracts',
            'Repositories/Eloquent',
            'Services',
        ];
    }

    public function files(): array
    {
        $entity = $this->entityNamespace();
        $module = $this->moduleNamespace();

        return [
            'service' => "Services/{$module}Service.php",
            'repository_interface' => "Repositories/Contracts/{$entity}RepositoryInterface.php",
            'repository' => "Repositories/Eloquent/{$entity}Repository.php",
            'controller' => "Http/Controllers/{$module}Controller.php",
            'resource' => "Http/Resources/{$entity}Resource.php",
            'exception' => "Exceptions/{$module}Exception.php",
        ];
    }

    public function render(string $templateKey): string
    {
        $templates = $this->templates();

        if (! isset($templates[$templateKey])) {
            throw new \RuntimeException("Unknown template: {$templateKey}");
        }

        return str_replace(
            array_keys($this->replacements),
            array_values($this->replacements),
            $templates[$templateKey],
        );
    }

    public function routeFilePath(): string
    {
        return base_path('routes/api/'.$this->routePrefix().'.php');
    }

    public function routeRequireLine(): string
    {
        return "    require __DIR__.'/api/".$this->routePrefix().".php';";
    }

    public function testFilePath(): string
    {
        return base_path('tests/Feature/'.$this->moduleNamespace().'/'.$this->moduleNamespace().'Test.php');
    }

    public function providerBindings(): array
    {
        $module = $this->moduleNamespace();
        $entity = $this->entityNamespace();

        return [
            'use_interface' => "use App\\Modules\\{$module}\\Repositories\\Contracts\\{$entity}RepositoryInterface;",
            'use_repository' => "use App\\Modules\\{$module}\\Repositories\\Eloquent\\{$entity}Repository;",
            'use_service' => "use App\\Modules\\{$module}\\Services\\{$module}Service;",
            'bind' => "\$this->app->bind({$entity}RepositoryInterface::class, {$entity}Repository::class);",
            'singleton' => "\$this->app->singleton({$module}Service::class);",
        ];
    }

    private function templates(): array
    {
        return [
            'service' => "<?php\n\nnamespace App\\Modules\\{{ moduleNamespace }}\\Services;\n\nuse App\\Modules\\{{ moduleNamespace }}\\Repositories\\Contracts\\{{ entityNamespace }}RepositoryInterface;\n\nclass {{ moduleNamespace }}Service\n{\n    public function __construct(\n        private readonly {{ entityNamespace }}RepositoryInterface \${{ entityVariable }}Repository,\n    ) {}\n\n    // Add domain methods here.\n}\n",
            'repository_interface' => "<?php\n\nnamespace App\\Modules\\{{ moduleNamespace }}\\Repositories\\Contracts;\n\ninterface {{ entityNamespace }}RepositoryInterface\n{\n    //\n}\n",
            'repository' => "<?php\n\nnamespace App\\Modules\\{{ moduleNamespace }}\\Repositories\\Eloquent;\n\nuse App\\Modules\\{{ moduleNamespace }}\\Repositories\\Contracts\\{{ entityNamespace }}RepositoryInterface;\n\nclass {{ entityNamespace }}Repository implements {{ entityNamespace }}RepositoryInterface\n{\n    //\n}\n",
            'controller' => "<?php\n\nnamespace App\\Modules\\{{ moduleNamespace }}\\Http\\Controllers;\n\nuse App\\Modules\\{{ moduleNamespace }}\\Services\\{{ moduleNamespace }}Service;\nuse App\\Shared\\Http\\Responses\\ApiResponse;\nuse Illuminate\\Http\\JsonResponse;\nuse Illuminate\\Routing\\Controller;\n\nclass {{ moduleNamespace }}Controller extends Controller\n{\n    public function __construct(\n        private readonly {{ moduleNamespace }}Service \${{ moduleVariable }}Service,\n    ) {}\n\n    public function index(): JsonResponse\n    {\n        return ApiResponse::success([\n            'message' => '{{ moduleNamespace }} module scaffold ready.',\n        ]);\n    }\n}\n",
            'resource' => "<?php\n\nnamespace App\\Modules\\{{ moduleNamespace }}\\Http\\Resources;\n\nuse Illuminate\\Http\\Request;\nuse Illuminate\\Http\\Resources\\Json\\JsonResource;\n\nclass {{ entityNamespace }}Resource extends JsonResource\n{\n    /** @return array<string, mixed> */\n    public function toArray(Request \$request): array\n    {\n        return [\n            'id' => \$this->id ?? null,\n        ];\n    }\n}\n",
            'exception' => "<?php\n\nnamespace App\\Modules\\{{ moduleNamespace }}\\Exceptions;\n\nuse RuntimeException;\n\nclass {{ moduleNamespace }}Exception extends RuntimeException\n{\n    public static function notFound(int \$id): self\n    {\n        return new self(\"{{ entityNamespace }} {\$id} not found.\");\n    }\n}\n",
            'routes' => "<?php\n\nuse App\\Modules\\{{ moduleNamespace }}\\Http\\Controllers\\{{ moduleNamespace }}Controller;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::prefix('{{ routePrefix }}')->middleware(['jwt.auth', 'auth.active'])->group(function (): void {\n    Route::get('/', [{{ moduleNamespace }}Controller::class, 'index']);\n});\n",
            'feature_test' => "<?php\n\nnamespace Tests\\Feature\\{{ moduleNamespace }};\n\nuse Database\\Seeders\\RolesAndPermissionsSeeder;\nuse Illuminate\\Foundation\\Testing\\RefreshDatabase;\nuse Tests\\TestCase;\n\nclass {{ moduleNamespace }}Test extends TestCase\n{\n    use RefreshDatabase;\n\n    protected function setUp(): void\n    {\n        parent::setUp();\n\n        \$this->seed(RolesAndPermissionsSeeder::class);\n    }\n\n    public function test_{{ routePrefix }}_index_route_is_registered(): void\n    {\n        \$this->getJson('/api/v1/{{ routePrefix }}')\n            ->assertUnauthorized();\n    }\n}\n",
        ];
    }
}

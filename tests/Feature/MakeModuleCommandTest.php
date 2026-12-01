<?php

namespace Tests\Feature;

use App\Console\Support\ModuleField;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use Tests\TestCase;

class MakeModuleCommandTest extends TestCase
{
    private string $originalBasePath;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        $files = new Filesystem;
        $this->originalBasePath = base_path();
        $this->sandbox = sys_get_temp_dir().'/make-module-'.uniqid();

        // A throw-away copy of every file the command reads or edits.
        $files->copyDirectory($this->originalBasePath.'/stubs', $this->sandbox.'/stubs');

        foreach ([
            'routes/admin.php',
            'database/seeders/PermissionSeeder.php',
            'resources/views/admin/layout/sidebar.blade.php',
            'lang/ar/lang.php',
            'lang/en/lang.php',
        ] as $path) {
            $files->ensureDirectoryExists(dirname($this->sandbox.'/'.$path));
            $files->copy($this->originalBasePath.'/'.$path, $this->sandbox.'/'.$path);
        }

        $this->app->setBasePath($this->sandbox);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);
        (new Filesystem)->deleteDirectory($this->sandbox);

        parent::tearDown();
    }

    public function test_modal_module_is_generated_and_registered(): void
    {
        $this->artisan('make:module', ['name' => 'Product', '--fields' => 'name:string,price:decimal,notes:text?'])
            ->assertSuccessful();

        foreach ([
            'app/Models/Product.php',
            'app/Http/Controllers/Admin/ProductsController.php',
            'app/Http/Requests/ProductRequest.php',
            'app/Imports/ProductImport.php',
            'database/factories/ProductFactory.php',
            'tests/Feature/ProductsTest.php',
            'resources/views/admin/products/index.blade.php',
            'resources/views/admin/products/form.blade.php',
        ] as $path) {
            $this->assertFileExists($this->sandbox.'/'.$path);
        }

        $this->assertFileDoesNotExist($this->sandbox.'/resources/views/admin/products/create.blade.php');
        $this->assertNotEmpty(glob($this->sandbox.'/database/migrations/*_create_products_table.php'));

        $routes = file_get_contents($this->sandbox.'/routes/admin.php');
        $this->assertStringContainsString('permission:products view', $routes);
        $this->assertStringContainsString('use App\Http\Controllers\Admin\ProductsController;', $routes);
        $this->assertStringNotContainsString("'/create'", $this->routesBlock($routes, 'products'));

        $this->assertStringContainsString("'products view'", file_get_contents($this->sandbox.'/database/seeders/PermissionSeeder.php'));
        $this->assertStringContainsString('admin.products.index', file_get_contents($this->sandbox.'/resources/views/admin/layout/sidebar.blade.php'));

        $this->assertSame('Products', (require $this->sandbox.'/lang/en/lang.php')['products']);
        $this->assertArrayHasKey('price', require $this->sandbox.'/lang/ar/lang.php');

        $controller = file_get_contents($this->sandbox.'/app/Http/Controllers/Admin/ProductsController.php');
        $this->assertStringContainsString('editModalColumn', $controller);
    }

    public function test_pages_module_gets_create_and_edit_pages(): void
    {
        $this->artisan('make:module', ['name' => 'Article', '--pages' => true, '--fields' => 'title:string,body:text'])
            ->assertSuccessful();

        $this->assertFileExists($this->sandbox.'/resources/views/admin/articles/create.blade.php');
        $this->assertFileExists($this->sandbox.'/resources/views/admin/articles/edit.blade.php');

        $routes = file_get_contents($this->sandbox.'/routes/admin.php');
        $this->assertStringContainsString("'/create'", $this->routesBlock($routes, 'articles'));

        $controller = file_get_contents($this->sandbox.'/app/Http/Controllers/Admin/ArticlesController.php');
        $this->assertStringContainsString('editLinkColumn', $controller);
        $this->assertStringContainsString('public function create()', $controller);
    }

    public function test_running_twice_does_not_duplicate_registrations(): void
    {
        $this->artisan('make:module', ['name' => 'Brand'])->assertSuccessful();
        $this->artisan('make:module', ['name' => 'Brand'])->assertSuccessful();

        $routes = file_get_contents($this->sandbox.'/routes/admin.php');
        $this->assertSame(1, substr_count($routes, "name('brands.')"));
        $this->assertSame(1, substr_count(file_get_contents($this->sandbox.'/database/seeders/PermissionSeeder.php'), "'brands view'"));
        $this->assertCount(1, glob($this->sandbox.'/database/migrations/*_create_brands_table.php'));
    }

    public function test_invalid_name_and_fields_are_rejected(): void
    {
        $this->artisan('make:module', ['name' => 'bad_name'])->assertFailed();
        $this->artisan('make:module', ['name' => 'Thing', '--fields' => 'name:uuid'])->assertFailed();
        $this->artisan('make:module', ['name' => 'Thing', '--fields' => 'is_active:string'])->assertFailed();

        $this->assertFileDoesNotExist($this->sandbox.'/app/Models/Thing.php');
    }

    public function test_module_field_renders_each_type(): void
    {
        $price = ModuleField::parse('price:decimal?');

        $this->assertSame("\$table->decimal('price', 10, 2)->nullable();", $price->migrationColumn());
        $this->assertSame("'price' => ['nullable', 'numeric', 'min:0'],", $price->rule());
        $this->assertSame('decimal:2', $price->cast());

        $this->assertSame("\$table->boolean('in_stock')->default(false);", ModuleField::parse('in_stock:boolean')->migrationColumn());
        $this->assertSame('string', ModuleField::parse('name')->type);
        $this->assertTrue(ModuleField::parse('notes:text')->isSearchable());
        $this->assertFalse(ModuleField::parse('qty:integer')->isSearchable());
    }

    public function test_the_first_field_is_always_required(): void
    {
        $fields = ModuleField::parseMany(['name:string?', 'notes:text?']);

        $this->assertFalse($fields[0]->nullable);
        $this->assertTrue($fields[1]->nullable);
    }

    public function test_module_field_rejects_reserved_and_unknown_definitions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ModuleField::parse('created_at:date');
    }

    private function routesBlock(string $routes, string $module): string
    {
        preg_match("/Route::name\('{$module}\.'\).*?\}\);/s", $routes, $match);

        return $match[0] ?? '';
    }
}

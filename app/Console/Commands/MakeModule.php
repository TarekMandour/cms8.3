<?php

namespace App\Console\Commands;

use App\Console\Support\ModuleField;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Generates a complete admin module (model, migration, factory, request, controller,
 * views, import, routes, permissions, translations, sidebar item and tests).
 *
 *   php artisan make:module Product --fields="name:string,price:decimal,notes:text?"
 *   php artisan make:module Article --pages --fields="title:string,body:text"
 */
class MakeModule extends Command
{
    protected $signature = 'make:module
        {name : Singular model name in StudlyCase, e.g. Product}
        {--pages : Generate separate create/edit pages instead of modal forms}
        {--fields=name:string : Comma separated name:type (add ? for optional). Types: string,text,integer,decimal,boolean,date,email}
        {--label-en= : Plural English label (default: derived from the name)}
        {--label-ar= : Plural Arabic label (default: the English label)}
        {--icon=bi-collection-fill : Bootstrap icon class for the sidebar item}
        {--force : Overwrite files that already exist}';

    protected $description = 'Generate a complete admin module in the "modal" or "pages" style';

    private Filesystem $files;

    /** @var array<int, ModuleField> */
    private array $fields = [];

    /** @var array<string, string> */
    private array $tokens = [];

    public function handle(Filesystem $files): int
    {
        $this->files = $files;

        try {
            $this->prepare();
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $created = $this->generateFiles();
        $this->registerRoutes();
        $this->registerPermissions();
        $this->registerSidebar();
        $this->registerTranslations();

        foreach ($created as $path) {
            $this->components->twoColumnDetail($path, '<fg=green>created</>');
        }

        $this->newLine();
        $this->components->info('Module generated. Next steps:');
        $this->line('  php artisan migrate');
        $this->line('  php artisan db:seed --class=PermissionSeeder   (gives the "admin" role the new permissions)');
        $this->line('  php artisan test --compact tests/Feature/'.$this->tokens['Models'].'Test.php');

        if ($this->option('label-ar') === null) {
            $this->components->warn('No --label-ar given: the Arabic labels use the English text. Edit lang/ar/lang.php.');
        }

        return self::SUCCESS;
    }

    private function prepare(): void
    {
        $name = $this->argument('name');

        if (! preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new InvalidArgumentException('The name must be a singular StudlyCase word, e.g. Product.');
        }

        $specs = array_filter(array_map('trim', explode(',', (string) $this->option('fields'))));
        $this->fields = ModuleField::parseMany(array_values($specs ?: ['name:string']));

        $plural = Str::plural($name);
        $models = Str::kebab($plural);
        $labelEn = $this->option('label-en') ?: Str::headline($plural);

        $first = $this->fields[0];
        $search = collect($this->fields)->first(fn (ModuleField $f) => $f->isSearchable());

        $shown = collect($this->fields)->reject(fn (ModuleField $f) => $f->type === 'text')->take(3)->values();

        $this->tokens = [
            'Model' => $name,
            'Models' => $plural,
            'models' => $models,
            'table' => Str::snake($plural),
            'perm' => $models,
            'labelKey' => Str::snake($plural),
            'labelEn' => $labelEn,
            'labelAr' => $this->option('label-ar') ?: $labelEn,
            'icon' => $this->option('icon'),
            'firstField' => $first->name,
            'searchColumn' => $search?->name ?? 'id',
            'importHint' => implode(', ', array_map(fn (ModuleField $f) => $f->name, $this->fields)),
            'headers' => $shown->map(fn (ModuleField $f) => '                            <th class="text-start">'.$f->label().'</th>')->implode("\n"),
            'columns' => $shown->map(fn (ModuleField $f) => "            {data: '{$f->name}', name: '{$f->name}'},")->implode("\n"),
            'exportHeadings' => "'ID', ".implode(', ', array_map(fn (ModuleField $f) => var_export($f->headline(), true), $this->fields)).", 'Status'",
            'exportRow' => '$row->id, '.implode(', ', array_map(fn (ModuleField $f) => '$row->'.$f->name, $this->fields)).', $row->is_active,',
            'factory' => implode("\n", array_map(fn (ModuleField $f) => '            '.$f->factoryLine(), $this->fields)),
            'rules' => implode("\n", array_map(fn (ModuleField $f) => '            '.$f->rule(), $this->fields)),
            'importMapping' => implode("\n", array_map(fn (ModuleField $f) => '            '.$f->importMapping(), $this->fields)),
            'inputs' => implode("\n\n", array_map(fn (ModuleField $f) => $f->formInput(), $this->fields)),
            'columnsMigration' => implode("\n", array_map(fn (ModuleField $f) => '            '.$f->migrationColumn(), $this->fields)),
            'casts' => $this->castsBlock(),
        ];
    }

    /**
     * @return array<int, string> relative paths of the created files
     */
    private function generateFiles(): array
    {
        $pages = (bool) $this->option('pages');
        $t = $this->tokens;
        $views = 'resources/views/admin/'.$t['models'];

        $map = [
            'app/Models/'.$t['Model'].'.php' => $this->render('model', ['casts' => $t['casts']]),
            'database/factories/'.$t['Model'].'Factory.php' => $this->render('factory'),
            'app/Http/Requests/'.$t['Model'].'Request.php' => $this->render('request'),
            'app/Imports/'.$t['Model'].'Import.php' => $this->render('import'),
            'app/Http/Controllers/Admin/'.$t['Models'].'Controller.php' => $this->render($pages ? 'controller.pages' : 'controller.modal'),
            'tests/Feature/'.$t['Models'].'Test.php' => $this->render('test', [
                'pagesTests' => $pages ? $this->render('test-pages') : '',
            ]),
            $views.'/form.blade.php' => $this->render('form'),
            $views.'/index.blade.php' => $this->indexView($pages),
        ];

        if ($pages) {
            $map[$views.'/create.blade.php'] = $this->render('create');
            $map[$views.'/edit.blade.php'] = $this->render('edit');
        }

        $migration = $this->migrationPath();
        if ($migration) {
            $map[$migration] = $this->render('migration', ['columns' => $t['columnsMigration']]);
        }

        $created = [];

        foreach ($map as $path => $contents) {
            if ($this->files->exists(base_path($path)) && ! $this->option('force')) {
                $this->components->warn("Skipped (exists): {$path}  — use --force to overwrite");

                continue;
            }

            $this->files->ensureDirectoryExists(dirname(base_path($path)));
            $this->files->put(base_path($path), $contents);
            $created[] = $path;
        }

        return $created;
    }

    private function migrationPath(): ?string
    {
        $table = $this->tokens['table'];

        foreach ($this->files->glob(database_path("migrations/*_create_{$table}_table.php")) as $existing) {
            $this->components->warn('Skipped (migration exists): '.basename($existing));

            return null;
        }

        return 'database/migrations/'.now()->format('Y_m_d_His')."_create_{$table}_table.php";
    }

    private function indexView(bool $pages): string
    {
        $t = $this->tokens;

        if ($pages) {
            return $this->render('index', [
                'addButton' => "<a href=\"{{route(\$route.'.create')}}\" class=\"btn btn-dark fw-bold\"><i class=\"ki-duotone ki-plus fs-2\"></i> {{ __('lang.add_new') }}</a>",
                'modals' => '',
                'modalScript' => '',
                'editFunction' => '',
            ]);
        }

        return $this->render('index', [
            'addButton' => '<a href="javascript:;" class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#kt_modal_add"><i class="ki-duotone ki-plus fs-2"></i> {{ __(\'lang.add_new\') }}</a>',
            'modals' => $this->files->get(base_path('stubs/module/modals.stub')),
            'modalScript' => "\n    bindCrudModalForm('#kt_modal_add_form', '#kt_modal_add', table);\n    bindCrudModalForm('#kt_modal_update_form', '#kt_modal_update', table);\n",
            'editFunction' => "\nfunction edit_item(id) {\n    loadCrudEditModal(\"{{ route(\$route.'.edit', '__ID__') }}\", id, '#kt_modal_update');\n}\n",
        ]);
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function render(string $stub, array $extra = []): string
    {
        $contents = $this->files->get(base_path("stubs/module/{$stub}.stub"));
        $replacements = [];

        foreach ($extra + $this->tokens as $key => $value) {
            $replacements["[[{$key}]]"] = $value;
        }

        return strtr($contents, $replacements);
    }

    private function castsBlock(): string
    {
        $casts = collect($this->fields)
            ->filter(fn (ModuleField $f) => $f->cast() !== null)
            ->map(fn (ModuleField $f) => "            '{$f->name}' => '{$f->cast()}',")
            ->implode("\n");

        if ($casts === '') {
            return '';
        }

        return "\n    protected function casts(): array\n    {\n        return [\n{$casts}\n        ];\n    }\n";
    }

    private function registerRoutes(): void
    {
        $t = $this->tokens;
        $pages = (bool) $this->option('pages');
        $file = base_path('routes/admin.php');
        $contents = $this->files->get($file);
        $controller = $t['Models'].'Controller';

        if (str_contains($contents, "{$controller}::class")) {
            $this->components->warn('Routes already registered, skipped.');

            return;
        }

        $perm = $t['perm'];
        $extra = $pages
            ? "            Route::get('/create', [{$controller}::class, 'create'])->name('create')->middleware('permission:{$perm} create');\n"
            : '';

        $block = <<<PHP
        // ── {$t['labelEn']} ──────────────────────────────────────────────────
        Route::name('{$t['models']}.')->prefix('{$t['models']}')->middleware('permission:{$perm} view')->group(function () {
            Route::get('/', [{$controller}::class, 'index'])->name('index');
            Route::get('/export', [{$controller}::class, 'export'])->name('export');
            Route::post('/import', [{$controller}::class, 'import'])->name('import')->middleware('permission:{$perm} create');
            Route::post('/delete', [{$controller}::class, 'destroy'])->name('delete')->middleware('permission:{$perm} delete');
{$extra}            Route::post('/store', [{$controller}::class, 'store'])->name('store')->middleware('permission:{$perm} create');
            Route::get('/edit/{id}', [{$controller}::class, 'edit'])->name('edit')->middleware('permission:{$perm} edit');
            Route::post('/update', [{$controller}::class, 'update'])->name('update')->middleware('permission:{$perm} edit');
        });

        // <modules:routes>
PHP;

        $contents = str_replace('        // <modules:routes>', $block, $contents);

        // import the controller after the last existing controller import
        $import = "use App\\Http\\Controllers\\Admin\\{$controller};";
        if (! str_contains($contents, $import)) {
            $contents = preg_replace('/^(use App\\\\Http\\\\Controllers\\\\Admin\\\\[A-Za-z]+;\R)(?!use App\\\\Http\\\\Controllers\\\\Admin\\\\)/m', '$1'.$import.PHP_EOL, $contents, 1);
        }

        $this->files->put($file, $contents);
    }

    private function registerPermissions(): void
    {
        $file = base_path('database/seeders/PermissionSeeder.php');
        $contents = $this->files->get($file);
        $perm = $this->tokens['perm'];

        if (str_contains($contents, "'{$perm} view'")) {
            $this->components->warn('Permissions already registered, skipped.');

            return;
        }

        $block = "// {$this->tokens['labelEn']}\n            '{$perm} view', '{$perm} create', '{$perm} edit', '{$perm} delete',\n\n            // <modules:permissions>";

        $this->files->put($file, str_replace('// <modules:permissions>', $block, $contents));
    }

    private function registerSidebar(): void
    {
        $file = base_path('resources/views/admin/layout/sidebar.blade.php');
        $contents = $this->files->get($file);
        $t = $this->tokens;

        if (str_contains($contents, "admin.{$t['models']}.index")) {
            $this->components->warn('Sidebar item already registered, skipped.');

            return;
        }

        $item = <<<BLADE
@can('{$t['perm']} view')
                <div class="menu-item">
                    <a class="menu-link {{ request()->routeIs('admin.{$t['models']}.*') ? 'active' : '' }}" href="{{route('admin.{$t['models']}.index')}}">
                        <span class="menu-icon"><i class="bi {$t['icon']}"></i></span>
                        <span class="menu-title">{{ __('lang.{$t['labelKey']}') }}</span>
                        <span class="menu-arrow"></span>
                    </a>
                </div>
                @endcan
                {{-- <modules:sidebar> --}}
BLADE;

        $this->files->put($file, str_replace('{{-- <modules:sidebar> --}}', $item, $contents));
    }

    private function registerTranslations(): void
    {
        $new = [
            'en' => [$this->tokens['labelKey'] => $this->tokens['labelEn']],
            'ar' => [$this->tokens['labelKey'] => $this->tokens['labelAr']],
        ];

        foreach ($this->fields as $field) {
            $new['en'][$field->name] = $field->headline();
            $new['ar'][$field->name] = $field->headline();
        }

        foreach ($new as $locale => $keys) {
            $file = base_path("lang/{$locale}/lang.php");
            $lang = require $file;

            foreach ($keys as $key => $value) {
                $lang[$key] ??= $value;
            }

            $out = "<?php\n\nreturn [\n";
            foreach ($lang as $key => $value) {
                $out .= '    '.var_export($key, true).' => '.var_export($value, true).",\n";
            }

            $this->files->put($file, $out."];\n");
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class CategoriesTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/en/admin/categories')->assertRedirect();
    }

    public function test_admin_without_permission_is_forbidden(): void
    {
        $admin = $this->createAdmin(['users view']);

        $this->actingAs($admin, 'admin')->get('/en/admin/categories')->assertForbidden();
    }

    public function test_list_page_and_datatable_data_are_returned(): void
    {
        $admin = $this->createAdmin();
        Category::factory()->count(3)->create();

        $this->actingAs($admin, 'admin')->get('/en/admin/categories')->assertOk();

        $this->actingAs($admin, 'admin')
            ->get('/en/admin/categories', $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_search_filters_the_list(): void
    {
        $admin = $this->createAdmin();
        Category::factory()->create(['name' => 'Alpha']);
        Category::factory()->create(['name' => 'Beta']);

        $this->actingAs($admin, 'admin')
            ->get('/en/admin/categories?search=Alp', $this->ajaxHeaders())
            ->assertJsonCount(1, 'data');
    }

    public function test_store_with_ajax_returns_json_and_saves(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/categories/store', ['name' => 'Books', 'is_active' => 'active'], $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('categories', ['name' => 'Books']);
    }

    public function test_store_validation_errors_are_returned_as_json(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/categories/store', ['is_active' => 'active'], $this->ajaxHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_edit_returns_the_form_and_update_saves(): void
    {
        $admin = $this->createAdmin();
        $category = Category::factory()->create(['name' => 'Old']);

        $this->actingAs($admin, 'admin')
            ->get('/en/admin/categories/edit/'.$category->id)
            ->assertOk()
            ->assertSee('Old');

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/categories/update', ['id' => $category->id, 'name' => 'New', 'is_active' => 'inactive'], $this->ajaxHeaders())
            ->assertOk();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'New', 'is_active' => 'inactive']);
    }

    public function test_bulk_delete_soft_deletes_records(): void
    {
        $admin = $this->createAdmin();
        $categories = Category::factory()->count(2)->create();

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/categories/delete', ['id' => $categories->pluck('id')->all()], $this->ajaxHeaders())
            ->assertOk()
            ->assertJson(['message' => 'success']);

        $this->assertSame(0, Category::count());
        $this->assertSame(2, Category::withTrashed()->count());
    }

    public function test_delete_requires_the_delete_permission(): void
    {
        $admin = $this->createAdmin(['categories view']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/categories/delete', ['id' => [$category->id]], $this->ajaxHeaders())
            ->assertForbidden();
    }

    public function test_import_creates_records_from_a_csv_file(): void
    {
        $admin = $this->createAdmin();
        $file = UploadedFile::fake()->createWithContent('categories.csv', "name,description\nOne,First\nTwo,Second\n");

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/categories/import', ['file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'One', 'description' => 'First']);
        $this->assertSame(2, Category::count());
    }

    public function test_export_downloads_a_file(): void
    {
        $admin = $this->createAdmin();
        Category::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get('/en/admin/categories/export')
            ->assertOk()
            ->assertDownload('categories.xlsx');
    }
}

<?php

namespace Tests\Feature;

use App\Models\CatalogImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    private User $vendorUser;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->vendorUser = User::factory()->create(['email_verified_at' => now()]);
        $this->vendorUser->assignRole('vendor');
        $vendor = Vendor::factory()->create([
            'user_id' => $this->vendorUser->id,
            'is_demo' => false,
            'status' => Vendor::STATUS_ACTIVE,
        ]);
        $this->store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Verified import store',
            'slug' => 'verified-import-store',
            'is_demo' => false,
            'status' => Store::STATUS_ACTIVE,
        ]);
        Category::create(['name' => 'Grocery', 'slug' => 'grocery', 'is_active' => true]);
    }

    public function test_vendor_can_add_a_product_manually_from_the_catalog_import_page(): void
    {
        $this->actingAs($this->vendorUser)
            ->get(route('vendor.catalog-imports.index'))
            ->assertOk()
            ->assertSee(__('No catalog file yet?'))
            ->assertSee(__('Add one product manually'))
            ->assertSee('href="'.route('vendor.products.create').'"', false);
    }

    public function test_csv_preview_imports_products_as_moderation_drafts(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'catalog.csv',
            "name,slug,description,sku,price,currency,stock,category_slug\nTea,local-tea,Loose tea,TEA-1,12.50,CDF,8,grocery\n",
        );

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.catalog-imports.preview'), [
                'store_id' => $this->store->id,
                'file' => $file,
            ])
            ->assertRedirect();

        $catalogImport = CatalogImport::query()->sole();
        $this->assertSame([], $catalogImport->rows[0]['errors']);

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.catalog-imports.confirm', $catalogImport))
            ->assertRedirect();

        $product = Product::query()->sole();
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
        $this->assertFalse($product->is_demo);
        $this->assertFalse(Product::query()->availableForPurchase()->whereKey($product->id)->exists());
        $this->assertSame(CatalogImport::STATUS_IMPORTED, $catalogImport->fresh()->status);
    }

    public function test_json_import_preview_reports_invalid_rows_and_cannot_create_products(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'catalog.json',
            json_encode([[
                'name' => 'Unpriced item',
                'description' => 'Missing price and category',
                'currency' => 'CDF',
                'stock' => 3,
            ]], JSON_THROW_ON_ERROR),
        );

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.catalog-imports.preview'), [
                'store_id' => $this->store->id,
                'file' => $file,
            ])
            ->assertRedirect();

        $catalogImport = CatalogImport::query()->sole();
        $this->assertNotEmpty($catalogImport->rows[0]['errors']);

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.catalog-imports.confirm', $catalogImport))
            ->assertSessionHasErrors('import');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_xlsx_files_are_parsed_into_a_validated_preview(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'somba-catalog-');
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['name', 'slug', 'description', 'sku', 'price', 'currency', 'stock', 'category_slug'],
            ['Honey', 'local-honey', 'Local honey', 'HON-1', '50.00', 'CDF', 4, 'grocery'],
        ]);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        $file = new UploadedFile(
            $path,
            'catalog.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            UPLOAD_ERR_OK,
            true,
        );

        try {
            $this->actingAs($this->vendorUser)
                ->post(route('vendor.catalog-imports.preview'), [
                    'store_id' => $this->store->id,
                    'file' => $file,
                ])
                ->assertRedirect();

            $this->assertSame([], CatalogImport::query()->sole()->rows[0]['errors']);
        } finally {
            @unlink($path);
        }
    }
}

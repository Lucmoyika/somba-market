<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Vendor;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendorApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_apply_for_seller_access_without_getting_vendor_permissions_early(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $category = $this->businessCategory();

        $this->actingAs($customer)
            ->post(route('customer.vendor-application.store'), [
                'name' => 'Marché du Centre',
                'phone' => '+243 970 000 000',
                'email' => 'marche@example.com',
                'description' => 'Une boutique de produits frais et locaux.',
                'store_name' => 'Boutique du Centre',
                'category_id' => $category->id,
                'city' => 'Kinshasa',
                'province' => 'Kinshasa',
                'commune' => 'Gombe',
                'neighborhood' => 'Centre-ville',
            ])
            ->assertRedirect(route('customer.vendor-application.create'));

        $vendor = Vendor::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(Vendor::STATUS_PENDING, $vendor->status);
        $this->assertSame('marche-du-centre-'.$customer->id, $vendor->slug);
        $this->assertDatabaseHas('stores', [
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Boutique du Centre',
            'status' => Store::STATUS_PENDING,
            'is_demo' => false,
        ]);
        $this->assertDatabaseHas('vendor_application_review_events', [
            'vendor_id' => $vendor->id,
            'actor_id' => $customer->id,
            'action' => 'submitted',
            'to_status' => Vendor::STATUS_PENDING,
        ]);
        $this->assertTrue($customer->fresh()->hasRole('customer'));
        $this->assertFalse($customer->fresh()->hasRole('vendor'));
        $this->actingAs($customer)
            ->get(route('customer.vendor-application.create'))
            ->assertOk()
            ->assertSee(__('Shop information'))
            ->assertSee(__('Prepare product drafts'));
    }

    public function test_customer_can_resubmit_an_application_after_updating_requested_information(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $vendor = Vendor::factory()->create([
            'user_id' => $customer->id,
            'status' => Vendor::STATUS_NEEDS_INFORMATION,
        ]);
        $category = $this->businessCategory();
        $store = $this->createStore($vendor, $category);

        $this->actingAs($customer)
            ->put(route('customer.vendor-application.update'), [
                'name' => $vendor->name,
                'phone' => '+243 970 000 000',
                'description' => 'Boutique de produits locaux et frais.',
                'store_name' => 'Boutique mise à jour',
                'category_id' => $category->id,
                'city' => 'Kinshasa',
                'province' => 'Kinshasa',
                'commune' => 'Gombe',
                'neighborhood' => 'Centre-ville',
            ])
            ->assertRedirect(route('customer.vendor-application.create'));

        $this->assertSame(Vendor::STATUS_PENDING, $vendor->fresh()->status);
        $this->assertSame($customer->email, $vendor->fresh()->email);
        $this->assertSame('Boutique mise à jour', $store->fresh()->name);
        $this->assertDatabaseHas('vendor_application_review_events', [
            'vendor_id' => $vendor->id,
            'actor_id' => $customer->id,
            'action' => 'resubmitted',
            'from_status' => Vendor::STATUS_NEEDS_INFORMATION,
            'to_status' => Vendor::STATUS_PENDING,
        ]);
    }

    public function test_candidate_products_are_owned_and_remain_unpublished_drafts(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $vendor = Vendor::factory()->create([
            'user_id' => $customer->id,
            'status' => Vendor::STATUS_PENDING,
        ]);
        $storeCategory = $this->businessCategory();
        $store = $this->createStore($vendor, $storeCategory);
        $productCategory = Category::query()->create([
            'name' => 'Alimentation',
            'slug' => 'alimentation',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('customer.vendor-application.products.store'), [
                'name' => 'Manioc frais',
                'category_id' => $productCategory->id,
                'price' => '2500',
                'stock' => 0,
            ])
            ->assertRedirect(route('customer.vendor-application.create'));

        $product = Product::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
        $this->assertFalse($product->is_demo);
        $this->assertFalse(Product::query()->availableForPurchase()->whereKey($product->id)->exists());

        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole(Role::findOrCreate('customer', 'web'));
        $this->actingAs($otherCustomer)
            ->put(route('customer.vendor-application.products.update', $product), [
                'name' => 'Modification interdite',
                'category_id' => $productCategory->id,
                'price' => '3000',
                'stock' => 2,
            ])
            ->assertNotFound();
    }

    public function test_private_application_documents_are_downloadable_only_by_authorized_administrators(): void
    {
        Storage::fake('vendor_private');
        Storage::fake('vendor_public');

        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $category = $this->businessCategory();

        $this->actingAs($customer)
            ->post(route('customer.vendor-application.store'), [
                'name' => 'Commerçant vérifiable',
                'phone' => '+243 970 000 000',
                'description' => 'Commerce local avec des produits vérifiables.',
                'store_name' => 'Épicerie locale',
                'category_id' => $category->id,
                'city' => 'Kinshasa',
                'province' => 'Kinshasa',
                'commune' => 'Gombe',
                'neighborhood' => 'Centre-ville',
                'identity_document' => UploadedFile::fake()->create('identity.pdf', 10, 'application/pdf'),
                'storefront_photo' => UploadedFile::fake()->image('shop.jpg'),
            ])
            ->assertRedirect(route('customer.vendor-application.create'));

        $privateAttachment = \App\Models\VendorApplicationAttachment::query()
            ->where('visibility', 'private')
            ->firstOrFail();
        $publicAttachment = \App\Models\VendorApplicationAttachment::query()
            ->where('visibility', 'public')
            ->firstOrFail();
        Storage::disk('vendor_private')->assertExists($privateAttachment->path);
        Storage::disk('vendor_public')->assertExists($publicAttachment->path);

        $previousPrivatePath = $privateAttachment->path;
        $this->actingAs($customer)
            ->put(route('customer.vendor-application.update'), [
                'name' => 'Commerçant vérifiable',
                'phone' => '+243 970 000 000',
                'description' => 'Commerce local avec des produits vérifiables.',
                'store_name' => 'Épicerie locale',
                'category_id' => $category->id,
                'city' => 'Kinshasa',
                'province' => 'Kinshasa',
                'commune' => 'Gombe',
                'neighborhood' => 'Centre-ville',
                'identity_document' => UploadedFile::fake()->create('identity-updated.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect(route('customer.vendor-application.create'));

        $this->assertNotNull($privateAttachment->fresh()->replaced_by);
        Storage::disk('vendor_private')->assertExists($previousPrivatePath);
        $privateAttachment = \App\Models\VendorApplicationAttachment::query()
            ->where('visibility', 'private')
            ->whereNull('replaced_by')
            ->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.vendor-applications.attachments.download', $privateAttachment))
            ->assertForbidden();

        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->givePermissionTo(Permission::findOrCreate('vendors.view', 'web'));
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get(route('admin.vendor-applications.attachments.download', $privateAttachment))
            ->assertOk();
        $this->get(route('vendors.show', $privateAttachment->vendor))
            ->assertOk()
            ->assertSee('Kinshasa')
            ->assertSee(__('Download private document'));
    }

    public function test_approving_a_seller_application_grants_vendor_access(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $vendor = Vendor::factory()->create([
            'user_id' => $customer->id,
            'status' => Vendor::STATUS_PENDING,
        ]);

        app(VendorService::class)->activate($vendor, $admin);

        $this->assertSame(Vendor::STATUS_ACTIVE, $vendor->fresh()->status);
        $this->assertTrue($customer->fresh()->hasRole('vendor'));
        $this->assertDatabaseHas('vendor_application_review_events', [
            'vendor_id' => $vendor->id,
            'actor_id' => $admin->id,
            'action' => 'approved',
            'from_status' => Vendor::STATUS_PENDING,
            'to_status' => Vendor::STATUS_ACTIVE,
        ]);
    }

    public function test_seller_application_page_requires_a_customer_account(): void
    {
        $this->get(route('customer.vendor-application.create'))
            ->assertRedirect(route('login'));
    }

    private function businessCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Produits frais',
            'slug' => 'produits-frais-'.uniqid(),
            'is_active' => true,
            'is_store_category' => true,
        ]);
    }

    private function createStore(Vendor $vendor, Category $category): Store
    {
        return $vendor->stores()->create([
            'category_id' => $category->id,
            'name' => 'Boutique de test',
            'slug' => 'boutique-de-test-'.uniqid(),
            'status' => Store::STATUS_PENDING,
            'city' => 'Kinshasa',
            'province' => 'Kinshasa',
            'commune' => 'Gombe',
            'neighborhood' => 'Centre-ville',
        ]);
    }
}

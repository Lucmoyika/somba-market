<?php

namespace Tests\Feature;

use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\Store;
use App\Models\StoreService;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerServiceBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private StoreService $service;

    private Vendor $vendor;

    private Store $store;

    private User $vendorUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ServiceCategorySeeder::class);
        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendor = Vendor::factory()->create(['status' => Vendor::STATUS_ACTIVE]);
        $this->vendorUser = $this->vendor->user;
        $this->vendorUser->assignRole('vendor');
        $this->store = Store::create([
            'vendor_id' => $this->vendor->id,
            'name' => 'Local tailor',
            'slug' => 'local-tailor',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $this->service = StoreService::create([
            'store_id' => $this->store->id,
            'category_id' => ServiceCategory::query()->where('slug', 'artisanat-et-couture')->value('id'),
            'name' => 'Clothing alterations',
            'slug' => 'clothing-alterations',
            'description' => 'Simple clothing adjustments.',
            'price' => null,
            'currency' => 'CDF',
            'status' => StoreService::STATUS_ACTIVE,
        ]);
    }

    public function test_vendor_can_publish_a_quote_based_service_for_an_owned_store(): void
    {
        $this->actingAs($this->vendorUser)
            ->withSession(['locale' => 'en'])
            ->get(route('vendor.services.index'))
            ->assertOk()
            ->assertSee('Your services');

        $this->get(route('vendor.services.create'))
            ->assertOk()
            ->assertSee('Service category');

        $this->post(route('vendor.services.store'), [
            'store_id' => $this->store->id,
            'category_id' => ServiceCategory::query()->where('slug', 'electricite')->value('id'),
            'name' => 'Home electrical repair',
            'description' => 'Installation and repairs.',
            'booking_mode' => 'quote',
            'pricing_type' => 'quote',
            'currency' => 'CDF',
        ])
            ->assertRedirect(route('vendor.services.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('store_services', [
            'store_id' => $this->store->id,
            'category_id' => ServiceCategory::query()->where('slug', 'electricite')->value('id'),
            'name' => 'Home electrical repair',
            'booking_mode' => 'quote',
            'pricing_type' => 'quote',
            'price' => null,
            'status' => StoreService::STATUS_ACTIVE,
        ]);
    }

    public function test_vendor_must_provide_a_price_for_direct_booking_services(): void
    {
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.services.store'), [
                'store_id' => $this->store->id,
                'category_id' => ServiceCategory::query()->where('slug', 'electricite')->value('id'),
                'name' => 'Fixed-price electrical inspection',
                'booking_mode' => 'direct',
                'pricing_type' => 'fixed',
                'currency' => 'CDF',
            ])
            ->assertSessionHasErrors('price');

        $this->assertDatabaseMissing('store_services', [
            'name' => 'Fixed-price electrical inspection',
        ]);
    }

    public function test_customer_can_browse_service_and_submit_a_request_pending_store_confirmation(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('services.index'))
            ->assertOk()
            ->assertSee('Clothing alterations')
            ->assertSee('Price confirmed by the store');

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->post(route('customer.services.bookings.store', $this->service), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'request_mode' => 'quote',
                'requested_for' => now()->addDay()->toDateString(),
                'service_address' => 'Goma centre',
                'notes' => 'Please confirm availability.',
            ])
            ->assertRedirect(route('customer.service-bookings.index'));

        $booking = ServiceBooking::query()->firstOrFail();
        $this->assertSame(ServiceBooking::STATUS_PENDING, $booking->status);
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame('quote', $booking->request_mode);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.service-bookings.index'))
            ->assertOk()
            ->assertSee('Clothing alterations')
            ->assertSee('Pending');
    }

    public function test_customer_and_vendor_can_exchange_private_service_booking_messages(): void
    {
        $booking = $this->customer->serviceBookings()->create([
            'store_service_id' => $this->service->id,
            'customer_name' => 'Aline Customer',
            'customer_phone' => '+243 900 000 001',
            'request_mode' => 'quote',
            'notes' => 'Please confirm your availability.',
            'status' => ServiceBooking::STATUS_PENDING,
        ]);
        $customerThread = route('customer.messages.service', $booking);
        $vendorThread = route('vendor.messages.service', $booking);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get($customerThread)
            ->assertOk()
            ->assertSee('Clothing alterations');

        $this->post($customerThread, ['body' => 'Can you visit this week?'])
            ->assertRedirect();

        $this->get(route('customer.messages.index'))
            ->assertOk()
            ->assertSee('Can you visit this week?');

        $vendorNotification = $this->vendorUser->notifications()->firstOrFail();
        $this->assertSame(parse_url($vendorThread, PHP_URL_PATH), $vendorNotification->data['url']);

        $this->actingAs($this->vendorUser)
            ->withSession(['locale' => 'en'])
            ->get(route('vendor.messages.index'))
            ->assertOk()
            ->assertSee('Can you visit this week?');

        $this->actingAs($this->vendorUser)
            ->withSession(['locale' => 'en'])
            ->get($vendorThread)
            ->assertOk()
            ->assertSee('Can you visit this week?');

        $this->assertNotNull($this->vendorUser->notifications()->firstOrFail()->read_at);

        $this->post($vendorThread, ['body' => 'Yes, I am available on Friday.'])
            ->assertRedirect();

        $customerNotification = $this->customer->notifications()->firstOrFail();
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.notifications.index'))
            ->assertOk();

        $this->get(route('customer.messages.index'))
            ->assertOk()
            ->assertSee('aria-label="Unread messages" title="Unread messages" class="rounded-full bg-orange-600 px-2 py-0.5 text-xs font-bold text-white">1</span>', false);

        $this->post(route('customer.notifications.read', $customerNotification))
            ->assertRedirect($customerThread);
        $this->assertNotNull($customerNotification->fresh()->read_at);

        $this->get($customerThread)
            ->assertOk()
            ->assertSee('Yes, I am available on Friday.');

        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');
        $this->actingAs($otherCustomer)
            ->get($customerThread)
            ->assertNotFound();

        $this->get(route('customer.messages.index'))
            ->assertOk()
            ->assertDontSee('Yes, I am available on Friday.');

        $this->assertDatabaseCount('marketplace_messages', 2);
    }

    public function test_homepage_displays_local_services_for_customers_to_discover(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Services across the DRC')
            ->assertSee('Clothing alterations')
            ->assertSee('Explore all services');
    }

    public function test_customer_can_save_and_remove_a_service_as_an_account_favorite(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->postJson(route('customer.favorites.store', ['service', $this->service->slug]))
            ->assertOk()
            ->assertJson(['saved' => true]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->customer->id,
            'favoritable_type' => StoreService::class,
            'favoritable_id' => $this->service->id,
        ]);

        $this->get(route('customer.favorites.index'))
            ->assertOk()
            ->assertSee('Clothing alterations')
            ->assertSee('Local tailor');
        $this->get(route('services.show', $this->service->slug))
            ->assertOk()
            ->assertSee('Remove from favorites');

        $this->deleteJson(route('customer.favorites.destroy', ['service', $this->service->slug]))
            ->assertOk()
            ->assertJson(['saved' => false]);
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $this->customer->id,
            'favoritable_id' => $this->service->id,
        ]);
    }

    public function test_direct_booking_keeps_the_service_price_as_a_request_snapshot(): void
    {
        $this->service->update([
            'booking_mode' => StoreService::MODE_DIRECT,
            'pricing_type' => 'fixed',
            'price' => 12500,
        ]);

        $this->actingAs($this->customer)
            ->post(route('customer.services.bookings.store', $this->service), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'request_mode' => 'direct',
                'requested_for' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('customer.service-bookings.index'));

        $booking = ServiceBooking::query()->firstOrFail();
        $this->assertSame('direct', $booking->request_mode);
        $this->assertSame('12500.00', $booking->unit_price);
        $this->assertSame('CDF', $booking->currency);

        $this->service->update(['price' => 20000]);
        $this->assertDatabaseHas('service_bookings', [
            'id' => $booking->id,
            'unit_price' => 12500,
            'currency' => 'CDF',
        ]);
    }

    public function test_vendor_can_quote_and_customer_can_accept_before_expiry(): void
    {
        $booking = $this->customer->serviceBookings()->create([
            'store_service_id' => $this->service->id,
            'customer_name' => 'Aline Customer',
            'customer_phone' => '+243 900 000 001',
            'request_mode' => 'quote',
            'notes' => 'Repair a leaking tap.',
            'status' => ServiceBooking::STATUS_PENDING,
        ]);

        $this->actingAs($this->vendorUser)
            ->withSession(['locale' => 'en'])
            ->get(route('vendor.service-bookings.index'))
            ->assertOk()
            ->assertSee('Repair a leaking tap.')
            ->assertSee('Send quote');

        $this->patch(route('vendor.service-bookings.respond', $booking), [
            'provider_amount' => 18000,
            'provider_currency' => 'CDF',
            'provider_message' => 'Includes materials and labour.',
            'quote_valid_until' => now()->addDays(3)->toDateString(),
        ])->assertRedirect(route('vendor.service-bookings.index'));

        $booking->refresh();
        $this->assertSame(ServiceBooking::STATUS_QUOTED, $booking->status);
        $this->assertSame('18000.00', $booking->provider_amount);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.service-bookings.index'))
            ->assertOk()
            ->assertSee('Includes materials and labour.')
            ->assertSee('Accept quote');

        $this->post(route('customer.service-bookings.accept-quote', $booking))
            ->assertRedirect(route('customer.service-bookings.index'));

        $this->assertDatabaseHas('service_bookings', [
            'id' => $booking->id,
            'status' => ServiceBooking::STATUS_ACCEPTED,
        ]);
    }

    public function test_service_catalog_filters_by_selected_province_and_category(): void
    {
        $this->service->store->update([
            'province' => 'Nord-Kivu',
            'city' => 'Goma',
        ]);
        $otherStore = Store::create([
            'vendor_id' => $this->service->store->vendor_id,
            'name' => 'Community repair shop',
            'slug' => 'community-repair-shop',
            'city' => 'Kinshasa',
            'province' => 'Kinshasa',
            'status' => Store::STATUS_ACTIVE,
        ]);
        StoreService::create([
            'store_id' => $otherStore->id,
            'category_id' => ServiceCategory::query()->where('slug', 'artisanat-et-couture')->value('id'),
            'name' => 'Phone repair',
            'slug' => 'phone-repair',
            'description' => 'Phone screen and battery repair.',
            'currency' => 'CDF',
            'status' => StoreService::STATUS_ACTIVE,
        ]);

        $this->withSession(['locale' => 'fr'])
            ->get(route('services.index', [
                'province' => 'Nord-Kivu',
                'category' => 'artisanat-et-couture',
            ]))
            ->assertOk()
            ->assertSee('Clothing alterations')
            ->assertSee('Nord-Kivu')
            ->assertDontSee('Phone repair');
    }

    public function test_service_catalog_detects_province_from_nearby_provider_coordinates(): void
    {
        $this->service->store->update([
            'province' => 'Nord-Kivu',
            'latitude' => -1.6792,
            'longitude' => 29.2228,
        ]);

        $this->withSession(['locale' => 'fr']);
        $this->post(route('services.location.store'), [
            'latitude' => -1.68,
            'longitude' => 29.22,
        ])->assertRedirect(route('services.index'));

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Goma')
            ->assertSee('Nord-Kivu')
            ->assertSee('Drapeau de la République démocratique du Congo')
            ->assertDontSee('name="province"', false)
            ->assertSee('Clothing alterations');
    }

    public function test_catalog_location_is_shared_with_the_service_catalog_and_detects_cities_beyond_goma(): void
    {
        $this->withSession(['locale' => 'en'])
            ->post(route('catalog.location.store'), [
                'latitude' => -4.325,
                'longitude' => 15.322,
            ])
            ->assertRedirect(route('home'));

        $this->assertSame(
            ['latitude' => -4.325, 'longitude' => 15.322],
            session('service_location'),
        );

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Kinshasa')
            ->assertSee('Flag of the Democratic Republic of the Congo')
            ->assertDontSee('name="province"', false);
    }

    public function test_guest_cannot_create_a_service_booking(): void
    {
        $this->post(route('customer.services.bookings.store', $this->service), [
            'customer_name' => 'Guest',
            'customer_phone' => '+243 900 000 001',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('service_bookings', 0);
    }

    public function test_customer_cannot_cancel_another_customers_booking(): void
    {
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');
        $booking = ServiceBooking::create([
            'store_service_id' => $this->service->id,
            'user_id' => $otherCustomer->id,
            'customer_name' => 'Other customer',
            'customer_phone' => '+243 900 000 002',
            'status' => ServiceBooking::STATUS_PENDING,
        ]);

        $this->actingAs($this->customer)
            ->post(route('customer.service-bookings.cancel', $booking))
            ->assertNotFound();

        $this->assertDatabaseHas('service_bookings', [
            'id' => $booking->id,
            'status' => ServiceBooking::STATUS_PENDING,
        ]);
    }
}

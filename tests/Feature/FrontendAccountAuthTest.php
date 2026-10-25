<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class FrontendAccountAuthTest extends TestCase
{
    use RefreshDatabase;

    private function guestCustomerWithOrder(): Customer
    {
        $customer = Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
        ]);

        Order::query()->create([
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => 'House 4, Mirpur',
            'status' => Order::STATUS_DELIVERED,
            'delivery_charge' => 60,
            'discount_type' => Order::DISCOUNT_NONE,
            'discount_value' => 0,
        ]);

        return $customer;
    }

    public function test_a_guest_on_account_is_sent_to_the_storefront_login(): void
    {
        $this->get(route('frontend.account.dashboard'))
            ->assertRedirect(route('frontend.account.login'));
    }

    public function test_a_guest_on_admin_still_goes_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_a_new_phone_creates_an_account_and_signs_in(): void
    {
        $this->post(route('frontend.account.register.store'), [
            'name' => 'Rina Akter',
            'phone' => '+8801992222098',
            'password' => 'secret-shop-1',
            'password_confirmation' => 'secret-shop-1',
        ])->assertRedirect(route('frontend.account.dashboard'));

        $customer = Customer::query()->firstOrFail();

        $this->assertSame('01992222098', $customer->phone);
        $this->assertTrue(Auth::guard('customer')->check());
        $this->assertSame($customer->id, Auth::guard('customer')->id());
    }

    public function test_signing_up_claims_an_existing_guest_customer_and_its_orders(): void
    {
        $customer = $this->guestCustomerWithOrder();

        $this->post(route('frontend.account.register.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'password' => 'secret-shop-1',
            'password_confirmation' => 'secret-shop-1',
        ])->assertRedirect(route('frontend.account.dashboard'));

        $this->assertSame(1, Customer::query()->count());
        $this->assertNotNull($customer->fresh()->password);

        $this->get(route('frontend.account.orders.index'))
            ->assertOk()
            ->assertSee('#000001')
            ->assertSee('Delivered');
    }

    public function test_a_phone_that_already_has_a_password_cannot_be_registered_again(): void
    {
        Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'password' => 'existing-secret',
        ]);

        $this->post(route('frontend.account.register.store'), [
            'name' => 'Someone Else',
            'phone' => '01992222098',
            'password' => 'secret-shop-1',
            'password_confirmation' => 'secret-shop-1',
        ])->assertSessionHasErrors('phone');

        $this->assertSame('Rina Akter', Customer::query()->firstOrFail()->name);
    }

    public function test_login_accepts_the_normalised_phone_and_logout_clears_the_session(): void
    {
        Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'password' => 'secret-shop-1',
        ]);

        $this->post(route('frontend.account.login.store'), [
            'phone' => '+8801992222098',
            'password' => 'secret-shop-1',
        ])->assertRedirect(route('frontend.account.dashboard'));

        $this->assertTrue(Auth::guard('customer')->check());

        $this->post(route('frontend.account.logout'))
            ->assertRedirect(route('frontend.account.login'));

        $this->assertFalse(Auth::guard('customer')->check());
    }

    public function test_a_wrong_password_is_generic_and_throttled(): void
    {
        Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'password' => 'secret-shop-1',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('frontend.account.login.store'), [
                'phone' => '01992222098',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('phone');
        }

        $this->post(route('frontend.account.login.store'), [
            'phone' => '01992222098',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('phone');
    }
}

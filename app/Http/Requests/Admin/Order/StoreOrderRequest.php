<?php

namespace App\Http\Requests\Admin\Order;

use App\Models\Courier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The number is stored the one way a number is written, so the same person ordering
     * twice finds their row instead of starting a second one. An address picked from the
     * customer's history counts as the address: the field beside the list is filled in by
     * script, and this keeps the form working when the script is not there.
     */
    protected function prepareForValidation(): void
    {
        $address = $this->input('address');

        $this->merge([
            'phone' => Customer::normalizePhone($this->input('phone')),
            'address' => filled($address) ? $address : $this->input('address_choice'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * A line carries the product and the variant, and the quantity the staff member
     * counted. Its name, sku and price are never taken from the form: they are read
     * from the catalog when the line is written.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],

            'status' => ['required', Rule::in(Order::statuses())],
            'delivery_charge' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'discount_type' => ['required', Rule::in(Order::discountTypes())],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'paid' => ['nullable', 'numeric', 'min:0', 'max:9999999'],

            'note' => ['nullable', 'string', 'max:1000'],

            'courier_id' => ['nullable', 'integer', Rule::exists('couriers', 'id')->where('active', true)],
            'recipient_city' => ['nullable', 'integer', 'min:1'],
            'recipient_zone' => ['nullable', 'integer', 'min:1'],
            'recipient_area' => ['nullable', 'integer', 'min:1'],
            'tracking_id' => ['nullable', 'string', 'max:64'],

            'items' => ['required', 'array', 'min:1', 'max:'.Order::MAX_ITEMS],
            // A line is a product picked from the catalog, or one the order already holds
            // whose product has since left it. The second is named by its own id.
            'items.*.id' => ['nullable', 'integer', Rule::exists('order_items', 'id')->where('order_id', $this->order()?->getKey() ?? 0)],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'items.*.variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * The order being edited, when the form is editing one.
     */
    protected function order(): ?Order
    {
        $order = $this->route('order');

        return $order instanceof Order ? $order : null;
    }

    /**
     * Checks that need the whole payload, not one field at a time.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->checkDiscount($validator);
                $this->checkLines($validator);
                $this->checkCourier($validator);
            },
        ];
    }

    /**
     * A percentage discount tops out at 100.
     */
    protected function checkDiscount(Validator $validator): void
    {
        if ($this->input('discount_type') === Order::DISCOUNT_PERCENT
            && (float) $this->input('discount_value') > 100) {
            $validator->errors()->add('discount_value', __('A percentage discount cannot be more than 100.'));
        }
    }

    /**
     * A line is a product picked from the catalog, or one the order already holds whose
     * product has since left it: without either, the row says nothing. A variant belongs
     * to the product it was picked under, and one order holds a product once — two lines
     * for the same variant are a quantity, not a second line.
     */
    protected function checkLines(Validator $validator): void
    {
        $seen = [];

        foreach ((array) $this->input('items', []) as $index => $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $variantId = (int) ($line['variant_id'] ?? 0);
            $storedId = (int) ($line['id'] ?? 0);

            if ($productId === 0 && $storedId === 0) {
                $validator->errors()->add("items.{$index}.product_id", __('Pick a product for this line.'));

                continue;
            }

            if ($variantId !== 0
                && (int) ProductVariant::query()->whereKey($variantId)->value('product_id') !== $productId) {
                $validator->errors()->add("items.{$index}.variant_id", __('That variant belongs to another product.'));

                continue;
            }

            // A line kept from the order is its own thing, so two of them never collide on
            // the product they no longer share.
            $key = $productId === 0 ? 'line-'.$storedId : $productId.'-'.$variantId;

            if (in_array($key, $seen, true)) {
                $validator->errors()->add("items.{$index}.quantity", __('This item is already on the order.'));

                continue;
            }

            $seen[] = $key;
        }
    }

    /**
     * A confirmed order with no parcel yet has to say who carries it, and a courier the
     * console books through needs the two things it will not book without. An order that is
     * already booked keeps its courier: a second booking is not a change of mind.
     */
    protected function checkCourier(Validator $validator): void
    {
        $shipment = $this->order()?->shipment;

        if ($shipment?->isBooked()) {
            if ($this->filled('courier_id') && (int) $this->input('courier_id') !== (int) $shipment->courier_id) {
                $validator->errors()->add('courier_id', __('This order is already booked with :name.', [
                    'name' => (string) $shipment->courier?->name,
                ]));
            }

            return;
        }

        if ($this->input('status') !== Order::STATUS_CONFIRMED && $this->input('status') !== Order::STATUS_SHIPPED) {
            return;
        }

        $courier = Courier::query()->find((int) $this->input('courier_id'));

        if ($courier === null) {
            // Confirmed is the promise to send something, so it names who carries it. A
            // shipped order may be a hand delivery: the picker is there, not required.
            if ($this->input('status') === Order::STATUS_CONFIRMED) {
                $validator->errors()->add('courier_id', __('Pick the courier that carries this order.'));
            }

            return;
        }

        if ($courier->isManual()) {
            return;
        }

        if (! $courier->isConfigured()) {
            $validator->errors()->add('courier_id', __(':name has no API credentials yet.', ['name' => $courier->name]));

            return;
        }

        if ($courier->isSteadfast()) {
            // The keys are all it needs and the address does the work. Its limits are its
            // own, and they are wider than Pathao's, so the same address can pass here and
            // fail there.
            if (mb_strlen((string) $this->input('phone')) !== 11) {
                $validator->errors()->add('phone', __('The courier needs an 11-digit phone number.'));

                return;
            }

            if (mb_strlen((string) $this->input('name')) > 100) {
                $validator->errors()->add('name', __('The courier takes a name of up to 100 characters.'));

                return;
            }

            if (mb_strlen(trim((string) $this->input('address'))) > 490) {
                $validator->errors()->add('address', __('The courier takes an address of up to 490 characters.'));

                return;
            }

            if (mb_strlen((string) $this->input('note')) > 480) {
                $validator->errors()->add('note', __('The courier takes a note of up to 480 characters.'));
            }

            return;
        }

        if (blank($this->input('recipient_city')) || blank($this->input('recipient_zone'))) {
            $validator->errors()->add('recipient_city', __('The courier needs a city and a zone.'));

            return;
        }

        if (mb_strlen((string) $this->input('phone')) !== 11) {
            $validator->errors()->add('phone', __('The courier needs an 11-digit phone number.'));

            return;
        }

        $characters = mb_strlen(trim((string) $this->input('address')));

        if ($characters < 10 || $characters > 220) {
            $validator->errors()->add('address', __('The courier takes an address of 10 to 220 characters.'));
        }
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => __('An order needs at least one item.'),
            'items.min' => __('An order needs at least one item.'),
            'items.max' => __('An order can hold :max items.', ['max' => Order::MAX_ITEMS]),
        ];
    }
}

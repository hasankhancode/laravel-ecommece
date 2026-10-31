<?php

namespace App\Http\Controllers\Api\V1\Admin\Concerns;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Slider;
use App\Models\TrackingIntegration;
use Illuminate\Support\Carbon;

trait SerializesAdminData
{
    /**
     * @return array<string, mixed>
     */
    protected function adminData(Admin $admin): array
    {
        $roles = $admin->roles()->get(['roles.id', 'roles.name', 'roles.slug']);

        return [
            'id' => $admin->getKey(),
            'name' => $admin->name,
            'position' => $admin->position,
            'email' => $admin->email,
            'roles' => $roles->map(fn ($role): array => [
                'id' => $role->getKey(),
                'name' => $role->name,
                'slug' => $role->slug,
            ])->values()->all(),
            'permissions' => $admin->permissionSlugs(),
            'is_super_admin' => $admin->isSuperAdmin(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function orderData(Order $order): array
    {
        $due = max((float) $order->total - (float) $order->paid, 0);

        $data = [
            'id' => $order->getKey(),
            'invoice' => '#'.str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT),
            'name' => $order->name,
            'phone' => $order->phone,
            'address' => $order->address,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'payment_method' => $order->payment_method,
            'note' => $order->note,
            'comments' => $order->comments,
            'subtotal' => (float) $order->subtotal,
            'delivery_charge' => (float) $order->delivery_charge,
            'discount_type' => $order->discount_type,
            'discount_value' => (float) $order->discount_value,
            'total' => (float) $order->total,
            'paid' => (float) $order->paid,
            'due' => $due,
            'printed' => (bool) $order->printed,
            'items_count' => $order->items->count(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];

        if ($order->relationLoaded('customer') && $order->customer !== null) {
            $data['customer'] = [
                'id' => $order->customer->getKey(),
                'name' => $order->customer->name,
                'phone' => $order->customer->phone,
            ];
        }

        if ($order->relationLoaded('items')) {
            $data['items'] = $order->items->map(fn ($item): array => [
                'id' => $item->getKey(),
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'name' => $item->name,
                'variant_name' => $item->variant_name,
                'sku' => $item->sku,
                'unit_price' => (float) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'total' => (float) $item->total,
            ])->values()->all();
        }

        if ($order->relationLoaded('shipment') && $order->shipment !== null) {
            $data['shipment'] = [
                'state' => $order->shipment->state,
                'courier_id' => $order->shipment->courier_id,
                'tracking_id' => $order->shipment->tracking_id,
                'courier' => $order->shipment->courier?->name,
                'city_id' => $order->shipment->city_id,
                'zone_id' => $order->shipment->zone_id,
                'area_id' => $order->shipment->area_id,
                'booked_at' => $order->shipment->created_at?->toIso8601String(),
            ];
        }

        if ($order->relationLoaded('statusHistories')) {
            $data['status_history'] = $order->statusHistories->map(fn ($history): array => [
                'from' => $history->from_status,
                'to' => $history->to_status,
                'at' => $history->created_at?->toIso8601String(),
                'admin' => $history->admin?->name,
            ])->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function productData(Product $product): array
    {
        $cover = $product->relationLoaded('images') ? $product->images->first() : $product->thumbnail();

        return [
            'id' => $product->getKey(),
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'category_id' => $product->category_id,
            'category_name' => $product->category?->name,
            'original_price' => (float) $product->original_price,
            'price' => (float) $product->price,
            'discount_type' => $product->discount_type,
            'discount_value' => (float) $product->discount_value,
            'is_discounted' => $product->isDiscounted(),
            'discount_percentage' => $product->discountPercentage(),
            'in_stock' => (bool) $product->in_stock,
            'free_delivery' => (bool) $product->free_delivery,
            'published' => (bool) $product->published,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'keywords' => $product->keywords,
            'image_url' => $cover !== null ? url($cover->url()) : null,
            'thumbnail_url' => $cover !== null ? url($cover->thumbUrl()) : null,
            'variants_count' => $product->variants_count ?? ($product->relationLoaded('variants') ? $product->variants->count() : null),
            'images' => $product->relationLoaded('images')
                ? $product->images->map(fn ($image): array => [
                    'id' => $image->getKey(),
                    'url' => url($image->url()),
                    'thumb_url' => url($image->thumbUrl()),
                ])->values()->all()
                : [],
            'variants' => $product->relationLoaded('variants')
                ? $product->variants->map(fn ($variant): array => [
                    'id' => $variant->getKey(),
                    'name' => $variant->name,
                    'option_values' => $variant->option_values,
                    'sku' => $variant->sku,
                    'price' => $variant->price !== null ? (float) $variant->price : null,
                    'selling_price' => (float) $variant->sellingPrice(),
                    'in_stock' => (bool) $variant->in_stock,
                ])->values()->all()
                : [],
            'created_at' => $product->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function categoryData(Category $category): array
    {
        return [
            'id' => $category->getKey(),
            'parent_id' => $category->parent_id,
            'name' => $category->name,
            'slug' => $category->slug,
            'status' => $category->status,
            'level_label' => $category->levelLabel(),
            'path' => $category->path(),
            'icon_url' => $category->iconUrl() !== null ? url($category->iconUrl()) : null,
            'products_count' => isset($category->products_count) ? (int) $category->products_count : null,
            'children' => $category->relationLoaded('children')
                ? $category->children->map(fn (Category $child): array => $this->categoryData($child))->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerData(Customer $customer): array
    {
        $lastOrderAt = $customer->last_order_at;

        return [
            'id' => $customer->getKey(),
            'name' => $customer->name,
            'phone' => $customer->phone,
            'orders_count' => (int) ($customer->orders_count ?? $customer->orderCount()),
            'lifetime_spend' => (float) ($customer->lifetime_spend ?? 0),
            'outstanding_due' => (float) ($customer->outstanding_due ?? 0),
            'last_order_at' => $lastOrderAt !== null
                ? Carbon::parse($lastOrderAt)->toIso8601String()
                : null,
            'created_at' => $customer->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function couponData(Coupon $coupon): array
    {
        return [
            'id' => $coupon->getKey(),
            'code' => $coupon->code,
            'name' => $coupon->name,
            'description' => $coupon->description,
            'discount_type' => $coupon->discount_type,
            'discount_value' => (float) $coupon->discount_value,
            'max_discount' => $coupon->max_discount !== null ? (float) $coupon->max_discount : null,
            'min_order_value' => $coupon->min_order_value !== null ? (float) $coupon->min_order_value : null,
            'scope' => $coupon->scope,
            'scope_label' => $coupon->scopeLabel(),
            'discount_label' => $coupon->discountLabel(),
            'usage_limit' => $coupon->usage_limit,
            'per_user_limit' => $coupon->per_user_limit,
            'used_count' => (int) $coupon->used_count,
            'starts_at' => $coupon->starts_at?->toIso8601String(),
            'ends_at' => $coupon->ends_at?->toIso8601String(),
            'status' => $coupon->status,
            'is_active' => $coupon->isActive(),
            'validity_label' => $coupon->validityLabel(),
            'usage_label' => $coupon->usageLabel(),
            'conditions_summary' => $coupon->conditionsSummary(),
            'product_ids' => $coupon->relationLoaded('products') ? $coupon->products->modelKeys() : [],
            'category_ids' => $coupon->relationLoaded('categories') ? $coupon->categories->modelKeys() : [],
            'created_at' => $coupon->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function sliderData(Slider $slider): array
    {
        return [
            'id' => $slider->getKey(),
            'image_url' => url($slider->imageUrl()),
            'mobile_url' => url($slider->mobileUrl()),
            'thumb_url' => url($slider->thumbUrl()),
            'link' => $slider->link,
            'status' => $slider->status,
            'position' => (int) $slider->position,
            'has_mobile_image' => $slider->hasMobileImage(),
            'created_at' => $slider->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function deliveryAreaData(DeliveryArea $area): array
    {
        return [
            'id' => $area->getKey(),
            'name' => $area->name,
            'charge' => (float) $area->charge,
            'description' => $area->description,
            'sort_order' => (int) $area->sort_order,
            'status' => $area->status,
            'is_active' => $area->isActive(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function pageData(Page $page): array
    {
        return [
            'id' => $page->getKey(),
            'slug' => $page->slug,
            'title' => $page->title,
            'content' => $page->content,
            'has_content' => $page->hasContent(),
            'updated_at' => $page->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function trackingData(TrackingIntegration $integration): array
    {
        return [
            'id' => $integration->getKey(),
            'platform' => $integration->platform,
            'platform_label' => $integration->platformLabel(),
            'name' => $integration->name,
            'identifier' => $integration->identifier,
            'identifier_label' => $integration->identifierLabel(),
            'active' => $integration->isActive(),
            'server_side' => (bool) $integration->server_side,
            'has_token' => $integration->hasToken(),
            'masked_token' => $integration->maskedToken(),
            'token_label' => $integration->tokenLabel(),
            'test_event_code' => $integration->test_event_code,
            'created_at' => $integration->created_at?->toIso8601String(),
        ];
    }
}

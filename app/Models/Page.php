<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'content'])]
class Page extends Model
{
    /**
     * The pages the shop has, in the order the console lists them. The set is fixed: a page
     * is never created or removed from the console, only written.
     *
     * @var array<string, string>
     */
    public const array PAGES = [
        'delivery-policy' => 'Delivery Policy',
        'privacy-policy' => 'Privacy Policy',
        'return-policy' => 'Return Policy',
        'about-us' => 'About Us',
    ];

    /**
     * Whether the body has been written yet.
     */
    public function hasContent(): bool
    {
        return filled($this->content);
    }
}

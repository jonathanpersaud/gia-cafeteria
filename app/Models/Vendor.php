<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'contact_name', 'contact_email', 'contact_phone', 'address', 'started_on', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'started_on' => 'date'];
    }

    public function counters(): HasMany
    {
        return $this->hasMany(Counter::class);
    }

    public function quickSaleItems(): HasMany
    {
        return $this->hasMany(QuickSaleItem::class)->where('is_active', true)->orderBy('sort_order');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

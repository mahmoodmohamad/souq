<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_en', 'city', 'cost', 'free_over', 'min_days', 'max_days', 'is_active'];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'free_over' => 'decimal:2',
            'is_active' => 'boolean',
            'min_days' => 'integer',
            'max_days' => 'integer',
        ];
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' ? ($this->name_en ?: $this->name) : $this->name;
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function costFor(float $subtotal): float
    {
        if ($this->free_over !== null && $subtotal >= (float) $this->free_over) {
            return 0.0;
        }

        return (float) $this->cost;
    }
}

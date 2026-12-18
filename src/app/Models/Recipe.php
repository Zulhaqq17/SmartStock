<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $fillable = ['recipe_name', 'output_unit', 'yield_quantity', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'yield_quantity' => 'decimal:2'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(ProductionPlan::class);
    }
}

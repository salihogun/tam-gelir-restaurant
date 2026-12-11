<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Genel yemek kategorileri (Ana Yemekler, Tatlılar...). Yönetimi admin panelinde.
 */
class Category extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

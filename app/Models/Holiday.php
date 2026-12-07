<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['date', 'name', 'type'];

    protected $attributes = ['type' => 'holiday'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }
}

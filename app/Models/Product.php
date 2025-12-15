<?php

namespace App\Models;

use Illuminate\Support\Str;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'stock',
        'price',
        'is_active',
        // 'image',
        'barcode',
        'description',
                   'pengguna_id',      
               'tgl_transaksi',  
        'team_id',
    ];

protected static function booted()
{
    parent::booted();

    // Global scope: filter by team
    static::addGlobalScope('team', function (Builder $builder) {
        if ($team = Filament::getTenant()) {
            $builder->where('team_id', $team->id);
        }
    });

    // Saat membuat produk baru
    static::creating(function ($product) {
        if (empty($product->slug)) {
            $product->slug = self::generateUniqueSlug($product->name);
        }

        $product->team_id = Filament::getTenant()?->id;
        $product->pengguna_id = Filament::auth()?->user()?->id;
        $product->tgl_transaksi = now();
    });

    // Saat mengubah nama produk, perbarui slug juga
    static::updating(function ($product) {
        if ($product->isDirty('name')) {
            $product->slug = self::generateUniqueSlug($product->name);
        }
    });
}

    // protected $appends = ['image_url'];


    // public function category(): BelongsTo
    // {
    //     return $this->belongsTo(Category::class);
    // }

public static function generateUniqueSlug(string $name): string
{
    $slug = \Str::slug($name);
    $originalSlug = $slug;
    $counter = 1;

    while (self::where('slug', $slug)->exists()) {
        $slug = $originalSlug . '-' . $counter++;
    }

    return $slug;
}


    // public function getImageUrlAttribute()
    // {
    //     return $this->image ? url('storage/'. $this->image) : null;
    // }

    public function scopeSearch($query, $value)
    {
        $query->where("name", "like", "%{$value}%");
    }

    public function orderProducts(): HasMany
    {
        return $this->hasMany(OrderProduct::class);
    }

public function category(): BelongsTo
{
    return $this->belongsTo(Category::class)->withDefault();
}


    public function team(): BelongsTo
{
    return $this->belongsTo(Team::class);
}

public function getInfoLoginAttribute(): string
{
    $nama = strtoupper($this->pengguna?->name ?? 'TIDAK DIKETAHUI');

    $tanggal = $this->tgl_transaksi
        ? \Carbon\Carbon::parse($this->tgl_transaksi)->translatedFormat('l, d/m/Y')
        : '-';

    $jam = $this->tgl_transaksi
        ? \Carbon\Carbon::parse($this->tgl_transaksi)->format('H:i')
        : '--:--';

    return <<<HTML
        <div class="text-xs leading-tight space-y-0.5">
            <div>👤 <span class="font-medium">{$nama}</span></div>
            <div>📅 {$tanggal}</div>
            <div>⏰ {$jam}</div>
        </div>
    HTML;
}

    public function pengguna()
{
    return $this->belongsTo(User::class, 'pengguna_id');
}

}

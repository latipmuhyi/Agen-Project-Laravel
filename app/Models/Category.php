<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;




class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        // 'image',
        'is_active',
        'description',
                'team_id',
                'pengguna_id',
                'tgl_transaksi',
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

    // Saat membuat kategori baru
    static::creating(function ($category) {
        if (empty($category->slug)) {
            $category->slug = self::generateUniqueSlug($category->name);
        }

        $category->team_id = Filament::getTenant()?->id;
        $category->pengguna_id = Filament::auth()?->user()?->id;
        $category->tgl_transaksi = now();
    });

    // Saat mengubah nama kategori, perbarui slug juga
    static::updating(function ($category) {
        if ($category->isDirty('name')) {
            $category->slug = self::generateUniqueSlug($category->name);
        }
    });
}


    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

public static function generateUniqueSlug(string $name): string
{
    $slug = Str::slug($name);
    $originalSlug = $slug;
    $counter = 1;

    while (self::where('slug', $slug)->exists()) {
        $slug = $originalSlug . '-' . $counter++;
    }

    return $slug;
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\MustBeActive;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\AsEncryptedString;
use Illuminate\Support\Facades\Hash;



class Customer extends Authenticatable
{
    //
    use SoftDeletes;

    use HasRoles, HasApiTokens;
    //MustBeActive

    protected $guard_name = 'customer';
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_enc',
        'logo',
        'logo_public_id',
        'header_template_id',
        'product_template_id',
        'cta_button_active',
        'cta_button_text',
        'descriptions_page_button_active',
        'descriptions_page_button_text',
        'username',
        'userphone',
        'phone_number',
        'business_name',
        'business_tagline',
        'google_map_url',
        'whatsapp_number',
        'instagram_id',
        'youtube_url',
        'admin_id',
        'pin_home_title',
        'google_site_verification_token',
        'pin_home_title_status'
    ];

    protected $casts = [
        'cta_button_active' => 'boolean',
        'descriptions_page_button_active' => 'boolean',
        'pin_home_title_status' => 'boolean',
        'password_enc' => 'encrypted',
    ];

    protected $hidden = ['password', 'remember_token', 'password_enc'];



    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function headerTemplate()
    {
        return $this->belongsTo(HeaderTemplate::class);
    }

    public function productTemplate()
    {
        return $this->belongsTo(ProductTemplate::class);
    }

    public function bannerImages()
    {
        return $this->hasMany(BannerImage::class);
    }





    public function setPasswordAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['password'] = null;
            $this->attributes['password_enc'] = null;
            return;
        }

        if ($this->looksHashed($value)) {
            // already hashed: keep hash, don't touch enc (no plain available)
            $this->attributes['password'] = $value;
        } else {
            // plain: hash + mirror into enc (will be auto-encrypted by cast)
            $this->attributes['password']     = Hash::make($value);
            $this->attributes['password_enc'] = $value;
        }
    }

    public function setPasswordPlainAttribute($plain): void
    {
        if ($plain !== null && $plain !== '') {
            $this->attributes['password']     = Hash::make($plain);
            $this->attributes['password_enc'] = $plain; // auto-encrypted by cast
        }
    }

    protected function looksHashed(string $value): bool
    {
        return str_starts_with($value, '$2y$')     // bcrypt
            || str_starts_with($value, '$argon2i$')
            || str_starts_with($value, '$argon2id$');
    }

    public function getPlainPasswordForAdmin(): ?string
    {
        return $this->password_enc; // auto-decrypted by 'encrypted' cast
    }


}

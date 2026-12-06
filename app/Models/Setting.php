<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** @var array<string, mixed>|null */
    protected static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all_values();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => is_null($value) ? null : (string) $value]);
        static::$cache = null;
    }

    /**
     * @return array<string, string|null>
     */
    public static function all_values(): array
    {
        if (static::$cache === null) {
            static::$cache = static::query()->pluck('value', 'key')->all();
        }

        return static::$cache;
    }

    public static function flushCache(): void
    {
        static::$cache = null;
    }

    public static function defaults(): array
    {
        return [
            'restaurant_name' => 'Nile View Restaurant',
            'restaurant_name_ar' => 'مطعم نايل فيو',
            'restaurant_address' => '12 Corniche El Nil, Cairo',
            'restaurant_address_ar' => '١٢ كورنيش النيل، القاهرة',
            'restaurant_phone' => '02 2555 0100',
            'restaurant_email' => 'hello@nileview.test',
            'restaurant_tax_number' => 'GST-100-200-300',
            'currency' => 'EGP',
            'tax_percent' => '5',
            'service_percent' => '10',
            'receipt_footer' => 'Thank you! Visit again',
            'receipt_footer_ar' => 'شكراً لزيارتكم، نتشرف بكم دائماً',
        ];
    }
}

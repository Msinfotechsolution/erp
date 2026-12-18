<?php

namespace App\Models\Kl;

use Illuminate\Database\Eloquent\Model;

class KlLabSetting extends Model
{
    protected $fillable = ['lab_name','tagline','address','phone','email','website','logo_path','seal_path','signature_path','default_gst_percent','gst_enabled','gstin','invoice_prefix','smtp_host','smtp_port','smtp_username','smtp_password','smtp_encryption','mail_from_address','mail_from_name'];

    protected $hidden = ['smtp_password'];

    public static function current(): self
    {
        return self::first() ?? self::create([
            'lab_name'=>'Chendur Foods',
            'tagline'=>'PURE | HEALTHY | DELICIOUS',
            'address'=>'Ariyamangalam, Tiruchirappalli, Tamil Nadu',
            'phone'=>'0431-2456789',
            'email'=>'chendurfoods@example.com',
            'website'=>'',
        ]);
    }
}

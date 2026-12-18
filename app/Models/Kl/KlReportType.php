<?php

namespace App\Models\Kl;

use App\Models\Concerns\DemoScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlReportType extends Model
{
    use DemoScoped, SoftDeletes;

    protected $fillable = ['name','title','quantity_label','default_nature_of_sample','default_remarks','default_notes','visible_fields','active','show_specification','custom_columns','table_columns','is_demo'];
    protected $casts = ['visible_fields'=>'array','active'=>'boolean','show_specification'=>'boolean','custom_columns'=>'array','table_columns'=>'array','is_demo'=>'boolean'];

    public function parameters(): HasMany
    {
        return $this->hasMany(KlParameter::class, 'report_type_id')->orderBy('display_order');
    }

    public function activeParameters(): HasMany
    {
        return $this->hasMany(KlParameter::class, 'report_type_id')->where('active', true)->orderBy('display_order');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(KlReport::class, 'report_type_id');
    }

    /**
     * Detect "Specification" column labels, tolerating case, spacing and common typos
     * (e.g. SPECIFICATION, SECIFICATION, SPESIFICATION).
     */
    public static function isSpecificationLabel($label): bool
    {
        $norm = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $label));
        if ($norm === '') {
            return false;
        }

        $target = 'SPECIFICATION';
        if ($norm === $target || $norm === 'SPECIFICATIONS') {
            return true;
        }
        if (str_starts_with($norm, 'SPECIF')) {
            return true;
        }
        if (abs(strlen($norm) - strlen($target)) > 3) {
            return false;
        }

        return levenshtein($norm, $target) <= 2;
    }

    /**
     * Return table columns normalised so that a custom column named like
     * "Specification" behaves as the system specification column (and therefore
     * shows the parameter's default specification value in reports).
     */
    public function getTableColumnsAttribute($value)
    {
        $cols = is_array($value) ? $value : (json_decode((string) $value, true) ?: []);
        if (!is_array($cols) || empty($cols)) {
            return $cols;
        }

        $hasSpec = false;
        foreach ($cols as $c) {
            if (($c['key'] ?? '') === 'specification') {
                $hasSpec = true;
                break;
            }
        }

        $out = [];
        foreach ($cols as $c) {
            $type = $c['type'] ?? '';
            if ($type === 'custom' && static::isSpecificationLabel($c['label'] ?? '')) {
                if ($hasSpec) {
                    continue;
                }
                $hasSpec = true;
                $c['key'] = 'specification';
                $c['type'] = 'system';
            }
            $out[] = $c;
        }

        return $out;
    }
}

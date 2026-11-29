<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IdCardTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'id_card_templates';

    protected $fillable = [
        'name',
        'title',
        'template',
        'role',
        'applicable_user',
        'layout',
        'page_layout_width',
        'page_layout_height',
        'background_image',
        'photo_width',
        'photo_height',
        'photo_x_offset',
        'photo_y_offset',
        'photo_item_color',
        'photo_radius_mode',
        'photo_radius_top_left',
        'photo_radius_top_right',
        'photo_radius_bottom_right',
        'photo_radius_bottom_left',
        'photo_radius_linked',
        'theme_palette',
        'color_cardholder_name',
        'color_field_labels',
        'color_field_values',
        'color_school_name',
        'spacing_top',
        'spacing_bottom',
        'spacing_left',
        'spacing_right',
        'logo',
        'signature',
        'enable_admission_no',
        'enable_name',
        'enable_class',
        'enable_father_name',
        'enable_mother_name',
        'enable_address',
        'enable_dob',
        'enable_blood_group',
        'enable_phone_number',
        'enable_id_no',
        'enable_qr_code',
        'slot_punch',
        'field_positions',
        'back_side_content',
        'status',
    ];

    protected $casts = [
        'page_layout_width'          => 'float',
        'page_layout_height'         => 'float',
        'photo_width'                => 'float',
        'photo_height'               => 'float',
        'photo_x_offset'             => 'integer',
        'photo_y_offset'             => 'integer',
        'photo_radius_top_left'      => 'integer',
        'photo_radius_top_right'     => 'integer',
        'photo_radius_bottom_right'  => 'integer',
        'photo_radius_bottom_left'   => 'integer',
        'photo_radius_linked'        => 'boolean',
        'spacing_top'                => 'float',
        'spacing_bottom'             => 'float',
        'spacing_left'               => 'float',
        'spacing_right'              => 'float',
        'enable_admission_no'        => 'boolean',
        'enable_name'                => 'boolean',
        'enable_class'               => 'boolean',
        'enable_father_name'         => 'boolean',
        'enable_mother_name'         => 'boolean',
        'enable_address'             => 'boolean',
        'enable_dob'                 => 'boolean',
        'enable_blood_group'         => 'boolean',
        'enable_phone_number'        => 'boolean',
        'enable_id_no'               => 'boolean',
        'enable_qr_code'             => 'boolean',
        'slot_punch'                 => 'boolean',
        'status'                     => 'boolean',
        'field_positions'            => 'array',
        'back_side_content'          => 'array',
    ];

    protected $appends = [
        'dimensions',
        'background_image_url',
        'logo_url',
        'signature_url',
    ];

    /**
     * Keep title and name synchronized for full backward compatibility
     */
    public function getTitleAttribute($value)
    {
        return $value ?: $this->attributes['name'] ?? '';
    }

    public function setTitleAttribute($value)
    {
        $this->attributes['title'] = $value;
        if (empty($this->attributes['name'])) {
            $this->attributes['name'] = $value;
        }
    }

    public function getDimensionsAttribute()
    {
        $w = (float) ($this->page_layout_width ?: 57);
        $h = (float) ($this->page_layout_height ?: 89);
        // Format nicely without trailing zeros if whole
        $wFormatted = $w == (int)$w ? (int)$w : $w;
        $hFormatted = $h == (int)$h ? (int)$h : $h;
        return "{$wFormatted} × {$hFormatted} MM";
    }

    public function getBackgroundImageUrlAttribute()
    {
        if (!$this->background_image) {
            return null;
        }
        if (filter_var($this->background_image, FILTER_VALIDATE_URL)) {
            return $this->background_image;
        }
        return url('storage/' . ltrim($this->background_image, '/'));
    }

    public function getLogoUrlAttribute()
    {
        if (!$this->logo) {
            return null;
        }
        if (filter_var($this->logo, FILTER_VALIDATE_URL)) {
            return $this->logo;
        }
        return url('storage/' . ltrim($this->logo, '/'));
    }

    public function getSignatureUrlAttribute()
    {
        if (!$this->signature) {
            return null;
        }
        if (filter_var($this->signature, FILTER_VALIDATE_URL)) {
            return $this->signature;
        }
        return url('storage/' . ltrim($this->signature, '/'));
    }
}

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
        'enable_signature',
        'slot_punch',
        'field_positions',
        'element_colors',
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
        'enable_signature'           => 'boolean',
        'slot_punch'                 => 'boolean',
        'status'                     => 'boolean',
        'field_positions'            => 'array',
        'element_colors'             => 'array',
        'back_side_content'          => 'array',
    ];

    protected $appends = [
        'dimensions',
        'background_image_url',
        'logo_url',
        'signature_url',
        'designer_config',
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

    /**
     * Format template into the exact IDCardConfig shape expected by the React designer.
     */
    public function getDesignerConfigAttribute(): array
    {
        return [
            'id'              => $this->id,
            'title'           => $this->title ?: $this->name,
            'layout'          => strtolower($this->layout ?: 'portrait'),
            'bgImage'         => $this->background_image_url,
            'applicableUser'  => $this->applicable_user ?: ($this->role ?: 'Student'),
            'pageWidth'       => (float) ($this->page_layout_width ?: 57),
            'pageHeight'      => (float) ($this->page_layout_height ?: 89),
            'photoStyle'      => $this->photo_radius_mode ?: 'round',
            'photoRadius'     => [
                'topLeft'     => (int) ($this->photo_radius_top_left ?? 50),
                'topRight'    => (int) ($this->photo_radius_top_right ?? 50),
                'bottomRight' => (int) ($this->photo_radius_bottom_right ?? 50),
                'bottomLeft'  => (int) ($this->photo_radius_bottom_left ?? 50),
                'isLinked'    => (bool) ($this->photo_radius_linked ?? true),
            ],
            'userPhotoWidth'  => (float) ($this->photo_width ?: 21),
            'userPhotoHeight' => (float) ($this->photo_height ?: 21),
            'elementPositions'=> $this->field_positions ?? new \stdClass(),
            'elementColors'   => $this->element_colors ?? new \stdClass(),
            'textColors'      => [
                'primaryText'     => $this->color_cardholder_name ?: '#12255d',
                'labelColor'      => $this->color_field_labels ?: '#2b3658',
                'valueColor'      => $this->color_field_values ?: '#1f2937',
                'headerTextColor' => $this->color_school_name ?: '#ffffff',
            ],
            'spacing'         => [
                'top'    => (float) ($this->spacing_top ?? 2.5),
                'bottom' => (float) ($this->spacing_bottom ?? 2.5),
                'left'   => (float) ($this->spacing_left ?? 3),
                'right'  => (float) ($this->spacing_right ?? 3),
            ],
            'signature'       => $this->signature_url,
            'logo'            => $this->logo_url,
            'fields'          => [
                'signature'   => (bool) ($this->enable_signature ?? true),
                'admissionNo' => (bool) $this->enable_admission_no,
                'name'        => (bool) ($this->enable_name ?? true),
                'class'       => (bool) $this->enable_class,
                'fatherName'  => (bool) ($this->enable_father_name ?? true),
                'motherName'  => (bool) $this->enable_mother_name,
                'address'     => (bool) $this->enable_address,
                'dob'         => (bool) ($this->enable_dob ?? true),
                'bloodGroup'  => (bool) $this->enable_blood_group,
                'phone'       => (bool) ($this->enable_phone_number ?? true),
                'idNo'        => (bool) ($this->enable_id_no ?? true),
                'qrCode'      => (bool) $this->enable_qr_code,
            ],
        ];
    }
}

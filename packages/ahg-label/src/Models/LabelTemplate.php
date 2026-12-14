<?php

/**
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @copyright Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgLabel\Models;

use Illuminate\Database\Eloquent\Model;

class LabelTemplate extends Model
{
    protected $table = 'label_template';

    public $timestamps = true;

    protected $guarded = [];

    protected $casts = [
        'columns' => 'integer',
        'rows' => 'integer',
        'label_width_mm' => 'float',
        'label_height_mm' => 'float',
        'margin_mm' => 'float',
        'gutter_mm' => 'float',
        'font_size_pt' => 'integer',
        'show_title' => 'boolean',
        'show_identifier' => 'boolean',
        'show_repository' => 'boolean',
        'show_barcode' => 'boolean',
        'show_qr' => 'boolean',
        'is_default' => 'boolean',
    ];

    /*
     * The codes the label code acts on (code => fallback label): a CSS page
     * size, the field a barcode is read from, what the QR holds. The Dropdown
     * Manager (label_page_size, label_barcode_source, label_qr_target) names,
     * orders and switches them; see options().
     */
    public const PAGE_SIZES = ['A4' => 'A4', 'Letter' => 'Letter'];
    public const BARCODE_SOURCES = ['identifier' => 'Identifier', 'accession' => 'Accession number', 'call_number' => 'Call number', 'isbn' => 'ISBN'];
    public const QR_TARGETS = ['url' => 'Record page address', 'identifier' => 'Same code as the barcode'];

    /** Form options for the three code lists, from the Dropdown Manager. */
    public static function options(): array
    {
        return [
            'pageSizes' => \AhgCore\Support\DropdownOptions::known('label_page_size', self::PAGE_SIZES),
            'barcodeSources' => \AhgCore\Support\DropdownOptions::known('label_barcode_source', self::BARCODE_SOURCES),
            'qrTargets' => \AhgCore\Support\DropdownOptions::known('label_qr_target', self::QR_TARGETS),
        ];
    }

    /** The default template, or the first available, or null. */
    public static function resolveDefault(): ?self
    {
        return static::query()->where('is_default', 1)->first()
            ?? static::query()->orderBy('id')->first();
    }
}

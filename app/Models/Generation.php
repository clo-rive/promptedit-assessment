<?php

namespace App\Models;

use Database\Factories\GenerationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property string $prompt
 * @property string $size
 * @property string $quality
 * @property array|null $urls
 * @property array|null $reference_images
 * @property string $status
 * @property string|null $pixelforge_id
 * @property float|null $estimation_min
 * @property float|null $estimation_max
 * @property array|null $rates
 * @property array|null $usage
 * @property int|null $supplier_cost_nanodollars
 * @property int|null $billed_amount_nanodollars
 * @property string|null $error
 * @property string|null $image
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable([
    'user_id',
    'uuid',
    'prompt',
    'size',
    'quality',
    'urls',
    'status',
    'pixelforge_id',
    'estimation_min',
    'estimation_max',
    'rates',
    'usage',
    'supplier_cost_nanodollars',
    'billed_amount_nanodollars',
    'error',
    'image',
    'image_url_expires_at',
    'completed_at',
])]
class Generation extends Model
{
    protected $appends = ['reference_images'];

    /** @use HasFactory<GenerationFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REJECTED = 'rejected';

    public static array $statuses = [
        self::STATUS_PENDING,
        self::STATUS_QUEUED,
        self::STATUS_PROCESSING,
        self::STATUS_SUCCEEDED,
        self::STATUS_FAILED,
        self::STATUS_REJECTED,
    ];

    protected function casts(): array
    {
        return [
            'urls' => 'array',
            'rates' => 'array',
            'usage' => 'array',
            'error' => 'array',
            'image_url_expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected function referenceImages(): Attribute
    {
        return Attribute::make(
            get: fn (): ?array => $this->urls,
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

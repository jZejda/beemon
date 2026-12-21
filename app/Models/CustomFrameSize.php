<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Vlastní rámková míra, nebo příznak oblíbené u výchozí (preset).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string|null $preset
 * @property string|null $name
 * @property string|null $width
 * @property string|null $height
 * @property bool $favorite
 */
#[Fillable(['preset', 'name', 'width', 'height', 'favorite'])]
class CustomFrameSize extends Model
{
    use BelongsToTenant;

    protected $table = 'frame_sizes';

    protected function casts(): array
    {
        return ['favorite' => 'boolean'];
    }

    /** Kód, pod kterým je míra uložená u nástavku. */
    public function code(): string
    {
        return $this->preset ?? "c{$this->id}";
    }
}

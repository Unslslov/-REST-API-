<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @OA\Schema(
 *     schema="Activity",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Рестораны"),
 *     @OA\Property(property="parent_id", type="integer", nullable=true, example=null),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="ActivityTree",
 *     type="object",
 *     allOf={
 *         @OA\Schema(ref="#/components/schemas/Activity"),
 *         @OA\Schema(
 *             type="object",
 *             @OA\Property(
 *                 property="children",
 *                 type="array",
 *                 @OA\Items(ref="#/components/schemas/ActivityTree")
 *             )
 *         )
 *     }
 * )
 */
class Activity extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'parent_id'];

    /**
     * Родительская деятельность (для древовидной структуры)
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'parent_id');
    }

    /**
     * Дочерние виды деятельности
     */
    public function children(): HasMany
    {
        return $this->hasMany(Activity::class, 'parent_id');
    }

    /**
     * Организации, связанные с этим видом деятельности
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_activity');
    }

    /**
     * Получить всех потомков рекурсивно (для поиска по дереву)
     */
    public function allChildren()
    {
        return $this->children()->with('allChildren');
    }

    public static function boot()
    {
        parent::boot();

        static::saving(function ($activity) {
            if ($activity->parent_id) {
                $parent = Activity::find($activity->parent_id);
                if ($parent && $parent->level >= 3) {
                    throw new \Exception('Максимальная глубина вложенности - 3 уровня');
                }
                $activity->level = $parent ? $parent->level + 1 : 1;
            } else {
                $activity->level = 1;
            }
        });
    }
}

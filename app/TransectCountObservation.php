<?php

namespace App;

use App\Concerns\CanMemoize;
use App\Concerns\MappedSorting;
use App\Contracts\FlatArrayable;
use App\Filters\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Activity;

class TransectCountObservation extends Model implements FlatArrayable
{
    use CanMemoize, Filterable, MappedSorting, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'description',
        'location',
        'length',
        'primary_habitat',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'created_by_id' => 'integer',
    ];

    /**
     * Transect sections that belong to the transect count.
     *
     * @return HasMany
     */
    public function transectSections()
    {
        return $this->hasMany(TransectSection::class, 'transect_count_observation_id');
    }

    /**
     * Activity recorded on the model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function activity()
    {
        return $this->morphMany(Activity::class, 'subject')->latest()->latest('id');
    }

    /**
     * Get timed count observations created by given user.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  \App\User  $user
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCreatedBy($query, User $user)
    {
        return $query->where('created_by_id', $user->id);
    }

    /**
     * Check if timed count observation is created by given user.
     *
     * @param  \App\User  $user
     * @return bool
     */
    public function isCreatedBy(User $user)
    {
        return $this->creator->is($user);
    }

    /**
     * User that has submitted this timed count observation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * Check if the given user can restore this soft deleted transect
     * count observation.
     *
     * Owners can restore their own transect counts; curators (editors)
     * can restore transect counts that belong to the taxa they curate,
     * i.e. transect counts whose sections have visits in a view group
     * with taxa curated by the user; admins can restore anything.
     *
     * @param  \App\User  $user
     * @return bool
     */
    public function canBeRestoredBy(User $user)
    {
        return $this->isCreatedBy($user)
            || $user->hasRole('admin')
            || $this->shouldVisitBeCuratedBy($user);
    }

    /**
     * Check if any of the transect's section visits belongs to a view
     * group with taxa curated by the given user.
     *
     * @param  \App\User  $user
     * @return bool
     */
    protected function shouldVisitBeCuratedBy(User $user)
    {
        return $user->hasRole('curator')
            && $this->transectVisits()
                ->whereHas('viewGroup.allTaxa', function ($taxa) use ($user) {
                    return $taxa->curatedBy($user);
                })
                ->exists();
    }

    /**
     * All visits that belong to the sections of this transect count.
     *
     * @return \Illuminate\Database\Eloquent\Relations\hasMany
     */
    public function transectVisits()
    {
        return $this->hasManyThrough(
            TransectVisit::class,
            TransectSection::class,
            'transect_count_observation_id',
            'transect_section_id'
        );
    }

    /**
     * Scope the query to transect count observations that can be restored
     * by the given curator, i.e. transect counts of the taxa they curate.
     * Used to limit the deleted observations list shown to curators.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  \App\User  $user
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRestorableByCurator($query, User $user)
    {
        return $query->whereHas('transectVisits.viewGroup.allTaxa', function ($taxa) use ($user) {
            return $taxa->curatedBy($user);
        });
    }

    /**
     * List of fields that field observations can be sorted by.
     *
     * @return array
     */
    public static function sortableFields()
    {
        return [
            'id', 'name', 'description', 'location', 'length', 'primary_habitat',
        ];
    }

    /**
     * Filter definitions.
     *
     * @return array
     */
    public function filters()
    {
        return [
            'sort_by' => \App\Filters\SortBy::class,
        ];
    }

    /**
     * Convert the model instance to an array.
     *
     * @return array
     */
    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'location' => $this->location,
            'length' => $this->length,
            'primary_habitat' => $this->primary_habitat,
        ];
    }

    /**
     * Convert the model instance to a flat array.
     *
     * @return array
     */
    public function toFlatArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'location' => $this->location,
            'length' => $this->length,
            'primary_habitat' => $this->primary_habitat,
        ];
    }

    /**
     * The "booting" method of the model.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($model) {
            // Keep the sections and the activity log on a soft delete, so
            // the record can be restored within the retention period.
            if (! $model->isForceDeleting()) {
                return;
            }

            $model->transectSections()->delete();
            $model->activity()->delete();
        });
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Importez BelongsTo

class Itinerary extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'origin',
        'destination',
        'start_date',
        'end_date',
        'places_available',
        'user_id',
    ];

    // Casts pour les dates
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation : Un itinéraire appartient à un utilisateur
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation inverse : Un utilisateur peut avoir plusieurs itinéraires
     * (À ajouter dans le modèle User)
     */
    // Dans User.php :
    // public function itineraries(): HasMany
    // {
    //     return $this->hasMany(Itinerary::class);
    // }

    // Méthodes utilitaires

    /**
     * Vérifie si l'itinéraire est actif
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'published' && 
               $this->start_date <= now() && 
               $this->end_date >= now();
    }

    /**
     * Vérifie s'il reste des places disponibles
     *
     * @return bool
     */
    public function hasAvailablePlaces(): bool
    {
        return $this->places_available > 0;
    }

    /**
     * Calcule la durée de l'itinéraire en jours
     *
     * @return int
     */
    public function getDurationInDaysAttribute(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    /**
     * Formate la date de début pour l'affichage
     *
     * @return string
     */
    public function getFormattedStartDateAttribute(): string
    {
        return $this->start_date->format('d/m/Y');
    }

    /**
     * Formate la date de fin pour l'affichage
     *
     * @return string
     */
    public function getFormattedEndDateAttribute(): string
    {
        return $this->end_date->format('d/m/Y');
    }

    /**
     * Scope pour les itinéraires actifs
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'published')
                     ->where('start_date', '<=', now())
                     ->where('end_date', '>=', now());
    }

    /**
     * Scope pour les itinéraires à venir
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeUpcoming($query)
    {
        return $query->where('status', 'published')
                     ->where('start_date', '>', now());
    }

    /**
     * Scope pour les itinéraires par utilisateur
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope pour les itinéraires avec places disponibles
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithAvailablePlaces($query)
    {
        return $query->where('places_available', '>', 0);
    }
}
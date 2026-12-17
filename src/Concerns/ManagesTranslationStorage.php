<?php declare(strict_types=1);

namespace Rat\Translatable\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rat\Translatable\Collections\Translation as MongoDBTranslation;
use Rat\Translatable\Models\Translation;
use RuntimeException;

/**
 * Persist translations and manage the model's translation cache.
 *
 * @mixin Model
 * @property bool $exists
 * @method Builder newModelQuery()
 * @method mixed getKey()
 * @method string getKeyName()
 * @method \Illuminate\Database\Connection getConnection()
 * @method string|null getConnectionName()
 * @method HasMany hasMany(string $related, string|null $foreignKey = null, string|null $localKey = null)
 * @method string getMorphClass()
 * @method bool isEncryptedCastable(string $key)
 * @method string castAttributeAsEncryptedString(string $key, mixed $value)
 * @method string fromEncryptedString(string $value)
 * @method Model unsetRelation(string $relation)
 * @method bool relationLoaded(string $key)
 * @method mixed getRelation(string $relation)
 */
trait ManagesTranslationStorage
{
    /**
     * Cache translation records and missing lookups by locale, model ID and type.
     * @var array<string, Translation|MongoDBTranslation|null>
     */
    protected array $translationCache = [];

    /**
     * Persist pending translations before the saved event, including during saveQuietly().
     * @param array $options
     * @return void
     */
    protected function finishSave(array $options)
    {
        if ($this->pendingTranslations && !$this->isMongo()) {
            // Serialize writers even when the locale row does not exist yet.
            $this->newModelQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail([$this->getKeyName()]);
        }
        foreach ($this->pendingTranslations as $locale => $values) {
            $this->persistTranslation($locale, $values);
            $this->flushTranslationCache($locale);
        }
        $this->pendingTranslations = [];

        parent::finishSave($options);
    }

    /**
     * Remove translations when the model is permanently deleted.
     * @return bool|null
     */
    public function delete()
    {
        $delete = function () {
            $deleted = parent::delete();
            // SoftDeletes keeps the row and its translations until forceDelete().
            if ($deleted && !$this->exists && $this->getKey() !== null) {
                $this->translations()->delete();
                $this->pendingTranslations = [];
                $this->flushTranslationCache();
            }

            return $deleted;
        };

        return $this->isMongo() ? $delete() : $this->getConnection()->transaction($delete);
    }

    /**
     * Save the model and its pending translations in one transaction on SQL connections.
     * @param array $options
     * @return bool
     */
    public function save(array $options = [])
    {
        if (!$this->pendingTranslations || $this->isMongo()) {
            return parent::save($options);
        }

        return $this->getConnection()->transaction(fn () => parent::save($options));
    }

    /**
     * Return the translation records for this model and morph type.
     * @return HasMany
     */
    public function translations(): HasMany
    {
        // MongoDB's hasMany() creates a fresh model without inheriting the connection.
        $relation = $this->isMongo()
            ? new \MongoDB\Laravel\Relations\HasMany($this->translationQuery(), $this, 'model_id', $this->getKeyName())
            : $this->hasMany($this->getTranslationModelClass(), 'model_id');

        return $relation->where('model_type', $this->getMorphClass());
    }

    /**
     * Merge pending fields into the stored record for one locale.
     * @param string $locale
     * @param array<string, mixed> $values
     * @return void
     * @throws RuntimeException
     */
    private function persistTranslation(string $locale, array $values): void
    {
        $identity = [
            'model_id' => $this->getKey(),
            'model_type' => $this->getMorphClass(),
            'locale' => $locale,
        ];
        foreach ($values as $key => $value) {
            if ($value !== null && $this->isEncryptedCastable($key)) {
                $values[$key] = $this->castAttributeAsEncryptedString($key, json_encode($value, JSON_THROW_ON_ERROR));
            }
        }

        if ($this->isMongo()) {
            $update = [];
            foreach ($values as $key => $value) {
                $update["strings.$key"] = $value;
            }
            $model = $this->newTranslationModel();
            if ($model->usesTimestamps()) {
                $update['$setOnInsert'] = [$model->getCreatedAtColumn() => $model->freshTimestamp()];
            }
            $query = $model->newQuery();
            /** @var \MongoDB\Laravel\Eloquent\Builder $query */
            $query->where($identity)->update($update, ['upsert' => true]);
            return;
        }

        $row = $this->translationQuery()->lockForUpdate()->firstOrNew($identity);
        $row->strings = array_replace($row->strings ?? [], $values);
        if (!$row->save()) {
            throw new \RuntimeException('Translation save was cancelled.');
        }
    }

    /**
     * Decrypt and decode values for encrypted attributes.
     * @param string $key
     * @param mixed $value
     * @return mixed
     */
    private function decodeTranslation(string $key, mixed $value): mixed
    {
        if ($value === null || !$this->isEncryptedCastable($key)) {
            return $value;
        }

        return json_decode($this->fromEncryptedString($value), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Remove a stored or pending field and delete the locale record if empty.
     * @param string $locale
     * @param string $key
     * @return void
     */
    public function removeTranslation(string $locale, string $key): void
    {
        $this->assertTranslatable($key);
        if ($locale === $this->getBaseLocale()) {
            return;
        }

        if ($this->exists) {
            $query = $this->translations()->where('locale', $locale);
            if ($this->isMongo()) {
                (clone $query)->update(['$unset' => ["strings.$key" => true]]);
                $query->where('strings', '=', (object) [])->delete();
            } else {
                $this->getConnection()->transaction(function () use ($query, $key): void {
                    $row = $query->lockForUpdate()->first();
                    if (!$row) {
                        return;
                    }
                    $strings = $row->strings;
                    unset($strings[$key]);
                    if (!$strings) {
                        $row->delete();
                    } else {
                        $row->strings = $strings;
                        $row->save();
                    }
                });
            }
        }

        unset($this->pendingTranslations[$locale][$key]);
        if (empty($this->pendingTranslations[$locale])) {
            unset($this->pendingTranslations[$locale]);
        }
        $this->flushTranslationCache($locale);
    }

    /**
     * Remove stored and pending translations for the selected non-base locales.
     * @param string|string[] $locales
     * @return static
     */
    public function forgetTranslations(string|array $locales): static
    {
        $locales = array_values(array_diff((array) $locales, [$this->getBaseLocale()]));
        if ($locales && $this->exists) {
            $this->translations()->whereIn('locale', $locales)->delete();
        }
        foreach ($locales as $locale) {
            unset($this->pendingTranslations[$locale]);
            $this->flushTranslationCache($locale);
        }

        return $this;
    }

    /**
     * Remove all stored and pending translations while preserving base attributes.
     * @return static
     */
    public function forgetAllTranslations(): static
    {
        if ($this->exists) {
            $this->translations()->delete();
        }
        $this->pendingTranslations = [];
        $this->flushTranslationCache();

        return $this;
    }

    /**
     * Check whether the current connection (or given target) uses the MongoDB driver.
     * @param null|Builder|Model $target
     * @return bool
     */
    protected function isMongo(null|Builder|Model $target = null): bool
    {
        $target ??= $this;
        $conn = $target instanceof Builder ? $target->getModel()->getConnection() : $target->getConnection();
        return method_exists($conn, 'getDriverName') && $conn->getDriverName() === 'mongodb';
    }

    /**
     * Clear the translation cache, either for a specific locale or for all.
     * @param null|string $locale
     * @return void
     */
    public function flushTranslationCache(?string $locale = null): void
    {
        $this->unsetRelation('translations');

        if ($locale === null) {
            $this->translationCache = [];
        } else {
            $cacheKey = implode(':', [$locale, $this->getKey(), $this->getMorphClass()]);
            unset($this->translationCache[$cacheKey]);
        }
    }

    /**
     * Resolve which translation model class should be used.
     * @return class-string<Translation|MongoDBTranslation>
     * @throws \InvalidArgumentException
     */
    protected function getTranslationModelClass(): string
    {
        $default = $this->isMongo() ? MongoDBTranslation::class : Translation::class;
        $class = (property_exists($this, 'translationModel') ? $this->translationModel : null) ?? config('translatable.translatable_model') ?? $default;
        if (!is_string($class) || !is_a($class, $default, true)) {
            throw new \InvalidArgumentException("The translation model must extend {$default}.");
        }

        return $class;
    }

    /**
     * Create a new instance of the translation model.
     * @return Translation|MongoDBTranslation
     * @throws \InvalidArgumentException
     */
    protected function newTranslationModel(): Model
    {
        $model = app()->make($this->getTranslationModelClass());
        return $model->setConnection($model->getConnectionName() ?? $this->getConnectionName());
    }

    /**
     * Get a new query builder for the translation model.
     * @return Builder
     */
    protected function translationQuery(): Builder
    {
        return $this->newTranslationModel()->newQuery();
    }

    /**
     * Retrieve the translation model for the given locale (with caching).
     * @param string $locale
     * @return Translation|MongoDBTranslation|null
     */
    public function getTranslationModel(string $locale)
    {
        if (!$this->exists || $this->getKey() === null) {
            return null;
        }
        if ($this->relationLoaded('translations')) {
            return $this->getRelation('translations')->first(
                static fn (Model $translation): bool => $translation->getAttribute('locale') === $locale
            );
        }

        $modelType = $this->getMorphClass();
        $cacheKey = implode(':', [$locale, $this->getKey(), $modelType]);

        if (!array_key_exists($cacheKey, $this->translationCache)) {
            $this->translationCache[$cacheKey] = $this->translationQuery()
                ->where([
                    'model_id'   => $this->getKey(),
                    'model_type' => $modelType,
                    'locale'     => $locale,
                ])
                ->first();
        }

        return $this->translationCache[$cacheKey];
    }
}

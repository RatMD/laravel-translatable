<?php declare(strict_types=1);

namespace Rat\Translatable\Concerns;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Rat\Translatable\Query\MongoTranslationBuilder;

/**
 * Filter and sort Eloquent models by translated attributes.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 * @method \Illuminate\Database\Connection getConnection()
 * @method bool isEncryptedCastable(string $key)
 * @method string qualifyColumn(string $column)
 * @method string getQualifiedKeyName()
 * @method string getMorphClass()
 * @method string getKeyName()
 */
trait HasTranslationScopes
{
    /**
     * Create the base query builder for the active database driver.
     * @return \Illuminate\Database\Query\Builder|MongoTranslationBuilder
     */
    protected function newBaseQueryBuilder()
    {
        if (!$this->isMongo()) {
            return parent::newBaseQueryBuilder();
        }

        $connection = $this->getConnection();
        return new MongoTranslationBuilder($connection, $connection->getQueryGrammar(), $connection->getPostProcessor());
    }

    /**
     * Reject undeclared or encrypted attributes before querying translations.
     * @param string $key
     * @return void
     * @throws InvalidArgumentException
     */
    private function assertQueryableTranslation(string $key): void
    {
        $this->assertTranslatable($key);
        if ($this->isEncryptedCastable($key)) {
            throw new InvalidArgumentException("Cannot query encrypted attribute {$key}.");
        }
    }

    /**
     * Match a stored value in one locale without fallback.
     * @param Builder $query
     * @param string $locale
     * @param string $key
     * @param string $value
     * @return Builder
     */
    public function scopeWhereLocale(Builder $query, string $locale, string $key, string $value): Builder
    {
        return $this->scopeWhereAnyLocale($query, $key, $value, [$locale]);
    }

    /**
     * Match a value in the selected locales or across all locales by default.
     * @param Builder $query
     * @param string $key
     * @param string $value
     * @param string[]|null $locales
     * @return Builder
     */
    public function scopeWhereAnyLocale(Builder $query, string $key, string $value, ?array $locales = null): Builder
    {
        $this->assertQueryableTranslation($key);
        $base = $this->getBaseLocale();
        $includeBase = $locales === null || in_array($base, $locales, true);
        $others = $locales === null ? null : array_values(array_diff($locales, [$base]));
        if ($others === []) {
            return $includeBase
                ? $query->where($this->qualifyColumn($key), '=', $value)
                : $query->whereIn($this->getQualifiedKeyName(), []);
        }

        return $query->where(function (Builder $nested) use ($includeBase, $others, $key, $value) {
            if ($includeBase) {
                $nested->where($this->qualifyColumn($key), '=', $value);
            }
            $match = function (Builder $translations) use ($others, $key, $value) {
                if ($others !== null) {
                    $translations->whereIn('locale', $others);
                }
                $column = $this->isMongo() ? "strings.$key" : "strings->$key";
                $translations->where($column, '=', $value);
            };
            if ($includeBase) {
                $nested->orWhereHas('translations', $match);
            } else {
                $nested->whereHas('translations', $match);
            }
        });
    }

    /**
     * Select models that have the requested locale.
     * @param Builder $query
     * @param string $locale
     * @return Builder
     */
    public function scopeWhereHasLocale(Builder $query, string $locale): Builder
    {
        return $locale === $this->getBaseLocale() ? $query
            : $query->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale));
    }

    /**
     * Select models that lack the requested locale.
     * @param Builder $query
     * @param string $locale
     * @return Builder
     */
    public function scopeWhereMissingLocale(Builder $query, string $locale): Builder
    {
        return $locale === $this->getBaseLocale()
            ? $query->whereIn($this->getQualifiedKeyName(), [])
            : $query->whereDoesntHave('translations', fn (Builder $q) => $q->where('locale', $locale));
    }

    /**
     * Alias for whereMissingLocale().
     * @param Builder $query
     * @param string $locale
     * @return Builder
     */
    public function scopeWhereDoesntHaveLocale(Builder $query, string $locale): Builder
    {
        return $this->scopeWhereMissingLocale($query, $locale);
    }

    /**
     * Sort by a translated attribute with the base value as fallback.
     * @param Builder $query
     * @param string $locale
     * @param string $key
     * @param string $direction
     * @return Builder
     * @throws InvalidArgumentException
     */
    public function scopeOrderByLocale(Builder $query, string $locale, string $key, string $direction = 'ASC'): Builder
    {
        $this->assertQueryableTranslation($key);
        $direction = strtolower($direction);
        if (!in_array($direction, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException('Direction must be ASC or DESC.');
        }

        $column = $this->qualifyColumn($key);
        if ($locale === $this->getBaseLocale()) {
            return $query->orderBy($column, $direction);
        }

        // Sorting alone does not hydrate translations. Keep caller-supplied constraints
        // and load complete relations so switching locales still works after get().
        if (!isset($query->getEagerLoads()['translations'])) {
            $query->with('translations');
        }

        $builder = $query->getQuery();
        if ($builder instanceof MongoTranslationBuilder) {
            $builder->orderByTranslation($this->newTranslationModel()->getTable(), $this->getMorphClass(),
                $this->getKeyName(), $locale, $key, $direction);
            return $query;
        }

        // MariaDB can merge identical ORDER BY subqueries with different locale bindings.
        // Give each projection a distinct alias while keeping the locale parameterized.
        $alias = 'localized_value_'.count($builder->orders ?? []);
        $subquery = $this->translationQuery()
            ->select("strings->$key as $alias")
            ->whereColumn('model_id', $this->getQualifiedKeyName())
            ->where('model_type', $this->getMorphClass())
            ->where('locale', $locale)
            ->limit(1)->toBase();
        $fallback = $builder->getGrammar()->wrap($column);

        return $query->orderByRaw(
            "COALESCE(({$subquery->toSql()}), $fallback) $direction",
            $subquery->getBindings()
        );
    }
}

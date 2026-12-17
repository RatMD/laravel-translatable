<?php declare(strict_types=1);

namespace Rat\Translatable\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use InvalidArgumentException;

/**
 * Read and write localized attributes on an Eloquent model.
 *
 * @property-read array<string, array<string, mixed>> $localizations
 * @property-read \Illuminate\Database\Eloquent\Collection $translations
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait Translatable
{
    use HasTranslationScopes;
    use ManagesTranslationStorage;

    /**
     * Collect unsaved attribute values by locale.
     * @var array<string, array<string, mixed>>
     */
    protected $pendingTranslations = [];

    /**
     * Override the application locale for this model instance.
     * @var string|null
     */
    protected $currentLocale = null;

    /**
     * Return the list of cast types considered as "array-like".
     * @return array
     */
    protected function arrayLikeCastTypes(): array
    {
        $defaults = [
            'array', 'json', 'object', 'collection', 'encrypted:array', 'encrypted:object',
            \Illuminate\Database\Eloquent\Casts\AsArrayObject::class,
            \Illuminate\Database\Eloquent\Casts\AsCollection::class,
        ];

        $config = config('translatable.array_like_casts', $defaults);
        $model  = property_exists($this, 'translatableArrayCastTypes')
            ? (array) $this->translatableArrayCastTypes
            : [];

        return array_values(array_unique(array_merge($config, $model)));
    }

    /**
     * Return the list of attributes considered as "array-like".
     * @return array
     */
    protected function arrayLikeAttributes(): array
    {
        $config = config('translatable.array_like_attributes', []);
        $model  = property_exists($this, 'translatableArrayAttributes')
            ? (array) $this->translatableArrayAttributes
            : [];

        return array_values(array_unique(array_merge($config, $model)));
    }

    /**
     * Determine if the given attribute is considered "array-like".
     * @param string $key
     * @return bool
     */
    public function isArrayLikeField(string $key): bool
    {
        if (in_array($key, $this->arrayLikeAttributes(), true)) {
            return true;
        } else {
            return $this->hasCast($key, $this->arrayLikeCastTypes());
        }
    }

    /**
     * Get the application's fallback locale (base locale).
     * @return string
     */
    public function getBaseLocale(): string
    {
        return (string) config('app.fallback_locale', 'en');
    }

    /**
     * Switch the current model instance to a given locale (mutates instance).
     * @param ?string $locale
     * @return static
     */
    public function locale(?string $locale = null)
    {
        $this->currentLocale = $locale ? $locale : app()->getLocale();
        return $this;
    }

    /**
     * Switch to a given locale without mutating the current model (returns clone).
     * @param null|string $locale
     * @return static
     */
    public function in(?string $locale)
    {
        $clone = clone $this;
        $clone->currentLocale = $locale ? $locale : app()->getLocale();
        return $clone;
    }

    /**
     * Temporarily switch the locale for the given callback and then restore it.
     * @param null|string $locale
     * @param callable $callback
     * @return mixed
     */
    public function withLocale(?string $locale, callable $callback)
    {
        $previous = $this->currentLocale;
        $this->locale($locale);

        try {
            return $callback($this);
        } finally {
            $this->currentLocale = $previous;
        }
    }

    /**
     * Validate the attribute name against the declared translatable fields.
     * @param string $key
     * @return void
     * @throws InvalidArgumentException
     */
    protected function assertTranslatable(string $key): void
    {
        if (!in_array($key, $this->translatable ?? [], true)
            || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $key)) {
            throw new InvalidArgumentException(sprintf(
                'The attribute "%s" is not a valid translatable attribute on %s.', $key, static::class
            ));
        }
    }

    /**
     * Read a translated attribute in the active locale or delegate to Eloquent.
     * @param string $key
     * @return mixed
     */
    public function getAttribute($key)
    {
        if (!in_array($key, $this->translatable ?? [], true)) {
            return parent::getAttribute($key);
        }

        return $this->getTranslation($this->currentLocale ?? app()->getLocale(), $key);
    }

    /**
     * Assign a locale map or write a single value in the active locale.
     * @param string $key
     * @param mixed $value
     * @return mixed
     * @throws InvalidArgumentException
     */
    public function setAttribute($key, $value)
    {
        if (!in_array($key, $this->translatable ?? [], true)) {
            return parent::setAttribute($key, $value);
        }

        if (is_array($value) && !$this->isArrayLikeField($key)) {
            foreach (array_keys($value) as $locale) {
                if (!is_string($locale) || !preg_match('/^[a-z]{2,3}(?:[-_][a-z0-9]{2,8})*$/iD', $locale)) {
                    throw new InvalidArgumentException("Invalid locale map for {$key}. Declare an array-like cast for arrays.");
                }
            }
            if (!$value) {
                throw new InvalidArgumentException("Empty locale map for {$key}.");
            }
            foreach ($value as $locale => $translated) {
                $this->setTranslation($locale, $key, $translated);
            }
            return $this;
        }

        return $this->setTranslation($this->currentLocale ?? app()->getLocale(), $key, $value);
    }

    /**
     * Set a base attribute or queue a translated value for the next save.
     * @param string $locale
     * @param string $key
     * @param mixed $value
     * @return static
     * @throws InvalidArgumentException
     */
    public function setTranslation(string $locale, string $key, mixed $value): static
    {
        $this->assertTranslatable($key);
        if (trim($locale) === '' || is_numeric($locale)) {
            throw new InvalidArgumentException('A non-numeric locale is required.');
        }
        if ($locale === $this->getBaseLocale()) {
            parent::setAttribute($key, $value);
        } else {
            $this->pendingTranslations[$locale][$key] = $value;
        }

        return $this;
    }

    /**
     * Merge fields into one locale without replacing omitted values.
     * @param string $locale
     * @param array<string, mixed> $translations
     * @return static
     */
    public function setTranslations(string $locale, array $translations): static
    {
        foreach (array_keys($translations) as $key) {
            $this->assertTranslatable($key);
        }
        foreach ($translations as $key => $value) {
            $this->setTranslation($locale, $key, $value);
        }

        return $this;
    }

    /**
     * Read a field in the requested locale with optional fallback to the base value.
     * @param string $locale
     * @param string $key
     * @param bool $fallback
     * @return mixed
     */
    public function getTranslation(string $locale, string $key, bool $fallback = true): mixed
    {
        $this->assertTranslatable($key);
        if ($locale === $this->getBaseLocale()) {
            return parent::getAttribute($key);
        }

        if (array_key_exists($key, $this->pendingTranslations[$locale] ?? [])) {
            $value = $this->pendingTranslations[$locale][$key];
        } else {
            $value = $this->decodeTranslation($key, $this->getTranslationModel($locale)?->strings[$key] ?? null);
        }

        return $value ?? ($fallback ? parent::getAttribute($key) : null);
    }

    /**
     * Check for a non-null field value without falling back to another locale.
     * @param string $locale
     * @param string $key
     * @return bool
     */
    public function hasTranslation(string $locale, string $key): bool
    {
        return $this->getTranslation($locale, $key, false) !== null;
    }

    /**
     * Check whether the locale is the base locale or has stored or pending translations.
     * @param string $locale
     * @return bool
     */
    public function hasLocale(string $locale): bool
    {
        return $locale === $this->getBaseLocale()
            || !empty($this->pendingTranslations[$locale])
            || $this->getTranslationModel($locale) !== null;
    }

    /**
     * Return stored and pending translations for one or all non-base locales.
     * @param null|string $locale
     * @return array
     */
    public function getTranslations(?string $locale = null): array
    {
        if ($locale !== null) {
            if ($locale === $this->getBaseLocale()) {
                return [];
            }
            return $this->mergeTranslations($locale, (array) ($this->getTranslationModel($locale)?->strings ?? []));
        }

        $map = $this->pendingTranslations;
        if ($this->exists) {
            foreach ($this->translations as $row) {
                $map[$row->locale] = $this->mergeTranslations($row->locale, (array) $row->strings);
            }
        }

        return $map;
    }

    /**
     * Decode stored fields and overlay pending changes for one locale.
     * @param string $locale
     * @param array<string, mixed> $strings
     * @return array
     */
    private function mergeTranslations(string $locale, array $strings): array
    {
        foreach ($strings as $key => $value) {
            $strings[$key] = $this->decodeTranslation($key, $value);
        }

        return array_replace($strings, $this->pendingTranslations[$locale] ?? []);
    }

    /**
     * Expose the translation map through the localizations accessor.
     * @return Attribute
     */
    public function localizations(): Attribute
    {
        return Attribute::make(get: fn (): array => $this->getTranslations());
    }

    /**
     * Apply translations to the attributes selected for serialization.
     * @return array<string, mixed>
     */
    public function attributesToArray()
    {
        $array = parent::attributesToArray();
        $locale = $this->currentLocale ?? app()->getLocale();
        if ($locale !== $this->getBaseLocale()) {
            foreach ($this->translatable ?? [] as $key) {
                if (array_key_exists($key, $array)) {
                    $array[$key] = $this->getTranslation($locale, $key, false) ?? $array[$key];
                }
            }
        }

        return $array;
    }

    /**
     * Exclude raw translation records unless explicitly listed as visible.
     * @return array
     */
    public function relationsToArray()
    {
        $array = parent::relationsToArray();
        if (!in_array('translations', $this->getVisible(), true)) {
            unset($array['translations']);
        }

        return $array;
    }
}

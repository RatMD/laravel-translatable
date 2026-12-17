---
description: Find the right Eloquent method for switching languages, editing translations and querying models.
---

# Reference Overview

The [`Translatable` trait](/guide/usage#prepare-the-model) adds instance methods to
your model and query scopes to its Eloquent builder.

| Task | Methods |
| --- | --- |
| [Select a language](/reference/locales) | `getBaseLocale()`, `locale()`, `in()`, `withLocale()` |
| [Write fields](/reference/translations#write-values) | `setTranslation()`, `setTranslations()` |
| [Read fields](/reference/translations#read-values) | `getTranslation()`, `getTranslations()`, `localizations` |
| [Check availability](/reference/translations#check-availability) | `hasLocale()`, `hasTranslation()` |
| [Remove values](/reference/translations#remove-values) | `removeTranslation()`, `forgetTranslations()`, `forgetAllTranslations()` |
| [Find matches](/reference/queries#match-a-value) | `whereLocale()`, `whereAnyLocale()` |
| [Find missing languages](/reference/queries#check-locale-coverage) | `whereHasLocale()`, `whereMissingLocale()`, `whereDoesntHaveLocale()` |
| [Sort results](/reference/queries#sort-by-locale) | `orderByLocale()` |
| [Load records](/reference/loading) | `translations()`, `getTranslationModel()`, `flushTranslationCache()` |
| [Recognize array values](/guide/configuration#array-values) | `isArrayLikeField()` |

For the model definition used in these examples, see [Usage](/guide/usage).

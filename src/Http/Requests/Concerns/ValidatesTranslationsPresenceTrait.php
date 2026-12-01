<?php

declare(strict_types=1);

namespace Gingerminds\LaravelMultisite\Http\Requests\Concerns;

use Closure;
use Gingerminds\LaravelMultisite\Services\Translation\TranslationPayload;

/**
 * No language is mandatory: a filled language must have all its required
 * fields, and at least one language must be filled.
 */
trait ValidatesTranslationsPresenceTrait
{
    protected function isTranslationFilled(int|string $langId): bool
    {
        $key = 'translations.' . $langId;

        return !TranslationPayload::isBlank(array_merge(
            (array) $this->input($key, []),
            (array) $this->file($key, []),
        ));
    }

    /**
     * Persisted translations the form didn't submit (e.g. locked) are kept by
     * `syncTranslations()`, so they count as filled.
     */
    protected function hasPersistedUnsubmittedTranslation(): bool
    {
        return false;
    }

    protected function atLeastOneTranslationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->hasPersistedUnsubmittedTranslation()) {
                return;
            }

            $languageIds = array_unique(array_merge(
                array_keys((array) $this->input('translations', [])),
                array_keys((array) $this->file('translations', [])),
            ));

            foreach ($languageIds as $langId) {
                if ($this->isTranslationFilled($langId)) {
                    return;
                }
            }

            $fail(__('gingerminds-multisite::translation.translations.at_least_one_required'));
        };
    }

    /**
     * `translations` rule to merge into `rules()`.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function translationsPresenceRules(): array
    {
        return ['translations' => ['present', 'array', $this->atLeastOneTranslationRule()]];
    }
}

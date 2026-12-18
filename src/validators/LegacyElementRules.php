<?php

namespace anvildev\simpleform\validators;

use Closure;
use CraftCms\Cms\Element\Validation\ElementRules;
use CraftCms\Yii2Adapter\Validation\LegacyYiiRules;
use ReflectionClass;

/**
 * Craft 6-only. Bridges an element's legacy defineRules() into the native
 * Ruleset validation system.
 *
 * Craft 6 elements validate through a Ruleset, so a plain defineRules()
 * override is never called. The adapter ships its own LegacyElementRules,
 * but it has three problems that this class fixes:
 *
 * - It calls LegacyYiiRules::mergeWildcardRules() without copyErrors: true,
 *   so the errors that validateAttribute() adds are cleared and never reach
 *   Laravel's validator. With copyErrors: true the Yii error also stays on
 *   the target, so rules() clears that copy after it is forwarded.
 * - Laravel skips a plain closure rule when the value is empty, which makes
 *   a Yii 'required' rule useless. rules() wraps the closure in
 *   LegacyYiiRule, an ImplicitRule, so it also runs on empty values.
 * - The closure calls Validator::validateAttribute() (singular), which never
 *   checks a rule's 'when' option. rules() drops each rule whose 'when'
 *   callback is false before the rules are merged.
 *
 * prepareForValidation() also calls the subject's prepareLegacyValidation()
 * when it has one. That is the Craft 6 replacement for beforeValidate().
 *
 * @author Anvildev
 * @since 2.0.0
 */
class LegacyElementRules extends ElementRules
{
    /**
     * Lets the subject normalize its attributes before the rules run.
     */
    #[\Override]
    public function prepareForValidation(): void
    {
        if (method_exists($this->subject, 'prepareLegacyValidation')) {
            $this->subject->prepareLegacyValidation();
        }

        parent::prepareForValidation();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $reflectionClass = new ReflectionClass($this->subject);

        if (!$reflectionClass->hasMethod('defineRules')) {
            return $rules;
        }

        $method = $reflectionClass->getMethod('defineRules');
        $yiiRules = $method->invoke($this->subject);
        $yiiRules = self::applyWhenConditions($yiiRules, $this->subject);

        $rules = LegacyYiiRules::mergeWildcardRules(
            rules: $rules,
            target: $this->subject,
            yiiRules: $yiiRules,
            copyErrors: true,
        );

        $target = $this->subject;
        $innerClosure = $rules['*'][0];
        $rules['*'][0] = new LegacyYiiRule(function(string $attribute, mixed $value, Closure $fail) use ($innerClosure, $target): void {
            $innerClosure($attribute, $value, $fail);
            $target->clearErrors($attribute);
        });

        return $rules;
    }

    /**
     * Drops any Yii rule whose 'when' callback evaluates false for the
     * current subject, before the rule ever reaches
     * LegacyYiiRules::validatorClosure() (see the class docblock for why
     * that closure can't honor 'when' itself).
     *
     * Evaluated once per rule here, using the subject's current state -
     * not once per (rule, attribute) pair the way Yii's own check runs -
     * since every 'when' closure in this plugin only inspects the
     * model, never the specific attribute being validated.
     *
     * @param array<int, mixed> $yiiRules
     * @return array<int, mixed>
     */
    private static function applyWhenConditions(array $yiiRules, object $subject): array
    {
        return array_values(array_filter($yiiRules, function($rule) use ($subject) {
            if (!is_array($rule) || !isset($rule['when']) || !is_callable($rule['when'])) {
                return true;
            }

            return (bool)($rule['when'])($subject);
        }));
    }
}

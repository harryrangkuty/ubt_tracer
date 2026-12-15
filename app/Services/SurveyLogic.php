<?php

namespace App\Services;

/**
 * Evaluasi logika kondisional pertanyaan (show if).
 * Format logic: {"match":"all|any","conditions":[{"question":"B3","operator":"in","values":["ya"]}]}
 * Operator: in, not_in, answered, not_answered, gt, lt
 * HARUS sama dengan resources/js/src/components/survey/surveyLogic.js
 */
class SurveyLogic
{
    public static function isVisible(?array $logic, array $answers): bool
    {
        if (empty($logic) || empty($logic['conditions'])) {
            return true;
        }

        $results = array_map(fn ($c) => self::check($c, $answers), $logic['conditions']);

        return ($logic['match'] ?? 'all') === 'any'
            ? in_array(true, $results, true)
            : ! in_array(false, $results, true);
    }

    protected static function check(array $c, array $answers): bool
    {
        $code = $c['question'] ?? null;
        $value = $answers[$code]['value'] ?? null;
        $values = array_map('strval', (array) ($c['values'] ?? []));
        $op = $c['operator'] ?? 'in';

        $given = is_array($value) ? array_map('strval', array_filter($value, fn ($v) => ! is_array($v))) : ($value === null || $value === '' ? [] : [(string) $value]);

        return match ($op) {
            'answered' => count($given) > 0,
            'not_answered' => count($given) === 0,
            'not_in' => count($given) > 0 && count(array_intersect($given, $values)) === 0,
            'gt' => count($given) > 0 && (float) $given[0] > (float) ($values[0] ?? 0),
            'lt' => count($given) > 0 && (float) $given[0] < (float) ($values[0] ?? 0),
            default => count(array_intersect($given, $values)) > 0,
        };
    }

    public static function isEmpty($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (is_array($value)) {
            return count(array_filter($value, fn ($v) => ! self::isEmpty($v))) === 0;
        }

        return false;
    }
}

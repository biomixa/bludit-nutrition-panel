<?php

defined('BLUDIT') or die('Bludit CMS.');

/**
 * Amounts per serving and percent Daily Values.
 */
class NutritionPanelData
{
    /**
     * key => [label, unit, Daily Value or null, indent]
     *
     * Daily Values for adults and children 4 and older:
     * 21 CFR 101.9(c)(8)(iv) and (c)(9). Protein has no percent here, because
     * the rule bases it on an amount corrected for protein quality.
     */
    public const NUTRIENTS = [
        'fat'          => ['Total fat', 'g', 78, 0],
        'saturatedfat' => ['Saturated fat', 'g', 20, 1],
        'transfat'     => ['Trans fat', 'g', null, 1],
        'cholesterol'  => ['Cholesterol', 'mg', 300, 0],
        'sodium'       => ['Sodium', 'mg', 2300, 0],
        'carbohydrate' => ['Total carbohydrate', 'g', 275, 0],
        'fiber'        => ['Dietary fiber', 'g', 28, 1],
        'sugars'       => ['Total sugars', 'g', null, 1],
        'addedsugars'  => ['Added sugars', 'g', 50, 2],
        'protein'      => ['Protein', 'g', null, 0],
        'vitamind'     => ['Vitamin D', 'mcg', 20, 0],
        'calcium'      => ['Calcium', 'mg', 1300, 0],
        'iron'         => ['Iron', 'mg', 18, 0],
        'potassium'    => ['Potassium', 'mg', 4700, 0],
    ];

    /** @var array<string, float> */
    public array $amounts;
    public float|null $calories;
    public string $serving;
    public string $servings;

    public function __construct(array $values, bool $total = false)
    {
        $this->serving  = self::text($values['serving'] ?? null);
        $this->servings = self::text($values['servings'] ?? null);

        // With $total the numbers describe the whole recipe, not one serving.
        $divisor = 1.0;
        if ($total === true) {
            $divisor = self::number($this->servings) ?? 0.0;
            if ($divisor <= 0) {
                throw new \InvalidArgumentException('Nutrition totals need a number of servings above 0');
            }
        }

        $calories = self::number($values['calories'] ?? null);
        $this->calories = $calories === null ? null : $calories / $divisor;

        $amounts = [];
        foreach (array_keys(self::NUTRIENTS) as $key) {
            $value = self::number($values[$key] ?? null);
            if ($value !== null) {
                $amounts[$key] = $value / $divisor;
            }
        }
        $this->amounts = $amounts;
    }

    /** Anything that is not text or a number is skipped. */
    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string)$value) : '';
    }

    /** Accepts 1.5, "1.5" and "1,5"; empty, negative, other text or a list gives null. */
    public static function number(mixed $value): float|null
    {
        if (!is_scalar($value)) {
            return null;
        }
        $value = str_replace(',', '.', trim((string)$value));
        return is_numeric($value) && $value >= 0 ? (float)$value : null;
    }

    public static function format(float $value): string
    {
        $value = $value >= 10 ? round($value) : round($value, 1);
        return number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 1);
    }

    public static function percent(string $key, float $amount): string|null
    {
        $daily = self::NUTRIENTS[$key][2] ?? null;
        if ($daily === null) {
            return null;
        }
        $percent = (int)round(100 * $amount / $daily);
        return $percent === 0 && $amount > 0 ? '<1%' : $percent . '%';
    }

    public function isEmpty(): bool
    {
        return $this->calories === null && $this->amounts === [];
    }

    /** @return list<array{key: string, label: string, amount: string, percent: string|null, indent: int}> */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->amounts as $key => $amount) {
            [$label, $unit, , $indent] = self::NUTRIENTS[$key];
            $rows[] = [
                'key'     => $key,
                'label'   => $label,
                'amount'  => self::format($amount) . ' ' . $unit,
                'percent' => self::percent($key, $amount),
                'indent'  => $indent,
            ];
        }
        return $rows;
    }
}

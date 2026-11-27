<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Triage
{
    const RED = 'red';
    const YELLOW = 'yellow';
    const GREEN = 'green';

    public static function levels()
    {
        return array(
            self::RED => array('label' => 'Rojo', 'rank' => 3),
            self::YELLOW => array('label' => 'Amarillo', 'rank' => 2),
            self::GREEN => array('label' => 'Verde', 'rank' => 1),
        );
    }

    public static function label($level)
    {
        $levels = self::levels();

        return isset($levels[$level]) ? $levels[$level]['label'] : '';
    }

    public static function rank($level)
    {
        $levels = self::levels();

        return isset($levels[$level]) ? $levels[$level]['rank'] : 0;
    }

    /**
     * Palabras clave (ya normalizadas: minúsculas y sin acentos) por nivel.
     */
    private static function rules()
    {
        $rules = array(
            self::RED => array(
                'hipertension',
                'diabetes',
                'epilepsia',
                'cardiac',
                'columna',
                'neuronal',
            ),
            self::YELLOW => array(
                'otro tratamiento',
                'tratamiento',
                'operacion',
                'lesion reciente',
            ),
        );

        return apply_filters('bpf_triage_rules', $rules);
    }

    private static function normalize($text)
    {
        $text = remove_accents((string) $text);
        $text = function_exists('mb_strtolower')
            ? mb_strtolower($text, 'UTF-8')
            : strtolower($text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private static function level_for_label($label)
    {
        $label = self::normalize($label);
        $rules = self::rules();

        foreach (array(self::RED, self::YELLOW) as $level) {
            if (empty($rules[$level])) {
                continue;
            }

            foreach ($rules[$level] as $keyword) {
                if ($keyword !== '' && strpos($label, $keyword) !== false) {
                    return $level;
                }
            }
        }

        return '';
    }

    private static function option_id($question, $option, $index)
    {
        return isset($option['id'])
            ? $option['id']
            : $question['id'] . '-option-' . $index;
    }

    /**
     * Devuelve null si el formulario no tiene la pregunta médica (así los
     * demás formularios no muestran colores), o:
     *   array('level' => red|yellow|green, 'reasons' => array('Diabetes', ...))
     */
    public static function classify($schema, $responses)
    {
        if (!is_array($schema) || empty($schema['sections'])) {
            return null;
        }

        if (!is_array($responses)) {
            $responses = array();
        }

        $has_medical_question = false;
        $level = self::GREEN;
        $reasons = array();

        foreach ($schema['sections'] as $section) {
            $questions = isset($section['questions']) && is_array($section['questions'])
                ? $section['questions']
                : array();

            foreach ($questions as $question) {
                if (
                    empty($question['id']) ||
                    empty($question['type']) ||
                    $question['type'] !== 'checkboxes'
                ) {
                    continue;
                }

                $options = isset($question['settings']['options']) && is_array($question['settings']['options'])
                    ? $question['settings']['options']
                    : array();

                // Es la pregunta médica solo si alguna opción es de nivel rojo.
                $is_medical = false;

                foreach ($options as $option) {
                    if (
                        isset($option['label']) &&
                        self::level_for_label($option['label']) === self::RED
                    ) {
                        $is_medical = true;
                        break;
                    }
                }

                if (!$is_medical) {
                    continue;
                }

                $has_medical_question = true;

                $selected = isset($responses[$question['id']]) && is_array($responses[$question['id']])
                    ? $responses[$question['id']]
                    : array();

                foreach ($options as $index => $option) {
                    if (!isset($option['label'])) {
                        continue;
                    }

                    if (!in_array(self::option_id($question, $option, $index), $selected, true)) {
                        continue;
                    }

                    $option_level = self::level_for_label($option['label']);

                    if ($option_level === '') {
                        continue;
                    }

                    $reasons[] = $option['label'];

                    if (self::rank($option_level) > self::rank($level)) {
                        $level = $option_level;
                    }
                }
            }
        }

        if (!$has_medical_question) {
            return null;
        }

        return array(
            'level' => $level,
            'reasons' => array_values(array_unique($reasons)),
        );
    }

    /**
     * Texto para exportaciones (Excel / Google Sheets).
     */
    public static function export_label($schema, $responses)
    {
        $result = self::classify($schema, $responses);

        return $result ? self::label($result['level']) : '';
    }
}

<?php
/*
Admissions Pipeline — EligibilityEvaluator
Stateless service: evaluates applicant responses against eligibility criteria.
*/

namespace Gibbon\Module\AdmissionsPipeline;

class EligibilityEvaluator
{
    /**
     * Evaluate responses against criteria.
     *
     * @param  array $criteria  Rows from admissionsPipelineEligibilityCriteria
     * @param  array $responses Assoc array: criteriaID => userValue
     * @return array ['overall' => 'Eligible'|'Ineligible', 'details' => [...]]
     */
    public function evaluate(array $criteria, array $responses): array
    {
        $details   = [];
        $allPassed = true;

        foreach ($criteria as $criterion) {
            $id        = $criterion['admissionsPipelineEligibilityCriteriaID'];
            $type      = $criterion['type'];
            $required  = $criterion['isRequired'] === 'Y';
            $passValue = json_decode($criterion['passValue'] ?? '{}', true) ?: [];
            $response  = $responses[$id] ?? null;

            $passed = $this->evaluateCriterion($type, $passValue, $response);

            $details[] = [
                'criteriaID' => $id,
                'name'       => $criterion['name'],
                'type'       => $type,
                'response'   => $response,
                'passed'     => $passed,
                'required'   => $required,
            ];

            if ($required && !$passed) {
                $allPassed = false;
            }
        }

        return [
            'overall' => $allPassed ? 'Eligible' : 'Ineligible',
            'details' => $details,
        ];
    }

    /**
     * Evaluate a single criterion.
     */
    private function evaluateCriterion(string $type, array $passValue, $response): bool
    {
        if ($response === null || $response === '') {
            return false;
        }

        switch ($type) {
            case 'yes_no':
                return strtoupper((string) $response) === strtoupper((string) ($passValue['value'] ?? 'Y'));

            case 'numeric_min':
                return is_numeric($response) && (float) $response >= (float) ($passValue['min'] ?? 0);

            case 'numeric_max':
                return is_numeric($response) && (float) $response <= (float) ($passValue['max'] ?? 0);

            case 'numeric_range':
                return is_numeric($response)
                    && (float) $response >= (float) ($passValue['min'] ?? 0)
                    && (float) $response <= (float) ($passValue['max'] ?? PHP_INT_MAX);

            case 'select_one':
                $options = $passValue['options'] ?? [];
                return in_array((string) $response, array_map('strval', $options), true);

            case 'freetext':
                // Freetext always passes in auto-evaluation; it exists for admin review
                return true;

            default:
                return false;
        }
    }
}

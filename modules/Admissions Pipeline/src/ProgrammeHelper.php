<?php
namespace Gibbon\Module\AdmissionsPipeline;

use Gibbon\Contracts\Database\Connection;

/**
 * Builds a unified programme list from three sources:
 *   1. Custom programmes defined in the pipelineProgrammes setting
 *   2. Gibbon courses (gibbonCourse) for the current school year
 *   3. Existing programmeInterest values already entered on leads
 *
 * Returns a de-duplicated, sorted associative array suitable for <select> dropdowns.
 */
class ProgrammeHelper
{
    /**
     * @param  Connection  $pdo
     * @param  string      $customSetting  Comma-separated custom programme names from gibbonSetting
     * @param  string|null $gibbonSchoolYearID  Current school year (null = skip courses)
     * @return array  ['Programme Name' => 'Programme Name', ...]
     */
    public static function getOptions(Connection $pdo, string $customSetting = '', ?string $gibbonSchoolYearID = null): array
    {
        $programmes = [];

        // 1. Custom setting values
        if (!empty($customSetting)) {
            foreach (explode(',', $customSetting) as $p) {
                $p = trim($p);
                if ($p !== '') $programmes[$p] = $p;
            }
        }

        // 2. Gibbon courses for the current school year
        if (!empty($gibbonSchoolYearID)) {
            $courses = $pdo->select(
                "SELECT DISTINCT name FROM gibbonCourse
                 WHERE gibbonSchoolYearID = :yr
                 ORDER BY name",
                ['yr' => $gibbonSchoolYearID]
            )->fetchAll(\PDO::FETCH_COLUMN);

            foreach ($courses as $name) {
                $programmes[$name] = $name;
            }
        }

        // 3. Existing values on lead records (catches anything entered as free text historically)
        $existing = $pdo->select(
            "SELECT DISTINCT programmeInterest FROM admissionsPipelineLead
             WHERE programmeInterest != '' ORDER BY programmeInterest"
        )->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($existing as $name) {
            $programmes[$name] = $name;
        }

        ksort($programmes);
        return $programmes;
    }
}

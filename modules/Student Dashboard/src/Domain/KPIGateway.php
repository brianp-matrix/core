<?php
/*
Student Dashboard module — KPIGateway
Computes and caches KPI tile values for the student dashboard.
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryableGateway;

class KPIGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'studentDashboardKPI';
    private static $primaryKey = 'studentDashboardKPIID';
    private static $searchable = [];

    /**
     * Get cached KPIs if still fresh, otherwise recompute.
     */
    public function getKPIs($gibbonPersonID, $gibbonSchoolYearID, $cacheTTL = 3600)
    {
        // Check cache
        $cached = $this->db()->selectOne(
            "SELECT *, TIMESTAMPDIFF(SECOND, timestampComputed, NOW()) AS age
             FROM studentDashboardKPI
             WHERE gibbonPersonID = :gibbonPersonID AND gibbonSchoolYearID = :gibbonSchoolYearID",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
        );

        if (!empty($cached) && $cached['age'] < $cacheTTL) {
            return $cached;
        }

        // Recompute
        $kpis = $this->computeKPIs($gibbonPersonID, $gibbonSchoolYearID);

        // Upsert cache
        $this->db()->statement(
            "INSERT INTO studentDashboardKPI
                (gibbonPersonID, gibbonSchoolYearID, attendancePercent, gradeAverage,
                 behaviourPositive, behaviourNegative, outstandingDocuments, timestampComputed)
             VALUES (:gibbonPersonID, :gibbonSchoolYearID, :attendancePercent, :gradeAverage,
                     :behaviourPositive, :behaviourNegative, :outstandingDocuments, NOW())
             ON DUPLICATE KEY UPDATE
                attendancePercent = VALUES(attendancePercent),
                gradeAverage = VALUES(gradeAverage),
                behaviourPositive = VALUES(behaviourPositive),
                behaviourNegative = VALUES(behaviourNegative),
                outstandingDocuments = VALUES(outstandingDocuments),
                timestampComputed = NOW()",
            $kpis
        );

        return $kpis;
    }

    /**
     * Compute live KPI values from source tables.
     */
    protected function computeKPIs($gibbonPersonID, $gibbonSchoolYearID)
    {
        $params = ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID];

        // Attendance percentage (form group context, current school year)
        $attendance = $this->db()->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN ac.direction = 'In' THEN 1 ELSE 0 END) AS present
             FROM gibbonAttendanceLogPerson AS alp
             JOIN gibbonAttendanceCode AS ac ON ac.gibbonAttendanceCodeID = alp.gibbonAttendanceCodeID
             JOIN gibbonSchoolYear AS sy ON sy.gibbonSchoolYearID = :gibbonSchoolYearID
             WHERE alp.gibbonPersonID = :gibbonPersonID
               AND alp.context = 'Form Group'
               AND alp.date BETWEEN sy.firstDay AND sy.lastDay",
            $params
        );
        $attendancePercent = ($attendance && $attendance['total'] > 0)
            ? round(($attendance['present'] / $attendance['total']) * 100, 2)
            : null;

        // Grade average (markbook raw scores, current school year)
        $grade = $this->db()->selectOne(
            "SELECT AVG(CAST(me.attainmentValueRaw AS DECIMAL(10,2))) AS avg
             FROM gibbonMarkbookEntry AS me
             JOIN gibbonMarkbookColumn AS mc ON mc.gibbonMarkbookColumnID = me.gibbonMarkbookColumnID
             JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = mc.gibbonCourseClassID
             JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
             WHERE me.gibbonPersonIDStudent = :gibbonPersonID
               AND c.gibbonSchoolYearID = :gibbonSchoolYearID
               AND me.attainmentValueRaw IS NOT NULL
               AND me.attainmentValueRaw != ''",
            $params
        );
        $gradeAverage = ($grade && $grade['avg'] !== null) ? round($grade['avg'], 2) : null;

        // Behaviour counts
        $behaviour = $this->db()->selectOne(
            "SELECT
                SUM(CASE WHEN type = 'Positive' THEN 1 ELSE 0 END) AS positive,
                SUM(CASE WHEN type = 'Negative' THEN 1 ELSE 0 END) AS negative
             FROM gibbonBehaviour
             WHERE gibbonPersonID = :gibbonPersonID
               AND gibbonSchoolYearID = :gibbonSchoolYearID",
            $params
        );
        $behaviourPositive = (int) ($behaviour['positive'] ?? 0);
        $behaviourNegative = (int) ($behaviour['negative'] ?? 0);

        // Outstanding documents (from pipeline if linked)
        $docs = $this->db()->selectOne(
            "SELECT COUNT(*) AS total
             FROM admissionsPipelineDocument AS doc
             JOIN admissionsPipelineLead AS pLead ON pLead.admissionsPipelineLeadID = doc.admissionsPipelineLeadID
             WHERE pLead.gibbonPersonIDStudent = :gibbonPersonID
               AND doc.status IN ('Not Submitted', 'Rejected')",
            ['gibbonPersonID' => $gibbonPersonID]
        );
        $outstandingDocuments = (int) ($docs['total'] ?? 0);

        return [
            'gibbonPersonID'     => $gibbonPersonID,
            'gibbonSchoolYearID' => $gibbonSchoolYearID,
            'attendancePercent'  => $attendancePercent,
            'gradeAverage'       => $gradeAverage,
            'behaviourPositive'  => $behaviourPositive,
            'behaviourNegative'  => $behaviourNegative,
            'outstandingDocuments' => $outstandingDocuments,
        ];
    }
}

<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class GradeImportGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineGradeImport';
    private static $primaryKey = 'admissionsPipelineGradeImportID';
    private static $searchable = ['subject', 'grade'];

    /**
     * Paginated list of imported grades for approval.
     */
    public function queryGrades(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineGradeImport AS g')
            ->cols([
                'g.admissionsPipelineGradeImportID',
                'g.admissionsPipelineLeadID',
                'g.subject',
                'g.grade',
                'g.gradeMax',
                'g.source',
                'g.status',
                'g.timestampCreated',
                "CONCAT(l.preferredName, ' ', l.surname) AS studentName",
                'l.email AS studentEmail',
            ])
            ->leftJoin('admissionsPipelineLead AS l', 'l.admissionsPipelineLeadID = g.admissionsPipelineLeadID')
            ->where('(l.gibbonSchoolYearID = :yr OR l.gibbonSchoolYearID IS NULL)')
            ->bindValue('yr', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'status' => function ($query, $status) {
                return $query->where('g.status = :status')->bindValue('status', $status);
            },
            'source' => function ($query, $source) {
                return $query->where('g.source = :source')->bindValue('source', $source);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Get all grades for a specific lead.
     */
    public function getGradesForLead($leadID)
    {
        return $this->db()->select(
            "SELECT * FROM admissionsPipelineGradeImport
             WHERE admissionsPipelineLeadID = :leadID
             ORDER BY subject ASC",
            ['leadID' => $leadID]
        )->fetchAll();
    }

    /**
     * Look up a grade by Moodle grade ID to prevent duplicate imports.
     */
    public function getByMoodleID($moodleGradeID)
    {
        if (empty($moodleGradeID)) return null;
        return $this->db()->selectOne(
            "SELECT * FROM admissionsPipelineGradeImport WHERE moodleGradeID = :id",
            ['id' => $moodleGradeID]
        );
    }
}

<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class RatificationGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineRatification';
    private static $primaryKey = 'admissionsPipelineRatificationID';
    private static $searchable = ['programme', 'academicYear', 'notes'];

    /**
     * Paginated list of ratification records.
     */
    public function queryRatifications(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineRatification AS r')
            ->cols([
                'r.admissionsPipelineRatificationID',
                'r.admissionsPipelineLeadID',
                'r.status',
                'r.decision',
                'r.programme',
                'r.academicYear',
                'r.notes',
                'r.timestampCreated',
                'r.timestampDecision',
                "CONCAT(l.preferredName, ' ', l.surname) AS studentName",
                'l.email AS studentEmail',
                "CONCAT(d.preferredName, ' ', d.surname) AS decisionByName",
            ])
            ->leftJoin('admissionsPipelineLead AS l', 'l.admissionsPipelineLeadID = r.admissionsPipelineLeadID')
            ->leftJoin('gibbonPerson AS d', 'd.gibbonPersonID = r.gibbonPersonIDDecision')
            ->where('l.gibbonSchoolYearID = :yr')
            ->bindValue('yr', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'status' => function ($query, $status) {
                return $query->where('r.status = :status')->bindValue('status', $status);
            },
            'decision' => function ($query, $decision) {
                return $query->where('r.decision = :decision')->bindValue('decision', $decision);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Get all ratification records for a lead.
     */
    public function getRatificationsForLead($leadID)
    {
        return $this->db()->select(
            "SELECT r.*, CONCAT(d.preferredName, ' ', d.surname) AS decisionByName
             FROM admissionsPipelineRatification AS r
             LEFT JOIN gibbonPerson AS d ON d.gibbonPersonID = r.gibbonPersonIDDecision
             WHERE r.admissionsPipelineLeadID = :leadID
             ORDER BY r.timestampCreated DESC",
            ['leadID' => $leadID]
        )->fetchAll();
    }
}

<?php
/*
Admissions Pipeline — EligibilitySubmissionGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class EligibilitySubmissionGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineEligibilitySubmission';
    private static $primaryKey = 'admissionsPipelineEligibilitySubmissionID';
    private static $searchable = [];

    /**
     * Paginated list of submissions needing review.
     */
    public function querySubmissionsForReview(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineEligibilitySubmission AS s')
            ->cols([
                's.admissionsPipelineEligibilitySubmissionID',
                's.admissionsPipelineLeadID',
                's.result',
                's.reviewMode',
                's.flaggedForReview',
                's.adminNotes',
                's.timestampCreated',
                's.timestampReviewed',
                'l.surname',
                'l.preferredName',
                'l.email',
                'l.programmeInterest',
            ])
            ->join('INNER', 'admissionsPipelineLead AS l', 'l.admissionsPipelineLeadID = s.admissionsPipelineLeadID');

        $criteria->addFilterRules([
            'result' => function ($query, $result) {
                return $query->where('s.result = :result')->bindValue('result', $result);
            },
            'flaggedForReview' => function ($query, $flagged) {
                return $query->where('s.flaggedForReview = :flagged')->bindValue('flagged', $flagged);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Latest submission for a lead.
     */
    public function getLatestByLead($admissionsPipelineLeadID)
    {
        return $this->db()->selectOne(
            "SELECT * FROM admissionsPipelineEligibilitySubmission
             WHERE admissionsPipelineLeadID = :leadID
             ORDER BY timestampCreated DESC LIMIT 1",
            ['leadID' => $admissionsPipelineLeadID]
        );
    }
}

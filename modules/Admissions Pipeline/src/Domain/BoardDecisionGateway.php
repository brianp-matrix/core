<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — BoardDecisionGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class BoardDecisionGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineBoardDecision';
    private static $primaryKey = 'admissionsPipelineBoardDecisionID';
    private static $searchable = ['l.surname', 'l.preferredName', 'l.programmeInterest'];

    /**
     * Get the board decision record for a given lead.
     */
    public function getDecisionByLeadID($leadID)
    {
        return $this->db()->selectOne(
            "SELECT bd.*,
                    CONCAT(p.preferredName, ' ', p.surname) AS decisionByName
             FROM admissionsPipelineBoardDecision AS bd
             LEFT JOIN gibbonPerson AS p ON p.gibbonPersonID = bd.gibbonPersonIDDecision
             WHERE bd.admissionsPipelineLeadID = :leadID",
            ['leadID' => $leadID]
        );
    }

    /**
     * Paginated list of board decisions joined to lead details.
     */
    public function queryDecisions(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineLead AS l')
            ->cols([
                'l.admissionsPipelineLeadID',
                'l.surname',
                'l.preferredName',
                'l.programmeInterest',
                'l.intakeYear',
                'l.status AS leadStatus',
                'bd.admissionsPipelineBoardDecisionID',
                'bd.decision',
                'bd.weightedScore',
                'bd.reviewerCount',
                'bd.notes',
                'bd.conditions',
                'bd.gibbonPersonIDDecision',
                'bd.timestampDecision',
                "CONCAT(p.preferredName, ' ', p.surname) AS decisionByName",
                "COALESCE(bd.decision, 'Pending Review') AS decisionDisplay",
            ])
            ->leftJoin('admissionsPipelineBoardDecision AS bd',
                'bd.admissionsPipelineLeadID = l.admissionsPipelineLeadID')
            ->leftJoin('gibbonPerson AS p', 'p.gibbonPersonID = bd.gibbonPersonIDDecision')
            ->where('l.gibbonSchoolYearID = :gibbonSchoolYearID')
            ->bindValue('gibbonSchoolYearID', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('l.programmeInterest = :programme')
                             ->bindValue('programme', $programme);
            },
            'decision' => function ($query, $decision) {
                if ($decision === 'Pending Review') {
                    return $query->where('(bd.decision IS NULL OR bd.decision = :decision)')
                                 ->bindValue('decision', $decision);
                }
                return $query->where('bd.decision = :decision')
                             ->bindValue('decision', $decision);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Insert or update the board decision for a lead.
     * Uses ON DUPLICATE KEY UPDATE since leadID has a UNIQUE constraint.
     */
    public function insertOrUpdateDecision($leadID, array $data)
    {
        $existing = $this->getDecisionByLeadID($leadID);

        if (!empty($existing)) {
            return $this->update($existing['admissionsPipelineBoardDecisionID'], array_merge($data, [
                'admissionsPipelineLeadID' => $leadID,
            ]));
        }

        return $this->insert(array_merge($data, [
            'admissionsPipelineLeadID' => $leadID,
        ]));
    }
}

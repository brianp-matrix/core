<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — ScoringGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class ScoringGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineScoringCriteria';
    private static $primaryKey = 'admissionsPipelineScoringCriteriaID';
    private static $searchable = ['name', 'description'];

    /**
     * Paginated list of all scoring criteria for admin management.
     */
    public function queryCriteria(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineScoringCriteria AS sc')
            ->cols([
                'sc.admissionsPipelineScoringCriteriaID',
                'sc.name',
                'sc.description',
                'sc.maxScore',
                'sc.weight',
                'sc.programme',
                'sc.sortOrder',
                'sc.active',
                'sc.timestampCreated',
            ])
            ->orderBy(['sc.sortOrder ASC', 'sc.name ASC']);

        $criteria->addFilterRules([
            'active' => function ($query, $active) {
                return $query->where('sc.active = :active')->bindValue('active', $active);
            },
            'programme' => function ($query, $programme) {
                return $query->where('sc.programme = :programme')->bindValue('programme', $programme);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Get all active scoring criteria, optionally filtered by programme.
     */
    public function getActiveCriteria($programme = null)
    {
        $sql  = "SELECT * FROM admissionsPipelineScoringCriteria WHERE active = 'Y'";
        $data = [];

        if (!empty($programme)) {
            $sql .= " AND (programme = :programme OR programme = '' OR programme IS NULL)";
            $data['programme'] = $programme;
        }

        $sql .= " ORDER BY sortOrder ASC, name ASC";

        return $this->db()->select($sql, $data)->fetchAll();
    }

    /**
     * All scores for a lead, joined to reviewer name and criteria name.
     */
    public function getScoresForLead($leadID)
    {
        return $this->db()->select(
            "SELECT rs.*,
                    sc.name AS criteriaName,
                    sc.maxScore,
                    sc.weight,
                    sc.sortOrder,
                    CONCAT(p.preferredName, ' ', p.surname) AS reviewerName
             FROM admissionsPipelineReviewScore AS rs
             JOIN admissionsPipelineScoringCriteria AS sc
                  ON sc.admissionsPipelineScoringCriteriaID = rs.admissionsPipelineScoringCriteriaID
             JOIN gibbonPerson AS p ON p.gibbonPersonID = rs.gibbonPersonID
             WHERE rs.admissionsPipelineLeadID = :leadID
             ORDER BY sc.sortOrder ASC, sc.name ASC, p.surname ASC, p.preferredName ASC",
            ['leadID' => $leadID]
        )->fetchAll();
    }

    /**
     * A single reviewer's scores for a given lead (one row per criteria).
     */
    public function getScoresByReviewer($leadID, $personID)
    {
        return $this->db()->select(
            "SELECT rs.*,
                    sc.name AS criteriaName,
                    sc.maxScore,
                    sc.weight,
                    sc.description AS criteriaDescription,
                    sc.sortOrder
             FROM admissionsPipelineScoringCriteria AS sc
             LEFT JOIN admissionsPipelineReviewScore AS rs
                  ON rs.admissionsPipelineScoringCriteriaID = sc.admissionsPipelineScoringCriteriaID
                  AND rs.admissionsPipelineLeadID = :leadID
                  AND rs.gibbonPersonID = :personID
             WHERE sc.active = 'Y'
             ORDER BY sc.sortOrder ASC, sc.name ASC",
            ['leadID' => $leadID, 'personID' => $personID]
        )->fetchAll();
    }

    /**
     * Insert a new score row.
     */
    public function insertScore(array $data)
    {
        return $this->db()->insert(
            "INSERT INTO admissionsPipelineReviewScore
                (admissionsPipelineLeadID, admissionsPipelineScoringCriteriaID, gibbonPersonID, score, comment)
             VALUES (:leadID, :criteriaID, :personID, :score, :comment)",
            [
                'leadID'     => $data['admissionsPipelineLeadID'],
                'criteriaID' => $data['admissionsPipelineScoringCriteriaID'],
                'personID'   => $data['gibbonPersonID'],
                'score'      => $data['score'] ?? null,
                'comment'    => $data['comment'] ?? null,
            ]
        );
    }

    /**
     * Update an existing score row.
     */
    public function updateScore($id, array $data)
    {
        return $this->db()->update(
            "UPDATE admissionsPipelineReviewScore
             SET score = :score, comment = :comment
             WHERE admissionsPipelineReviewScoreID = :id",
            [
                'id'      => $id,
                'score'   => $data['score'] ?? null,
                'comment' => $data['comment'] ?? null,
            ]
        );
    }

    /**
     * Upsert a score — insert or update if (lead, criteria, person) already exists.
     */
    public function upsertScore(array $data)
    {
        return $this->db()->statement(
            "INSERT INTO admissionsPipelineReviewScore
                (admissionsPipelineLeadID, admissionsPipelineScoringCriteriaID, gibbonPersonID, score, comment)
             VALUES (:leadID, :criteriaID, :personID, :score, :comment)
             ON DUPLICATE KEY UPDATE score = VALUES(score), comment = VALUES(comment)",
            [
                'leadID'     => $data['admissionsPipelineLeadID'],
                'criteriaID' => $data['admissionsPipelineScoringCriteriaID'],
                'personID'   => $data['gibbonPersonID'],
                'score'      => isset($data['score']) && $data['score'] !== '' ? (int)$data['score'] : null,
                'comment'    => $data['comment'] ?? null,
            ]
        );
    }

    /**
     * Weighted average scores per criteria and overall, for a single lead.
     * Returns array with keys: criteria rows + 'overallWeightedScore', 'totalReviewers'.
     */
    public function getAggregateScores($leadID)
    {
        $rows = $this->db()->select(
            "SELECT sc.admissionsPipelineScoringCriteriaID,
                    sc.name AS criteriaName,
                    sc.maxScore,
                    sc.weight,
                    sc.sortOrder,
                    COUNT(rs.admissionsPipelineReviewScoreID) AS reviewerCount,
                    AVG(rs.score) AS avgScore,
                    AVG(rs.score / sc.maxScore * 100) AS avgPct
             FROM admissionsPipelineScoringCriteria AS sc
             LEFT JOIN admissionsPipelineReviewScore AS rs
                  ON rs.admissionsPipelineScoringCriteriaID = sc.admissionsPipelineScoringCriteriaID
                  AND rs.admissionsPipelineLeadID = :leadID
                  AND rs.score IS NOT NULL
             WHERE sc.active = 'Y'
             GROUP BY sc.admissionsPipelineScoringCriteriaID
             ORDER BY sc.sortOrder ASC, sc.name ASC",
            ['leadID' => $leadID]
        )->fetchAll();

        // Calculate overall weighted score (weighted average of avgPct values)
        $totalWeight      = 0;
        $weightedScoreSum = 0;
        $totalReviewers   = 0;

        foreach ($rows as $row) {
            if ($row['reviewerCount'] > 0) {
                $weightedScoreSum += $row['avgPct'] * $row['weight'];
                $totalWeight      += $row['weight'];
                $totalReviewers    = max($totalReviewers, $row['reviewerCount']);
            }
        }

        $overallWeightedScore = ($totalWeight > 0) ? round($weightedScoreSum / $totalWeight, 2) : null;

        return [
            'criteria'             => $rows,
            'overallWeightedScore' => $overallWeightedScore,
            'totalReviewers'       => $totalReviewers,
        ];
    }

    /**
     * Board dashboard summary: all leads for a school year with aggregate score and decision.
     * Returns a paginated result via QueryCriteria.
     */
    public function getLeadsWithScoreSummary(QueryCriteria $criteria, $gibbonSchoolYearID)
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
                'bd.decision',
                'bd.weightedScore',
                'bd.reviewerCount',
                'bd.conditions',
                'bd.admissionsPipelineBoardDecisionID',
                "COALESCE(bd.decision, 'Pending Review') AS decisionDisplay",
            ])
            ->leftJoin('admissionsPipelineBoardDecision AS bd',
                'bd.admissionsPipelineLeadID = l.admissionsPipelineLeadID')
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
}

<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — LeadGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class LeadGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineLead';
    private static $primaryKey = 'admissionsPipelineLeadID';
    private static $searchable = ['l.surname', 'l.preferredName', 'l.email', 'l.programmeInterest'];

    /**
     * Paginated list of leads, joinable to owner name.
     */
    public function queryLeads(QueryCriteria $criteria, $gibbonSchoolYearID, $ownerPersonID = null)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineLead AS l')
            ->cols([
                'l.admissionsPipelineLeadID',
                'l.status',
                'l.source',
                'l.surname',
                'l.preferredName',
                'l.email',
                'l.phone',
                'l.programmeInterest',
                'l.intakeYear',
                'l.gibbonAdmissionsApplicationID',
                'l.timestampCreated',
                'l.timestampModified',
                "CONCAT(owner.preferredName, ' ', owner.surname) AS ownerName",
            ])
            ->leftJoin('gibbonPerson AS owner', 'owner.gibbonPersonID = l.gibbonPersonIDOwner')
            ->where('l.gibbonSchoolYearID = :gibbonSchoolYearID')
            ->bindValue('gibbonSchoolYearID', $gibbonSchoolYearID);

        // If ownerPersonID supplied, restrict to that owner's leads (non-admin view)
        if ($ownerPersonID !== null) {
            $query->where('l.gibbonPersonIDOwner = :ownerPersonID')
                  ->bindValue('ownerPersonID', $ownerPersonID);
        }

        $criteria->addFilterRules([
            'status' => function ($query, $status) {
                return $query->where('l.status = :status')->bindValue('status', $status);
            },
            'source' => function ($query, $source) {
                return $query->where('l.source = :source')->bindValue('source', $source);
            },
            'programme' => function ($query, $programme) {
                return $query->where('l.programmeInterest LIKE :programme')
                             ->bindValue('programme', '%' . $programme . '%');
            },
            'intake' => function ($query, $intake) {
                return $query->where('l.intakeYear = :intake')->bindValue('intake', $intake);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Full lead record with owner name.
     */
    public function getLeadByID($admissionsPipelineLeadID)
    {
        return $this->db()->selectOne(
            "SELECT l.*, CONCAT(owner.preferredName, ' ', owner.surname) AS ownerName
             FROM admissionsPipelineLead AS l
             LEFT JOIN gibbonPerson AS owner ON owner.gibbonPersonID = l.gibbonPersonIDOwner
             WHERE l.admissionsPipelineLeadID = :id",
            ['id' => $admissionsPipelineLeadID]
        );
    }

    /**
     * Lead looked up by token (for applicant self-service view).
     */
    public function getLeadByToken($token)
    {
        return $this->db()->selectOne(
            "SELECT l.*, enq.token
             FROM admissionsPipelineWebEnquiry AS enq
             JOIN admissionsPipelineLead AS l ON l.admissionsPipelineLeadID = enq.admissionsPipelineLeadID
             WHERE enq.token = :token AND enq.status = 'Linked'",
            ['token' => $token]
        );
    }

    /**
     * Count of leads grouped by status — used for funnel report.
     */
    public function getStatusCounts($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT status, COUNT(*) AS total
             FROM admissionsPipelineLead
             WHERE gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY status
             ORDER BY FIELD(status,'New','Contacted','Interested','Eligibility Pending','Eligible','Visit/Interview','Applied','Withdrawn')",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Count of leads grouped by source.
     */
    public function getSourceCounts($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT source, COUNT(*) AS total
             FROM admissionsPipelineLead
             WHERE gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY source",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }
}

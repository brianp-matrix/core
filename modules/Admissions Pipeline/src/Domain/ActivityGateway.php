<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryableGateway;

class ActivityGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineActivity';
    private static $primaryKey = 'admissionsPipelineActivityID';

    public function getActivitiesForLead($admissionsPipelineLeadID)
    {
        return $this->db()->select(
            "SELECT act.*, CONCAT(p.preferredName, ' ', p.surname) AS staffName
             FROM admissionsPipelineActivity AS act
             LEFT JOIN gibbonPerson AS p ON p.gibbonPersonID = act.gibbonPersonID
             WHERE act.admissionsPipelineLeadID = :leadID
             ORDER BY act.timestamp DESC",
            ['leadID' => $admissionsPipelineLeadID]
        )->fetchAll();
    }

    public function logActivity($leadID, $personID, $type, $detail, $statusFrom = null, $statusTo = null)
    {
        return $this->insert([
            'admissionsPipelineLeadID' => $leadID,
            'gibbonPersonID'           => $personID,
            'type'                     => $type,
            'detail'                   => $detail,
            'statusFrom'               => $statusFrom,
            'statusTo'                 => $statusTo,
            'timestamp'                => date('Y-m-d H:i:s'),
        ]);
    }
}

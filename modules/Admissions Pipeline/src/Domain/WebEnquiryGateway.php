<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryableGateway;

class WebEnquiryGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineWebEnquiry';
    private static $primaryKey = 'admissionsPipelineWebEnquiryID';

    public function getPendingEnquiries()
    {
        return $this->db()->select(
            "SELECT * FROM admissionsPipelineWebEnquiry WHERE status = 'Pending' ORDER BY timestamp ASC"
        )->fetchAll();
    }

    public function getEnquiryByToken($token)
    {
        return $this->db()->selectOne(
            "SELECT * FROM admissionsPipelineWebEnquiry WHERE token = :token",
            ['token' => $token]
        );
    }

    /**
     * Creates a new web enquiry and returns its token for use in the confirmation email.
     */
    public function createEnquiry(array $data)
    {
        $token = bin2hex(random_bytes(32));
        $id = $this->insert([
            'token'        => $token,
            'surname'      => $data['surname']      ?? '',
            'preferredName'=> $data['preferredName'] ?? '',
            'email'        => $data['email']         ?? '',
            'phone'        => $data['phone']         ?? '',
            'programme'    => $data['programme']     ?? '',
            'message'      => $data['message']       ?? '',
            'ipAddress'    => $data['ipAddress']     ?? '',
            'status'       => 'Pending',
            'timestamp'    => date('Y-m-d H:i:s'),
        ]);
        return ['id' => $id, 'token' => $token];
    }

    /**
     * Links a web enquiry to a created lead record.
     */
    public function linkToLead($enquiryID, $leadID)
    {
        return $this->update($enquiryID, [
            'admissionsPipelineLeadID' => $leadID,
            'status'                   => 'Linked',
        ]);
    }
}

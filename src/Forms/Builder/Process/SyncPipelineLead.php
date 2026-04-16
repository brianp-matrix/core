<?php
/*
Gibbon: the flexible, open school platform

This process runs during application acceptance.
If the application originated from the Admissions Pipeline,
it updates the pipeline lead with the new student ID and
creates a board decision record so the Pipeline enrolment page works.
*/

namespace Gibbon\Forms\Builder\Process;

use Gibbon\Forms\Builder\AbstractFormProcess;
use Gibbon\Forms\Builder\FormBuilderInterface;
use Gibbon\Forms\Builder\Storage\FormDataInterface;
use Gibbon\Contracts\Database\Connection;

class SyncPipelineLead extends AbstractFormProcess
{
    protected $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function isEnabled(FormBuilderInterface $builder)
    {
        // Only run if the Pipeline tables exist
        try {
            $this->db->selectOne("SELECT 1 FROM admissionsPipelineLead LIMIT 1");
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function process(FormBuilderInterface $builder, FormDataInterface $formData)
    {
        $studentPersonID = $formData->getResult('gibbonPersonIDStudent');
        if (empty($studentPersonID)) {
            return;
        }

        // Find the pipeline lead linked to this application
        $applicationID = $formData->get('gibbonAdmissionsApplicationID')
            ?: $builder->getDetail('gibbonAdmissionsApplicationID')
            ?: $builder->getConfig('foreignTableID')
            ?: '';

        if (empty($applicationID)) {
            // Try to find it from the form data identifier
            $identifier = $formData->get('identifier', '');
            if (!empty($identifier)) {
                $applicationID = $this->db->selectOne(
                    "SELECT gibbonAdmissionsApplicationID FROM gibbonAdmissionsApplication WHERE identifier = :id",
                    ['id' => $identifier]
                );
            }
        }

        if (empty($applicationID)) {
            return;
        }

        // Find the pipeline lead
        $leadID = $this->db->selectOne(
            "SELECT admissionsPipelineLeadID FROM admissionsPipelineLead WHERE gibbonAdmissionsApplicationID = :appID LIMIT 1",
            ['appID' => $applicationID]
        );

        if (empty($leadID)) {
            return;
        }

        // Update the lead with the student person ID
        $this->db->update(
            "UPDATE admissionsPipelineLead SET gibbonPersonIDStudent = :personID, timestampModified = NOW()
             WHERE admissionsPipelineLeadID = :leadID",
            ['personID' => $studentPersonID, 'leadID' => $leadID]
        );

        // Create or update a board decision so the Pipeline enrolment page picks them up
        $existingDecision = $this->db->selectOne(
            "SELECT admissionsPipelineBoardDecisionID FROM admissionsPipelineBoardDecision WHERE admissionsPipelineLeadID = :leadID",
            ['leadID' => $leadID]
        );

        if (empty($existingDecision)) {
            $this->db->insert(
                "INSERT INTO admissionsPipelineBoardDecision
                    (admissionsPipelineLeadID, decision, notes, timestampCreated, timestampDecision)
                 VALUES
                    (:leadID, 'Unconditional Offer', 'Auto-created on application acceptance.', NOW(), NOW())",
                ['leadID' => $leadID]
            );
        } else {
            // If a decision already exists but isn't an offer, upgrade it
            $this->db->update(
                "UPDATE admissionsPipelineBoardDecision
                 SET decision = 'Enrolled', previousDecision = decision, timestampDecision = NOW()
                 WHERE admissionsPipelineLeadID = :leadID AND decision NOT IN ('Unconditional Offer', 'Enrolled')",
                ['leadID' => $leadID]
            );
        }

        // Log activity
        $this->db->insert(
            "INSERT INTO admissionsPipelineActivity (admissionsPipelineLeadID, gibbonPersonID, type, statusFrom, statusTo, detail)
             VALUES (:leadID, NULL, 'Conversion', 'Applied', 'Applied', 'Application accepted in Gibbon. Student record created and linked to pipeline.')",
            ['leadID' => $leadID]
        );

        $this->setResult($leadID);
    }

    public function rollback(FormBuilderInterface $builder, FormDataInterface $formData)
    {
        // No rollback needed — the lead sync is informational
    }
}

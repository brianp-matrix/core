<?php
/*
Gibbon: the flexible, open school platform

This process runs during application acceptance.
If the applicant selected "Company" billing and provided company details,
it creates or links a record in the Payments module's paymentCompany table
and assigns the student via paymentCompanyStudent.
*/

namespace Gibbon\Forms\Builder\Process;

use Gibbon\Forms\Builder\AbstractFormProcess;
use Gibbon\Forms\Builder\FormBuilderInterface;
use Gibbon\Forms\Builder\Storage\FormDataInterface;
use Gibbon\Contracts\Database\Connection;

class CreatePaymentCompany extends AbstractFormProcess
{
    protected $requiredFields = ['payment'];

    protected $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function isEnabled(FormBuilderInterface $builder)
    {
        // Only run if the Payments module tables exist
        try {
            $this->db->selectOne("SELECT 1 FROM paymentCompany LIMIT 1");
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function process(FormBuilderInterface $builder, FormDataInterface $formData)
    {
        // Only proceed if billing is set to Company and we have a company name
        $payment = $formData->get('payment', 'Family');
        $companyName = trim($formData->get('companyName', ''));
        $companyEmail = trim($formData->get('companyEmail', ''));

        if ($payment !== 'Company' || empty($companyName) || empty($companyEmail)) {
            return;
        }

        $studentPersonID = $formData->getResult('gibbonPersonIDStudent');
        if (empty($studentPersonID)) {
            return;
        }

        // Check if this company already exists in the Payments module (match by email)
        $existing = $this->db->selectOne(
            "SELECT paymentCompanyID FROM paymentCompany WHERE email = :email LIMIT 1",
            ['email' => $companyEmail]
        );

        // selectOne returns scalar for single-column queries
        $paymentCompanyID = is_array($existing) ? ($existing['paymentCompanyID'] ?? null) : ($existing ?: null);

        if (empty($paymentCompanyID)) {
            // Create new company
            $paymentCompanyID = $this->db->insert(
                "INSERT INTO paymentCompany (name, contactName, email, phone, address, active, timestampCreated)
                 VALUES (:name, :contactName, :email, :phone, :address, 'Y', NOW())",
                [
                    'name'        => $companyName,
                    'contactName' => trim($formData->get('companyContact', '')),
                    'email'       => $companyEmail,
                    'phone'       => trim($formData->get('companyPhone', '')),
                    'address'     => trim($formData->get('companyAddress', '')),
                ]
            );
        } else {
            // Update existing company details in case they've changed
            $this->db->update(
                "UPDATE paymentCompany SET name = :name, contactName = :contactName, phone = :phone, address = :address
                 WHERE paymentCompanyID = :id",
                [
                    'name'        => $companyName,
                    'contactName' => trim($formData->get('companyContact', '')),
                    'phone'       => trim($formData->get('companyPhone', '')),
                    'address'     => trim($formData->get('companyAddress', '')),
                    'id'          => $paymentCompanyID,
                ]
            );
        }

        if (empty($paymentCompanyID)) {
            return;
        }

        // Link the student to this company
        $schoolYearID = $builder->getDetail('gibbonSchoolYearID')
            ?: $formData->get('gibbonSchoolYearID', '');

        // Check if link already exists
        $existingLink = $this->db->selectOne(
            "SELECT paymentCompanyStudentID FROM paymentCompanyStudent
             WHERE paymentCompanyID = :companyID AND gibbonPersonID = :personID AND gibbonSchoolYearID = :yearID LIMIT 1",
            ['companyID' => $paymentCompanyID, 'personID' => $studentPersonID, 'yearID' => $schoolYearID]
        );

        if (empty($existingLink)) {
            $this->db->insert(
                "INSERT INTO paymentCompanyStudent (paymentCompanyID, gibbonPersonID, gibbonSchoolYearID)
                 VALUES (:companyID, :personID, :yearID)",
                ['companyID' => $paymentCompanyID, 'personID' => $studentPersonID, 'yearID' => $schoolYearID]
            );
        }

        $formData->setResult('paymentCompanyID', $paymentCompanyID);
        $this->setResult($paymentCompanyID);
    }

    public function rollback(FormBuilderInterface $builder, FormDataInterface $formData)
    {
        // Don't delete companies on rollback — they may be shared across students.
        // Only remove the student link if we created one.
        $paymentCompanyID = $formData->getResult('paymentCompanyID');
        $studentPersonID  = $formData->getResult('gibbonPersonIDStudent');

        if (!empty($paymentCompanyID) && !empty($studentPersonID)) {
            $this->db->delete(
                "DELETE FROM paymentCompanyStudent WHERE paymentCompanyID = :companyID AND gibbonPersonID = :personID",
                ['companyID' => $paymentCompanyID, 'personID' => $studentPersonID]
            );
        }
    }
}

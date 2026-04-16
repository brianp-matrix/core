<?php
namespace Gibbon\Module\Payments\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class PaymentGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'paymentTransaction';
    private static $primaryKey = 'paymentTransactionID';
    private static $searchable = [];

    // ---- Programme Fees ----

    public function getFeeByProgramme($gibbonSchoolYearID, $programme)
    {
        return $this->db()->selectOne(
            "SELECT * FROM paymentProgrammeFee
             WHERE gibbonSchoolYearID = :yearID AND programme = :programme AND active = 'Y'",
            ['yearID' => $gibbonSchoolYearID, 'programme' => $programme]
        );
    }

    public function queryFees(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('paymentProgrammeFee AS f')
            ->cols(['f.*'])
            ->where('f.gibbonSchoolYearID = :yearID')
            ->bindValue('yearID', $gibbonSchoolYearID);

        return $this->runQuery($query, $criteria);
    }

    public function insertFee($data)
    {
        $cols = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO paymentProgrammeFee ($cols) VALUES ($holders)", $data);
    }

    public function updateFee($feeID, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['feeID'] = $feeID;
        return $this->db()->statement("UPDATE paymentProgrammeFee SET $sets WHERE paymentProgrammeFeeID = :feeID", $data);
    }

    public function deleteFee($feeID)
    {
        $this->db()->statement("DELETE FROM paymentPlanStage WHERE paymentProgrammeFeeID = :feeID", ['feeID' => $feeID]);
        return $this->db()->statement("DELETE FROM paymentProgrammeFee WHERE paymentProgrammeFeeID = :feeID", ['feeID' => $feeID]);
    }

    public function getFeeByID($feeID)
    {
        return $this->db()->selectOne(
            "SELECT * FROM paymentProgrammeFee WHERE paymentProgrammeFeeID = :feeID",
            ['feeID' => $feeID]
        );
    }

    // ---- Plan Stages ----

    public function getStagesForFee($feeID)
    {
        return $this->db()->select(
            "SELECT * FROM paymentPlanStage WHERE paymentProgrammeFeeID = :feeID ORDER BY sortOrder",
            ['feeID' => $feeID]
        )->fetchAll();
    }

    public function queryStages(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('paymentPlanStage AS s')
            ->cols(['s.*', 'f.programme', 'f.name AS planName', 'f.feeAmount', 'f.currency'])
            ->innerJoin('paymentProgrammeFee AS f', 'f.paymentProgrammeFeeID = s.paymentProgrammeFeeID')
            ->where('f.gibbonSchoolYearID = :yearID')
            ->bindValue('yearID', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('f.programme = :programme')->bindValue('programme', $programme);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    public function insertStage($data)
    {
        $cols = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO paymentPlanStage ($cols) VALUES ($holders)", $data);
    }

    public function updateStage($stageID, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['stageID'] = $stageID;
        return $this->db()->statement("UPDATE paymentPlanStage SET $sets WHERE paymentPlanStageID = :stageID", $data);
    }

    public function deleteStage($stageID)
    {
        return $this->db()->statement("DELETE FROM paymentPlanStage WHERE paymentPlanStageID = :stageID", ['stageID' => $stageID]);
    }

    public function getStageByID($stageID)
    {
        return $this->db()->selectOne(
            "SELECT s.*, f.programme, f.feeAmount, f.currency
             FROM paymentPlanStage s
             JOIN paymentProgrammeFee f ON f.paymentProgrammeFeeID = s.paymentProgrammeFeeID
             WHERE s.paymentPlanStageID = :stageID",
            ['stageID' => $stageID]
        );
    }

    // ---- Transactions ----

    public function queryTransactions(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('paymentTransaction AS t')
            ->cols([
                't.*',
                's.name AS stageName',
                's.dueDate',
                'f.programme',
                "CONCAT(p.preferredName, ' ', p.surname) AS studentName",
                'p.studentID',
                'co.name AS companyName',
                'co.paymentCompanyID AS companyID',
            ])
            ->leftJoin('paymentPlanStage AS s', 's.paymentPlanStageID = t.paymentPlanStageID')
            ->leftJoin('paymentProgrammeFee AS f', 'f.paymentProgrammeFeeID = t.paymentProgrammeFeeID')
            ->innerJoin('gibbonPerson AS p', 'p.gibbonPersonID = t.gibbonPersonID')
            ->leftJoin('paymentCompany AS co', 'co.paymentCompanyID = t.paymentCompanyID')
            ->where('f.gibbonSchoolYearID = :yearID OR f.gibbonSchoolYearID IS NULL')
            ->bindValue('yearID', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'status' => function ($query, $status) {
                return $query->where('t.status = :status')->bindValue('status', $status);
            },
            'programme' => function ($query, $programme) {
                return $query->where('f.programme = :programme')->bindValue('programme', $programme);
            },
            'company' => function ($query, $companyID) {
                return $query->where('t.paymentCompanyID = :companyID')->bindValue('companyID', $companyID);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    public function getStudentPaymentSchedule($gibbonPersonID, $gibbonSchoolYearID)
    {
        $fee = null;
        $programmeStr = '';

        // 1. Check for a manually assigned fee first
        $manualAssignment = $this->db()->selectOne(
            "SELECT sf.paymentProgrammeFeeID, f.programme
             FROM paymentStudentFee AS sf
             JOIN paymentProgrammeFee AS f ON f.paymentProgrammeFeeID = sf.paymentProgrammeFeeID
             WHERE sf.gibbonPersonID = :gibbonPersonID
               AND f.gibbonSchoolYearID = :gibbonSchoolYearID
               AND f.active = 'Y'
             ORDER BY sf.timestampCreated DESC LIMIT 1",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
        );

        if (!empty($manualAssignment) && is_array($manualAssignment)) {
            $fee = $this->getFeeByID($manualAssignment['paymentProgrammeFeeID']);
            $programmeStr = $manualAssignment['programme'] ?? '';
        }

        // 2. Fall back to pipeline programme lookup
        if (empty($fee)) {
            $programme = $this->db()->selectOne(
                "SELECT pLead.programmeInterest
                 FROM admissionsPipelineLead AS pLead
                 WHERE pLead.gibbonPersonIDStudent = :gibbonPersonID
                 ORDER BY pLead.timestampCreated DESC LIMIT 1",
                ['gibbonPersonID' => $gibbonPersonID]
            );

            $programmeStr = is_array($programme) ? ($programme['programmeInterest'] ?? '') : (string) $programme;
            if (!empty($programmeStr)) {
                $fee = $this->getFeeByProgramme($gibbonSchoolYearID, $programmeStr);
            }
        }

        if (empty($fee)) return ['fee' => null, 'stages' => [], 'transactions' => [], 'programme' => $programmeStr];

        $stages = $this->getStagesForFee($fee['paymentProgrammeFeeID']);

        $transactions = $this->db()->select(
            "SELECT t.*, s.name AS stageName, s.dueDate
             FROM paymentTransaction t
             LEFT JOIN paymentPlanStage s ON s.paymentPlanStageID = t.paymentPlanStageID
             WHERE t.gibbonPersonID = :gibbonPersonID
               AND t.paymentProgrammeFeeID = :feeID
             ORDER BY s.sortOrder, t.timestampCreated",
            ['gibbonPersonID' => $gibbonPersonID, 'feeID' => $fee['paymentProgrammeFeeID']]
        )->fetchAll();

        return ['fee' => $fee, 'stages' => $stages, 'transactions' => $transactions, 'programme' => $programmeStr];
    }

    // ---- Manual Fee Assignment ----

    public function assignFeeToStudent($gibbonPersonID, $paymentProgrammeFeeID, $gibbonPersonIDAssigned, $notes = null)
    {
        return $this->db()->insert(
            "INSERT INTO paymentStudentFee (gibbonPersonID, paymentProgrammeFeeID, gibbonPersonIDAssigned, notes)
             VALUES (:gibbonPersonID, :feeID, :assignedBy, :notes)
             ON DUPLICATE KEY UPDATE paymentProgrammeFeeID = VALUES(paymentProgrammeFeeID), notes = VALUES(notes)",
            ['gibbonPersonID' => $gibbonPersonID, 'feeID' => $paymentProgrammeFeeID, 'assignedBy' => $gibbonPersonIDAssigned, 'notes' => $notes]
        );
    }

    public function getStudentFeeAssignment($gibbonPersonID, $gibbonSchoolYearID)
    {
        return $this->db()->selectOne(
            "SELECT sf.*, f.programme, f.feeAmount, f.currency
             FROM paymentStudentFee AS sf
             JOIN paymentProgrammeFee AS f ON f.paymentProgrammeFeeID = sf.paymentProgrammeFeeID
             WHERE sf.gibbonPersonID = :gibbonPersonID
               AND f.gibbonSchoolYearID = :gibbonSchoolYearID",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
        );
    }

    public function removeStudentFeeAssignment($gibbonPersonID, $paymentProgrammeFeeID)
    {
        return $this->db()->statement(
            "DELETE FROM paymentStudentFee WHERE gibbonPersonID = :gibbonPersonID AND paymentProgrammeFeeID = :feeID",
            ['gibbonPersonID' => $gibbonPersonID, 'feeID' => $paymentProgrammeFeeID]
        );
    }

    public function insertTransaction($data)
    {
        $cols = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO paymentTransaction ($cols) VALUES ($holders)", $data);
    }

    public function updateTransactionByStripeSession($sessionID, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['sessionID'] = $sessionID;
        return $this->db()->statement(
            "UPDATE paymentTransaction SET $sets WHERE stripeCheckoutSessionID = :sessionID",
            $data
        );
    }

    public function getTransactionByID($txnID)
    {
        return $this->db()->selectOne(
            "SELECT t.*, s.name AS stageName, f.programme
             FROM paymentTransaction t
             LEFT JOIN paymentPlanStage s ON s.paymentPlanStageID = t.paymentPlanStageID
             LEFT JOIN paymentProgrammeFee f ON f.paymentProgrammeFeeID = t.paymentProgrammeFeeID
             WHERE t.paymentTransactionID = :txnID",
            ['txnID' => $txnID]
        );
    }

    public function getOutstandingTotal($gibbonPersonID, $feeID)
    {
        return (float) $this->db()->selectOne(
            "SELECT COALESCE(SUM(amount), 0)
             FROM paymentTransaction
             WHERE gibbonPersonID = :gibbonPersonID
               AND paymentProgrammeFeeID = :feeID
               AND status = 'Paid'",
            ['gibbonPersonID' => $gibbonPersonID, 'feeID' => $feeID]
        );
    }

    // ---- Companies ----

    public function insertCompany($data)
    {
        $cols = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO paymentCompany ($cols) VALUES ($holders)", $data);
    }

    public function updateCompany($companyID, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['companyID'] = $companyID;
        return $this->db()->statement("UPDATE paymentCompany SET $sets WHERE paymentCompanyID = :companyID", $data);
    }

    public function deleteCompany($companyID)
    {
        $this->db()->statement("DELETE FROM paymentCompanyStudent WHERE paymentCompanyID = :companyID", ['companyID' => $companyID]);
        return $this->db()->statement("DELETE FROM paymentCompany WHERE paymentCompanyID = :companyID", ['companyID' => $companyID]);
    }

    public function getCompanyByID($companyID)
    {
        return $this->db()->selectOne(
            "SELECT * FROM paymentCompany WHERE paymentCompanyID = :companyID",
            ['companyID' => $companyID]
        );
    }

    public function queryCompanies(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('paymentCompany AS c')
            ->cols([
                'c.*',
                "(SELECT COUNT(*) FROM paymentCompanyStudent cs WHERE cs.paymentCompanyID = c.paymentCompanyID) AS studentCount",
            ]);

        $criteria->addFilterRules([
            'active' => function ($query, $active) {
                return $query->where('c.active = :active')->bindValue('active', $active);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    public function getCompanyByAccessToken($accessID, $accessToken)
    {
        return $this->db()->selectOne(
            "SELECT * FROM paymentCompany
             WHERE accessID = :accessID AND accessToken = :accessToken
               AND active = 'Y'
               AND (timestampTokenExpire IS NULL OR CURRENT_TIMESTAMP() <= timestampTokenExpire)",
            ['accessID' => $accessID, 'accessToken' => $accessToken]
        );
    }

    public function generateAccessID()
    {
        do {
            $accessID = hash('sha256', microtime() . random_bytes(16));
            $exists = $this->db()->selectOne(
                "SELECT paymentCompanyID FROM paymentCompany WHERE accessID = :accessID",
                ['accessID' => $accessID]
            );
        } while (!empty($exists));

        return $accessID;
    }

    public function generateAccessToken()
    {
        return substr(hash('sha256', microtime() . random_bytes(16)), 0, 32);
    }

    // ---- Company Students ----

    public function addStudentToCompany($paymentCompanyID, $gibbonPersonID, $gibbonSchoolYearID, $notes = null)
    {
        return $this->db()->insert(
            "INSERT INTO paymentCompanyStudent (paymentCompanyID, gibbonPersonID, gibbonSchoolYearID, notes)
             VALUES (:companyID, :personID, :yearID, :notes)
             ON DUPLICATE KEY UPDATE notes = VALUES(notes)",
            ['companyID' => $paymentCompanyID, 'personID' => $gibbonPersonID, 'yearID' => $gibbonSchoolYearID, 'notes' => $notes]
        );
    }

    public function removeStudentFromCompany($paymentCompanyStudentID)
    {
        return $this->db()->statement(
            "DELETE FROM paymentCompanyStudent WHERE paymentCompanyStudentID = :id",
            ['id' => $paymentCompanyStudentID]
        );
    }

    public function getCompanyStudents($paymentCompanyID, $gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT cs.paymentCompanyStudentID, cs.gibbonPersonID, cs.notes,
                    p.preferredName, p.surname, p.studentID, p.email,
                    f.paymentProgrammeFeeID, f.programme, f.feeAmount, f.currency,
                    COALESCE(paid.total, 0) AS totalPaid
             FROM paymentCompanyStudent cs
             JOIN gibbonPerson p ON p.gibbonPersonID = cs.gibbonPersonID
             LEFT JOIN paymentStudentFee sf ON sf.gibbonPersonID = cs.gibbonPersonID
             LEFT JOIN paymentProgrammeFee f ON f.paymentProgrammeFeeID = sf.paymentProgrammeFeeID
                 AND f.gibbonSchoolYearID = :yearID AND f.active = 'Y'
             LEFT JOIN (
                 SELECT gibbonPersonID, paymentProgrammeFeeID, SUM(amount) AS total
                 FROM paymentTransaction WHERE status = 'Paid'
                 GROUP BY gibbonPersonID, paymentProgrammeFeeID
             ) paid ON paid.gibbonPersonID = cs.gibbonPersonID
                 AND paid.paymentProgrammeFeeID = f.paymentProgrammeFeeID
             WHERE cs.paymentCompanyID = :companyID
               AND cs.gibbonSchoolYearID = :yearID
             ORDER BY p.surname, p.preferredName",
            ['companyID' => $paymentCompanyID, 'yearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    public function getCompanyPaymentSummary($paymentCompanyID, $gibbonSchoolYearID)
    {
        return $this->db()->selectOne(
            "SELECT
                 COALESCE(SUM(f.feeAmount), 0) AS totalFees,
                 COALESCE(SUM(paid.total), 0)  AS totalPaid,
                 COUNT(cs.gibbonPersonID)       AS studentCount
             FROM paymentCompanyStudent cs
             LEFT JOIN paymentStudentFee sf ON sf.gibbonPersonID = cs.gibbonPersonID
             LEFT JOIN paymentProgrammeFee f ON f.paymentProgrammeFeeID = sf.paymentProgrammeFeeID
                 AND f.gibbonSchoolYearID = :yearID AND f.active = 'Y'
             LEFT JOIN (
                 SELECT gibbonPersonID, paymentProgrammeFeeID, SUM(amount) AS total
                 FROM paymentTransaction WHERE status = 'Paid'
                 GROUP BY gibbonPersonID, paymentProgrammeFeeID
             ) paid ON paid.gibbonPersonID = cs.gibbonPersonID
                 AND paid.paymentProgrammeFeeID = f.paymentProgrammeFeeID
             WHERE cs.paymentCompanyID = :companyID
               AND cs.gibbonSchoolYearID = :yearID",
            ['companyID' => $paymentCompanyID, 'yearID' => $gibbonSchoolYearID]
        );
    }

    // ---- Company Checkouts ----

    public function insertCompanyCheckout($data)
    {
        $cols = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO paymentCompanyCheckout ($cols) VALUES ($holders)", $data);
    }

    public function updateCompanyCheckoutByStripeSession($sessionID, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['sessionID'] = $sessionID;
        return $this->db()->statement(
            "UPDATE paymentCompanyCheckout SET $sets WHERE stripeCheckoutSessionID = :sessionID",
            $data
        );
    }

    public function getCompanyCheckoutBySessionID($sessionID)
    {
        return $this->db()->selectOne(
            "SELECT * FROM paymentCompanyCheckout WHERE stripeCheckoutSessionID = :sessionID",
            ['sessionID' => $sessionID]
        );
    }
}

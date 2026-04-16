<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — EnrolmentGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class EnrolmentGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineProgrammeCourse';
    private static $primaryKey = 'admissionsPipelineProgrammeCourseID';
    private static $searchable = ['pc.programme', 'c.name', 'cc.name'];

    // -------------------------------------------------------------------------
    // Programme → Course Class mappings
    // -------------------------------------------------------------------------

    /**
     * Get all course class mappings for a given programme.
     *
     * @param string $programme
     * @return array
     */
    public function getProgrammeCourseMappings(string $programme): array
    {
        return $this->db()->select(
            "SELECT pc.*, c.name AS courseName, cc.name AS className
             FROM admissionsPipelineProgrammeCourse AS pc
             JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = pc.gibbonCourseClassID
             JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
             WHERE pc.programme = :programme
             ORDER BY c.name ASC, cc.name ASC",
            ['programme' => $programme]
        )->fetchAll();
    }

    /**
     * Paginated list of all programme→course mappings for admin management.
     *
     * @param QueryCriteria $criteria
     * @return \Gibbon\Domain\DataSet
     */
    public function queryProgrammeCourseMappings(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineProgrammeCourse AS pc')
            ->cols([
                'pc.admissionsPipelineProgrammeCourseID',
                'pc.programme',
                'pc.gibbonCourseClassID',
                'pc.autoEnrol',
                'pc.timestampCreated',
                'c.name AS courseName',
                'cc.name AS className',
                "CONCAT(c.name, '.', cc.name) AS courseDisplay",
            ])
            ->innerJoin('gibbonCourseClass AS cc', 'cc.gibbonCourseClassID = pc.gibbonCourseClassID')
            ->innerJoin('gibbonCourse AS c', 'c.gibbonCourseID = cc.gibbonCourseID')
            ->orderBy(['pc.programme ASC', 'c.name ASC', 'cc.name ASC']);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('pc.programme = :programme')
                             ->bindValue('programme', $programme);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Insert a new programme→course class mapping.
     *
     * @param array $data  Keys: programme, gibbonCourseClassID, autoEnrol
     * @return string|false  New ID on success, false on failure
     */
    public function insertProgrammeCourseMapping(array $data)
    {
        return $this->insert([
            'programme'          => $data['programme'],
            'gibbonCourseClassID'=> $data['gibbonCourseClassID'],
            'autoEnrol'          => $data['autoEnrol'] ?? 'Y',
        ]);
    }

    /**
     * Delete a programme→course class mapping by primary key.
     *
     * @param int|string $id
     * @return bool
     */
    public function deleteProgrammeCourseMapping($id): bool
    {
        return $this->delete($id);
    }

    // -------------------------------------------------------------------------
    // Student person creation
    // -------------------------------------------------------------------------

    /**
     * Create a gibbonPerson record from lead data.
     * Uses SET sql_mode='' to relax strict mode so we can omit many NOT NULL columns
     * that Gibbon assigns defaults to elsewhere.
     *
     * @param array $leadData  Must contain: surname, firstName, preferredName, email, dateOfBirth
     * @return string|false  The new gibbonPersonID (zero-padded string) or false on failure
     */
    public function createStudentPerson(array $leadData)
    {
        $db = $this->db();

        // Relax strict mode for this session so we can insert with minimal fields
        $db->statement("SET sql_mode = ''", []);

        $officialName = trim(($leadData['firstName'] ?? '') . ' ' . ($leadData['surname'] ?? ''));
        if (empty($officialName)) {
            $officialName = $leadData['preferredName'] ?? '';
        }

        $inserted = $db->insert(
            "INSERT INTO gibbonPerson SET
                surname                = :surname,
                firstName              = :firstName,
                preferredName          = :preferredName,
                officialName           = :officialName,
                email                  = :email,
                dob                    = :dob,
                status                 = 'Full',
                gibbonRoleIDPrimary    = '003',
                gibbonRoleIDAll        = '003',
                canLogin               = 'Y',
                nameInCharacters       = '',
                address1               = '',
                address1District       = '',
                address1Country        = '',
                languageFirst          = '',
                languageSecond         = '',
                languageThird          = '',
                citizenship1           = '',
                religion               = '',
                nationalIDCardNumber   = '',
                residencyStatus        = '',
                username               = :username,
                passwordStrong         = '',
                passwordStrongSalt     = ''",
            [
                'surname'       => $leadData['surname']       ?? '',
                'firstName'     => $leadData['firstName']     ?? '',
                'preferredName' => $leadData['preferredName'] ?? '',
                'officialName'  => $officialName,
                'email'         => $leadData['email']         ?? '',
                'dob'           => !empty($leadData['dateOfBirth']) ? $leadData['dateOfBirth'] : null,
                'username'      => $this->generateUsername($leadData),
            ]
        );

        if (!$inserted) {
            return false;
        }

        // Return the new ID as a zero-padded string matching gibbonPersonID format
        $newID = $db->getConnection()->lastInsertId();
        return str_pad($newID, 10, '0', STR_PAD_LEFT);
    }

    /**
     * Generate a username from lead data.
     * Pattern: first letter of firstName + surname (lowercased), e.g. jsmith
     * Falls back to preferredName initial if firstName is empty.
     */
    private function generateUsername(array $leadData): string
    {
        $first   = strtolower(substr($leadData['firstName'] ?? ($leadData['preferredName'] ?? ''), 0, 1));
        $surname = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $leadData['surname'] ?? ''));
        $base    = $first . $surname;

        if (empty($base)) {
            $base = 'student' . time();
        }

        // Ensure uniqueness — append a number if needed
        $candidate = $base;
        $i = 1;
        while ($this->usernameExists($candidate)) {
            $candidate = $base . $i;
            $i++;
        }

        return $candidate;
    }

    /**
     * Check whether a username already exists in gibbonPerson.
     */
    private function usernameExists(string $username): bool
    {
        $row = $this->db()->selectOne(
            "SELECT gibbonPersonID FROM gibbonPerson WHERE username = :username LIMIT 1",
            ['username' => $username]
        );
        return !empty($row);
    }

    // -------------------------------------------------------------------------
    // Student enrolment
    // -------------------------------------------------------------------------

    /**
     * Create a gibbonStudentEnrolment record.
     *
     * @param string $gibbonPersonID
     * @param string $gibbonSchoolYearID
     * @param string $gibbonYearGroupID
     * @param string|null $gibbonFormGroupID  Optional — may be blank/null
     * @return string|false  New enrolment ID or false
     */
    public function createStudentEnrolment(
        string $gibbonPersonID,
        string $gibbonSchoolYearID,
        string $gibbonYearGroupID,
        ?string $gibbonFormGroupID
    ) {
        $data = [
            'gibbonPersonID'      => $gibbonPersonID,
            'gibbonSchoolYearID'  => $gibbonSchoolYearID,
            'gibbonYearGroupID'   => $gibbonYearGroupID,
        ];

        $sql = "INSERT INTO gibbonStudentEnrolment SET
                    gibbonPersonID     = :gibbonPersonID,
                    gibbonSchoolYearID = :gibbonSchoolYearID,
                    gibbonYearGroupID  = :gibbonYearGroupID";

        if (!empty($gibbonFormGroupID)) {
            $sql .= ", gibbonFormGroupID = :gibbonFormGroupID";
            $data['gibbonFormGroupID'] = $gibbonFormGroupID;
        }

        return $this->db()->insert($sql, $data);
    }

    /**
     * Enrol a student in one or more course classes.
     *
     * @param string $gibbonPersonID
     * @param string[] $courseClassIDs
     * @return int  Number of classes enrolled in
     */
    public function enrolInCourseClasses(string $gibbonPersonID, array $courseClassIDs): int
    {
        $count = 0;
        $today = date('Y-m-d');

        foreach ($courseClassIDs as $classID) {
            if (empty($classID)) continue;

            // Check not already enrolled
            $existing = $this->db()->selectOne(
                "SELECT gibbonCourseClassPersonID FROM gibbonCourseClassPerson
                 WHERE gibbonCourseClassID = :classID AND gibbonPersonID = :personID",
                ['classID' => $classID, 'personID' => $gibbonPersonID]
            );

            if (!empty($existing)) continue;

            $result = $this->db()->insert(
                "INSERT INTO gibbonCourseClassPerson SET
                    gibbonCourseClassID = :classID,
                    gibbonPersonID      = :personID,
                    role                = 'Student',
                    dateEnrolled        = :today,
                    reportable          = 'Y'",
                ['classID' => $classID, 'personID' => $gibbonPersonID, 'today' => $today]
            );

            if ($result) $count++;
        }

        return $count;
    }

    /**
     * Check whether a lead has already been enrolled in Gibbon.
     * Looks for a gibbonPerson record with a matching email and an active student enrolment.
     *
     * @param int|string $leadID
     * @return array|null  The gibbonPerson row if found, or null
     */
    public function getEnrolmentByLeadID($leadID): ?array
    {
        // Get the lead email so we can match it to gibbonPerson
        $lead = $this->db()->selectOne(
            "SELECT gibbonPersonIDStudent, email FROM admissionsPipelineLead WHERE admissionsPipelineLeadID = :id",
            ['id' => $leadID]
        );

        if (empty($lead)) {
            return null;
        }

        // If the lead already has a linked gibbonPersonID, use that
        if (!empty($lead['gibbonPersonIDStudent'])) {
            $row = $this->db()->selectOne(
                "SELECT p.*, se.gibbonStudentEnrolmentID
                 FROM gibbonPerson AS p
                 LEFT JOIN gibbonStudentEnrolment AS se ON se.gibbonPersonID = p.gibbonPersonID
                 WHERE p.gibbonPersonID = :personID",
                ['personID' => $lead['gibbonPersonIDStudent']]
            );
            return $row ?: null;
        }

        // Fall back to email match
        if (empty($lead['email'])) {
            return null;
        }

        return $this->db()->selectOne(
            "SELECT p.*, se.gibbonStudentEnrolmentID
             FROM gibbonPerson AS p
             LEFT JOIN gibbonStudentEnrolment AS se ON se.gibbonPersonID = p.gibbonPersonID
             WHERE p.email = :email
               AND p.status = 'Full'
               AND '003' = FIND_IN_SET('003', REPLACE(p.gibbonRoleIDAll, ',', ','))
             LIMIT 1",
            ['email' => $lead['email']]
        ) ?: null;
    }

    // -------------------------------------------------------------------------
    // Helpers for the enrol list
    // -------------------------------------------------------------------------

    /**
     * Paginated list of leads with 'Unconditional Offer' or 'Conditional Offer' decisions,
     * annotated with enrolled status.
     *
     * @param QueryCriteria $criteria
     * @param string $gibbonSchoolYearID
     * @return \Gibbon\Domain\DataSet
     */
    public function queryEnrolmentCandidates(QueryCriteria $criteria, string $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineLead AS l')
            ->cols([
                'l.admissionsPipelineLeadID',
                'l.surname',
                'l.preferredName',
                'l.email',
                'l.programmeInterest',
                'l.intakeYear',
                'l.gibbonPersonIDStudent',
                'bd.decision',
                'bd.weightedScore',
                'bd.conditions',
            ])
            ->innerJoin('admissionsPipelineBoardDecision AS bd',
                "bd.admissionsPipelineLeadID = l.admissionsPipelineLeadID AND bd.decision IN ('Unconditional Offer','Conditional Offer','Enrolled')")
            ->where('l.gibbonSchoolYearID = :gibbonSchoolYearID')
            ->bindValue('gibbonSchoolYearID', $gibbonSchoolYearID)
            ->orderBy(['l.surname ASC', 'l.preferredName ASC']);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('l.programmeInterest = :programme')
                             ->bindValue('programme', $programme);
            },
            'enrolled' => function ($query, $enrolled) {
                if ($enrolled === 'Y') {
                    return $query->where("(bd.decision = 'Enrolled' OR l.gibbonPersonIDStudent IS NOT NULL)");
                }
                if ($enrolled === 'N') {
                    return $query->where("bd.decision != 'Enrolled' AND l.gibbonPersonIDStudent IS NULL");
                }
                return $query;
            },
        ]);

        return $this->runQuery($query, $criteria);
    }
}

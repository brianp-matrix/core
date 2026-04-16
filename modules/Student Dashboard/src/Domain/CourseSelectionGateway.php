<?php
/*
Student Dashboard module — CourseSelectionGateway
Queries for elective course selection windows, student picks, and approvals.
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class CourseSelectionGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'studentDashboardCourseSelection';
    private static $primaryKey = 'studentDashboardCourseSelectionID';
    private static $searchable = [];

    /**
     * Get the student's programme from their pipeline lead record.
     */
    public function getStudentProgramme($gibbonPersonID)
    {
        return $this->db()->selectOne(
            "SELECT pLead.programmeInterest
             FROM admissionsPipelineLead AS pLead
             WHERE pLead.gibbonPersonIDStudent = :gibbonPersonID
             ORDER BY pLead.timestampCreated DESC LIMIT 1",
            ['gibbonPersonID' => $gibbonPersonID]
        );
    }

    /**
     * Get open selection windows for a student's programme.
     */
    public function getOpenWindows($gibbonSchoolYearID, $programme)
    {
        return $this->db()->select(
            "SELECT w.*, t.name AS termName, t.nameShort AS termShort
             FROM studentDashboardCourseSelectionWindow AS w
             JOIN gibbonSchoolYearTerm AS t ON t.gibbonSchoolYearTermID = w.gibbonSchoolYearTermID
             WHERE w.gibbonSchoolYearID = :gibbonSchoolYearID
               AND w.programme = :programme
               AND w.active = 'Y'
               AND CURDATE() BETWEEN w.dateOpen AND w.dateClose
             ORDER BY t.sequenceNumber",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID, 'programme' => $programme]
        )->fetchAll();
    }

    /**
     * Get all windows for admin view.
     */
    public function queryWindows(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('studentDashboardCourseSelectionWindow AS w')
            ->cols([
                'w.*',
                't.name AS termName',
            ])
            ->innerJoin('gibbonSchoolYearTerm AS t', 't.gibbonSchoolYearTermID = w.gibbonSchoolYearTermID')
            ->where('w.gibbonSchoolYearID = :gibbonSchoolYearID')
            ->bindValue('gibbonSchoolYearID', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('w.programme = :programme')->bindValue('programme', $programme);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Get a single window by ID.
     */
    public function getWindowByID($windowID)
    {
        return $this->db()->selectOne(
            "SELECT w.*, t.name AS termName, t.nameShort AS termShort
             FROM studentDashboardCourseSelectionWindow AS w
             JOIN gibbonSchoolYearTerm AS t ON t.gibbonSchoolYearTermID = w.gibbonSchoolYearTermID
             WHERE w.studentDashboardCourseSelectionWindowID = :windowID",
            ['windowID' => $windowID]
        );
    }

    /**
     * Get core courses assigned to a programme, optionally filtered by term.
     */
    public function getCoreCourses($programme, $gibbonSchoolYearTermID = null)
    {
        $sql = "SELECT pc.admissionsPipelineProgrammeCourseID, pc.gibbonCourseClassID,
                       c.name AS courseName, c.nameShort AS courseShort,
                       cc.name AS className, cc.nameShort AS classShort,
                       pc.ects
                FROM admissionsPipelineProgrammeCourse AS pc
                JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = pc.gibbonCourseClassID
                JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
                WHERE pc.programme = :programme
                  AND pc.courseType = 'Core'";

        $params = ['programme' => $programme];

        if ($gibbonSchoolYearTermID) {
            $sql .= " AND (pc.gibbonSchoolYearTermID = :termID OR pc.gibbonSchoolYearTermID IS NULL)";
            $params['termID'] = $gibbonSchoolYearTermID;
        }

        $sql .= " ORDER BY c.nameShort, cc.nameShort";

        return $this->db()->select($sql, $params)->fetchAll();
    }

    /**
     * Sum ECTS for all core courses in a programme, optionally filtered by term.
     */
    public function sumCoreECTS($programme, $gibbonSchoolYearTermID = null)
    {
        $sql = "SELECT COALESCE(SUM(pc.ects), 0)
                FROM admissionsPipelineProgrammeCourse AS pc
                WHERE pc.programme = :programme
                  AND pc.courseType = 'Core'";

        $params = ['programme' => $programme];

        if ($gibbonSchoolYearTermID) {
            $sql .= " AND (pc.gibbonSchoolYearTermID = :termID OR pc.gibbonSchoolYearTermID IS NULL)";
            $params['termID'] = $gibbonSchoolYearTermID;
        }

        return (float) $this->db()->selectOne($sql, $params);
    }

    /**
     * Get elective courses available for a programme/term.
     */
    public function getElectiveCourses($programme, $gibbonSchoolYearTermID = null)
    {
        $sql = "SELECT pc.admissionsPipelineProgrammeCourseID, pc.gibbonCourseClassID,
                       c.name AS courseName, c.nameShort AS courseShort,
                       cc.name AS className, cc.nameShort AS classShort,
                       cc.enrolmentMax,
                       c.description,
                       pc.ects,
                       COUNT(DISTINCT ccp.gibbonPersonID) AS currentEnrolment
                FROM admissionsPipelineProgrammeCourse AS pc
                JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = pc.gibbonCourseClassID
                JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
                LEFT JOIN gibbonCourseClassPerson AS ccp ON ccp.gibbonCourseClassID = cc.gibbonCourseClassID AND ccp.role = 'Student'
                WHERE pc.programme = :programme
                  AND pc.courseType = 'Elective'";

        $params = ['programme' => $programme];

        if ($gibbonSchoolYearTermID) {
            $sql .= " AND (pc.gibbonSchoolYearTermID = :termID OR pc.gibbonSchoolYearTermID IS NULL)";
            $params['termID'] = $gibbonSchoolYearTermID;
        }

        $sql .= " GROUP BY pc.gibbonCourseClassID ORDER BY c.nameShort, cc.nameShort";

        return $this->db()->select($sql, $params)->fetchAll();
    }

    /**
     * Get a student's selections for a window.
     */
    public function getStudentSelections($windowID, $gibbonPersonID)
    {
        return $this->db()->select(
            "SELECT s.*, c.name AS courseName, c.nameShort AS courseShort,
                    cc.name AS className, cc.nameShort AS classShort,
                    pc.ects
             FROM studentDashboardCourseSelection AS s
             JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = s.gibbonCourseClassID
             JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
             LEFT JOIN admissionsPipelineProgrammeCourse AS pc ON pc.gibbonCourseClassID = s.gibbonCourseClassID
                AND pc.programme = (SELECT w.programme FROM studentDashboardCourseSelectionWindow AS w WHERE w.studentDashboardCourseSelectionWindowID = s.studentDashboardCourseSelectionWindowID)
             WHERE s.studentDashboardCourseSelectionWindowID = :windowID
               AND s.gibbonPersonID = :gibbonPersonID
               AND s.status != 'Withdrawn'
             ORDER BY c.nameShort",
            ['windowID' => $windowID, 'gibbonPersonID' => $gibbonPersonID]
        )->fetchAll();
    }

    /**
     * Sum ECTS credits for a student's active selections in a window.
     */
    public function sumStudentECTS($windowID, $gibbonPersonID)
    {
        return (float) $this->db()->selectOne(
            "SELECT COALESCE(SUM(pc.ects), 0)
             FROM studentDashboardCourseSelection AS s
             LEFT JOIN admissionsPipelineProgrammeCourse AS pc
                ON pc.gibbonCourseClassID = s.gibbonCourseClassID
                AND pc.programme = (SELECT w.programme FROM studentDashboardCourseSelectionWindow AS w WHERE w.studentDashboardCourseSelectionWindowID = s.studentDashboardCourseSelectionWindowID)
             WHERE s.studentDashboardCourseSelectionWindowID = :windowID
               AND s.gibbonPersonID = :gibbonPersonID
               AND s.status IN ('Pending','Approved')",
            ['windowID' => $windowID, 'gibbonPersonID' => $gibbonPersonID]
        );
    }

    /**
     * Count a student's active (non-withdrawn) selections for a window.
     */
    public function countStudentSelections($windowID, $gibbonPersonID)
    {
        return (int) $this->db()->selectOne(
            "SELECT COUNT(*)
             FROM studentDashboardCourseSelection
             WHERE studentDashboardCourseSelectionWindowID = :windowID
               AND gibbonPersonID = :gibbonPersonID
               AND status IN ('Pending','Approved')",
            ['windowID' => $windowID, 'gibbonPersonID' => $gibbonPersonID]
        );
    }

    /**
     * Query all pending selections for admin approval.
     */
    public function queryPendingSelections(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('studentDashboardCourseSelection AS s')
            ->cols([
                's.*',
                'w.programme',
                't.name AS termName',
                'c.name AS courseName',
                'c.nameShort AS courseShort',
                'cc.name AS className',
                'cc.enrolmentMax',
                "CONCAT(p.preferredName, ' ', p.surname) AS studentName",
                'p.studentID',
                "(SELECT COUNT(*) FROM gibbonCourseClassPerson WHERE gibbonCourseClassID = s.gibbonCourseClassID AND role = 'Student') AS currentEnrolment",
                'pc.ects',
                "w.ectsTarget",
                "(SELECT COALESCE(SUM(pc2.ects), 0) FROM studentDashboardCourseSelection AS s2 LEFT JOIN admissionsPipelineProgrammeCourse AS pc2 ON pc2.gibbonCourseClassID = s2.gibbonCourseClassID AND pc2.programme = w.programme WHERE s2.studentDashboardCourseSelectionWindowID = s.studentDashboardCourseSelectionWindowID AND s2.gibbonPersonID = s.gibbonPersonID AND s2.status IN ('Pending','Approved')) AS studentEctsTotal",
            ])
            ->innerJoin('studentDashboardCourseSelectionWindow AS w', 'w.studentDashboardCourseSelectionWindowID = s.studentDashboardCourseSelectionWindowID')
            ->innerJoin('gibbonSchoolYearTerm AS t', 't.gibbonSchoolYearTermID = w.gibbonSchoolYearTermID')
            ->innerJoin('gibbonCourseClass AS cc', 'cc.gibbonCourseClassID = s.gibbonCourseClassID')
            ->innerJoin('gibbonCourse AS c', 'c.gibbonCourseID = cc.gibbonCourseID')
            ->innerJoin('gibbonPerson AS p', 'p.gibbonPersonID = s.gibbonPersonID')
            ->leftJoin('admissionsPipelineProgrammeCourse AS pc', 'pc.gibbonCourseClassID = s.gibbonCourseClassID AND pc.programme = w.programme')
            ->where('w.gibbonSchoolYearID = :gibbonSchoolYearID')
            ->bindValue('gibbonSchoolYearID', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'status' => function ($query, $status) {
                return $query->where('s.status = :status')->bindValue('status', $status);
            },
            'programme' => function ($query, $programme) {
                return $query->where('w.programme = :programme')->bindValue('programme', $programme);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Insert a window record.
     */
    public function insertWindow($data)
    {
        $cols    = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO studentDashboardCourseSelectionWindow ($cols) VALUES ($holders)", $data);
    }

    /**
     * Update a window record.
     */
    public function updateWindow($windowID, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['windowID'] = $windowID;
        return $this->db()->statement("UPDATE studentDashboardCourseSelectionWindow SET $sets WHERE studentDashboardCourseSelectionWindowID = :windowID", $data);
    }

    /**
     * Delete a window record.
     */
    public function deleteWindow($windowID)
    {
        $this->db()->statement("DELETE FROM studentDashboardCourseSelection WHERE studentDashboardCourseSelectionWindowID = :windowID", ['windowID' => $windowID]);
        return $this->db()->statement("DELETE FROM studentDashboardCourseSelectionWindow WHERE studentDashboardCourseSelectionWindowID = :windowID", ['windowID' => $windowID]);
    }

    /**
     * Enrol a student in a course class (creates gibbonCourseClassPerson record).
     */
    public function enrolStudentInClass($gibbonPersonID, $gibbonCourseClassID)
    {
        // Check if already enrolled
        $existing = $this->db()->selectOne(
            "SELECT gibbonCourseClassPersonID FROM gibbonCourseClassPerson
             WHERE gibbonPersonID = :gibbonPersonID AND gibbonCourseClassID = :gibbonCourseClassID AND role = 'Student'",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonCourseClassID' => $gibbonCourseClassID]
        );

        if (!empty($existing)) return true;

        return $this->db()->insert(
            "INSERT INTO gibbonCourseClassPerson (gibbonCourseClassID, gibbonPersonID, role, dateEnrolled, reportable)
             VALUES (:gibbonCourseClassID, :gibbonPersonID, 'Student', CURDATE(), 'Y')",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonCourseClassID' => $gibbonCourseClassID]
        );
    }
}

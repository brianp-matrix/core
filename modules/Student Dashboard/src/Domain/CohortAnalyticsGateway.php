<?php
/*
Student Dashboard module — CohortAnalyticsGateway
Queries for programme/cohort analytics dashboards.
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryableGateway;

class CohortAnalyticsGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'gibbonStudentEnrolment';
    private static $primaryKey = 'gibbonStudentEnrolmentID';
    private static $searchable = [];

    /**
     * Enrolment counts by year group for a school year.
     */
    public function getEnrolmentByYearGroup($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT yg.name AS yearGroup, yg.nameShort AS yearGroupShort, COUNT(*) AS total
             FROM gibbonStudentEnrolment AS se
             JOIN gibbonYearGroup AS yg ON yg.gibbonYearGroupID = se.gibbonYearGroupID
             JOIN gibbonPerson AS p ON p.gibbonPersonID = se.gibbonPersonID AND p.status = 'Full'
             WHERE se.gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY yg.gibbonYearGroupID
             ORDER BY yg.sequenceNumber",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Enrolment counts by form group for a school year.
     */
    public function getEnrolmentByFormGroup($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT fg.name AS formGroup, fg.nameShort AS formGroupShort, COUNT(*) AS total
             FROM gibbonStudentEnrolment AS se
             JOIN gibbonFormGroup AS fg ON fg.gibbonFormGroupID = se.gibbonFormGroupID
             JOIN gibbonPerson AS p ON p.gibbonPersonID = se.gibbonPersonID AND p.status = 'Full'
             WHERE se.gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY fg.gibbonFormGroupID
             ORDER BY fg.name",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Enrolment counts by programme (from pipeline lead link).
     */
    public function getEnrolmentByProgramme($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT COALESCE(NULLIF(pLead.programmeInterest, ''), 'Unspecified') AS programme, COUNT(*) AS total
             FROM gibbonStudentEnrolment AS se
             JOIN gibbonPerson AS p ON p.gibbonPersonID = se.gibbonPersonID AND p.status = 'Full'
             LEFT JOIN admissionsPipelineLead AS pLead ON pLead.gibbonPersonIDStudent = p.gibbonPersonID
             WHERE se.gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY programme
             ORDER BY total DESC",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Pipeline conversion funnel: lead counts by status.
     */
    public function getPipelineFunnel($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT status, COUNT(*) AS total
             FROM admissionsPipelineLead
             WHERE gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY status
             ORDER BY FIELD(status, 'New', 'Contacted', 'Interested', 'Visit/Interview', 'Applied', 'Withdrawn')",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Average attendance percentage by year group.
     */
    public function getAttendanceByYearGroup($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT yg.name AS yearGroup,
                    COUNT(alp.gibbonAttendanceLogPersonID) AS totalLogs,
                    SUM(CASE WHEN alp.direction = 'In' THEN 1 ELSE 0 END) AS presentLogs,
                    ROUND(SUM(CASE WHEN alp.direction = 'In' THEN 1 ELSE 0 END) / COUNT(alp.gibbonAttendanceLogPersonID) * 100, 1) AS attendancePercent
             FROM gibbonAttendanceLogPerson AS alp
             JOIN gibbonStudentEnrolment AS se ON se.gibbonPersonID = alp.gibbonPersonID AND se.gibbonSchoolYearID = :gibbonSchoolYearID
             JOIN gibbonYearGroup AS yg ON yg.gibbonYearGroupID = se.gibbonYearGroupID
             JOIN gibbonSchoolYear AS sy ON sy.gibbonSchoolYearID = :gibbonSchoolYearID
             WHERE alp.context = 'Form Group'
               AND alp.date BETWEEN sy.firstDay AND sy.lastDay
             GROUP BY yg.gibbonYearGroupID
             ORDER BY yg.sequenceNumber",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Behaviour summary by type across the school year.
     */
    public function getBehaviourSummary($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT b.type, b.descriptor, COUNT(*) AS total
             FROM gibbonBehaviour AS b
             WHERE b.gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY b.type, b.descriptor
             ORDER BY total DESC
             LIMIT 20",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Student gender breakdown.
     */
    public function getGenderBreakdown($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT COALESCE(NULLIF(p.gender, ''), 'Unspecified') AS gender, COUNT(*) AS total
             FROM gibbonStudentEnrolment AS se
             JOIN gibbonPerson AS p ON p.gibbonPersonID = se.gibbonPersonID AND p.status = 'Full'
             WHERE se.gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY gender",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Board decision breakdown (from pipeline).
     */
    public function getBoardDecisions($gibbonSchoolYearID)
    {
        return $this->db()->select(
            "SELECT bd.decision, COUNT(*) AS total
             FROM admissionsPipelineBoardDecision AS bd
             JOIN admissionsPipelineLead AS pLead ON pLead.admissionsPipelineLeadID = bd.admissionsPipelineLeadID
             WHERE pLead.gibbonSchoolYearID = :gibbonSchoolYearID
             GROUP BY bd.decision
             ORDER BY FIELD(bd.decision, 'Pending Review', 'Shortlisted', 'Interview', 'Conditional Offer', 'Unconditional Offer', 'Waitlisted', 'Rejected', 'Enrolled')",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();
    }

    /**
     * Total student count for a school year.
     */
    public function getTotalStudents($gibbonSchoolYearID)
    {
        return (int) $this->db()->selectOne(
            "SELECT COUNT(*)
             FROM gibbonStudentEnrolment AS se
             JOIN gibbonPerson AS p ON p.gibbonPersonID = se.gibbonPersonID AND p.status = 'Full'
             WHERE se.gibbonSchoolYearID = :gibbonSchoolYearID",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        );
    }

    /**
     * Total lead count for a school year.
     */
    public function getTotalLeads($gibbonSchoolYearID)
    {
        return (int) $this->db()->selectOne(
            "SELECT COUNT(*)
             FROM admissionsPipelineLead
             WHERE gibbonSchoolYearID = :gibbonSchoolYearID",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        );
    }

    /**
     * Total application count for a school year.
     */
    public function getTotalApplications($gibbonSchoolYearID)
    {
        return (int) $this->db()->selectOne(
            "SELECT COUNT(*)
             FROM gibbonAdmissionsApplication
             WHERE gibbonSchoolYearID = :gibbonSchoolYearID",
            ['gibbonSchoolYearID' => $gibbonSchoolYearID]
        );
    }
}

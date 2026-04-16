<?php
/*
Student Dashboard module — StudentSummaryGateway
Queries consolidated student info for the dashboard header card.
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class StudentSummaryGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'gibbonPerson';
    private static $primaryKey = 'gibbonPersonID';
    private static $searchable = ['gibbonPerson.surname', 'gibbonPerson.preferredName', 'gibbonPerson.email', 'gibbonPerson.studentID'];

    /**
     * Full student summary for the dashboard header card.
     */
    public function getStudentSummary($gibbonPersonID, $gibbonSchoolYearID)
    {
        return $this->db()->selectOne(
            "SELECT p.gibbonPersonID, p.title, p.surname, p.preferredName, p.firstName,
                    p.officialName, p.email, p.image_240, p.dob, p.gender, p.status,
                    p.studentID, p.dateStart, p.dateEnd, p.lastSchool, p.nextSchool,
                    p.languageFirst, p.countryOfBirth,                     se.gibbonStudentEnrolmentID, se.gibbonYearGroupID, se.gibbonFormGroupID,
                    yg.name AS yearGroupName, yg.nameShort AS yearGroupShort,
                    fg.name AS formGroupName, fg.nameShort AS formGroupShort,
                    CONCAT(tutor.preferredName, ' ', tutor.surname) AS tutorName,
                    h.name AS houseName,
                    pLead.admissionsPipelineLeadID, pLead.programmeInterest, pLead.status AS pipelineStatus,
                    pLead.source AS pipelineSource, pLead.timestampCreated AS pipelineDate
             FROM gibbonPerson AS p
             LEFT JOIN gibbonStudentEnrolment AS se
                ON se.gibbonPersonID = p.gibbonPersonID AND se.gibbonSchoolYearID = :gibbonSchoolYearID
             LEFT JOIN gibbonYearGroup AS yg ON yg.gibbonYearGroupID = se.gibbonYearGroupID
             LEFT JOIN gibbonFormGroup AS fg ON fg.gibbonFormGroupID = se.gibbonFormGroupID
             LEFT JOIN gibbonPerson AS tutor ON tutor.gibbonPersonID = fg.gibbonPersonIDTutor
             LEFT JOIN gibbonHouse AS h ON h.gibbonHouseID = p.gibbonHouseID
             LEFT JOIN admissionsPipelineLead AS pLead ON pLead.gibbonPersonIDStudent = p.gibbonPersonID
             WHERE p.gibbonPersonID = :gibbonPersonID",
            [
                'gibbonPersonID'    => $gibbonPersonID,
                'gibbonSchoolYearID' => $gibbonSchoolYearID,
            ]
        );
    }

    /**
     * Paginated student list for the dashboard landing/search page.
     */
    public function queryStudents(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('gibbonPerson AS p')
            ->cols([
                'p.gibbonPersonID',
                'p.surname',
                'p.preferredName',
                'p.email',
                'p.image_240',
                'p.status',
                'p.studentID',
                'yg.name AS yearGroupName',
                'fg.name AS formGroupName',
                'se.gibbonStudentEnrolmentID',
            ])
            ->innerJoin('gibbonStudentEnrolment AS se', 'se.gibbonPersonID = p.gibbonPersonID AND se.gibbonSchoolYearID = :gibbonSchoolYearID')
            ->leftJoin('gibbonYearGroup AS yg', 'yg.gibbonYearGroupID = se.gibbonYearGroupID')
            ->leftJoin('gibbonFormGroup AS fg', 'fg.gibbonFormGroupID = se.gibbonFormGroupID')
            ->bindValue('gibbonSchoolYearID', $gibbonSchoolYearID)
            ->where("p.status = 'Full'");

        $criteria->addFilterRules([
            'yearGroup' => function ($query, $gibbonYearGroupID) {
                return $query->where('se.gibbonYearGroupID = :gibbonYearGroupID')
                             ->bindValue('gibbonYearGroupID', $gibbonYearGroupID);
            },
            'formGroup' => function ($query, $gibbonFormGroupID) {
                return $query->where('se.gibbonFormGroupID = :gibbonFormGroupID')
                             ->bindValue('gibbonFormGroupID', $gibbonFormGroupID);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }
}

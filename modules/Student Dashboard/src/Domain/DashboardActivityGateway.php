<?php
/*
Student Dashboard module — DashboardActivityGateway
CRUD for the studentDashboardActivity table (custom notes/activities).
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class DashboardActivityGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'studentDashboardActivity';
    private static $primaryKey = 'studentDashboardActivityID';
    private static $searchable = ['title', 'detail'];

    /**
     * Recent activities for a student, with creator name.
     */
    public function getActivitiesForStudent($gibbonPersonID, $limit = 50)
    {
        return $this->db()->select(
            "SELECT a.*, CONCAT(creator.preferredName, ' ', creator.surname) AS creatorName
             FROM studentDashboardActivity AS a
             LEFT JOIN gibbonPerson AS creator ON creator.gibbonPersonID = a.gibbonPersonIDCreator
             WHERE a.gibbonPersonID = :gibbonPersonID
             ORDER BY a.isPinned DESC, a.timestamp DESC
             LIMIT :limit",
            ['gibbonPersonID' => $gibbonPersonID, 'limit' => $limit]
        )->fetchAll();
    }

    /**
     * Paginated query for activities.
     */
    public function queryActivities(QueryCriteria $criteria, $gibbonPersonID)
    {
        $query = $this->newQuery()
            ->from('studentDashboardActivity AS a')
            ->cols([
                'a.*',
                "CONCAT(creator.preferredName, ' ', creator.surname) AS creatorName",
            ])
            ->leftJoin('gibbonPerson AS creator', 'creator.gibbonPersonID = a.gibbonPersonIDCreator')
            ->where('a.gibbonPersonID = :gibbonPersonID')
            ->bindValue('gibbonPersonID', $gibbonPersonID);

        $criteria->addFilterRules([
            'type' => function ($query, $type) {
                return $query->where('a.type = :type')->bindValue('type', $type);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }
}

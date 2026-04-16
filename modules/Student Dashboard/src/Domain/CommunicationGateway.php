<?php
/*
Student Dashboard module — CommunicationGateway
CRUD for the studentDashboardCommunication table.
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class CommunicationGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'studentDashboardCommunication';
    private static $primaryKey = 'studentDashboardCommunicationID';
    private static $searchable = ['subject', 'body', 'recipientEmail'];

    /**
     * Paginated communications for a student.
     */
    public function queryCommunications(QueryCriteria $criteria, $gibbonPersonID)
    {
        $query = $this->newQuery()
            ->from('studentDashboardCommunication AS c')
            ->cols([
                'c.*',
                "CONCAT(sender.preferredName, ' ', sender.surname) AS senderName",
            ])
            ->leftJoin('gibbonPerson AS sender', 'sender.gibbonPersonID = c.gibbonPersonIDSender')
            ->where('c.gibbonPersonID = :gibbonPersonID')
            ->bindValue('gibbonPersonID', $gibbonPersonID);

        $criteria->addFilterRules([
            'channel' => function ($query, $channel) {
                return $query->where('c.channel = :channel')->bindValue('channel', $channel);
            },
            'direction' => function ($query, $direction) {
                return $query->where('c.direction = :direction')->bindValue('direction', $direction);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * All communications for a student including Gibbon Messenger receipts.
     */
    public function queryAllCommunications(QueryCriteria $criteria, $gibbonPersonID)
    {
        // Custom communications + messenger receipts via UNION
        $query = $this->newQuery()
            ->from('studentDashboardCommunication AS c')
            ->cols([
                'c.studentDashboardCommunicationID AS id',
                "'Custom' AS origin",
                'c.direction',
                'c.channel',
                'c.subject',
                'c.body',
                'c.recipientEmail',
                'c.timestamp',
                "CONCAT(sender.preferredName, ' ', sender.surname) AS senderName",
            ])
            ->leftJoin('gibbonPerson AS sender', 'sender.gibbonPersonID = c.gibbonPersonIDSender')
            ->where('c.gibbonPersonID = :gibbonPersonID')
            ->bindValue('gibbonPersonID', $gibbonPersonID);

        $criteria->addFilterRules([
            'channel' => function ($query, $channel) {
                return $query->where('c.channel = :channel')->bindValue('channel', $channel);
            },
            'direction' => function ($query, $direction) {
                return $query->where('c.direction = :direction')->bindValue('direction', $direction);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }
}

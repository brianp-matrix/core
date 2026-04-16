<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class RatificationConfigGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineRatificationCriteria';
    private static $primaryKey = 'admissionsPipelineRatificationCriteriaID';
    private static $searchable = ['name', 'description'];

    /**
     * Paginated list of ratification criteria.
     */
    public function queryCriteria(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineRatificationCriteria AS c')
            ->cols([
                'c.admissionsPipelineRatificationCriteriaID',
                'c.name',
                'c.description',
                'c.programme',
                'c.isRequired',
                'c.sortOrder',
                'c.active',
                'c.timestampCreated',
            ])
            ->orderBy(['c.sortOrder ASC', 'c.name ASC']);

        $criteria->addFilterRules([
            'active' => function ($query, $active) {
                return $query->where('c.active = :active')->bindValue('active', $active);
            },
            'programme' => function ($query, $programme) {
                return $query->where('c.programme = :programme')->bindValue('programme', $programme);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Get all active criteria, optionally filtered by programme.
     */
    public function getActiveCriteria($programme = null)
    {
        $sql = "SELECT * FROM admissionsPipelineRatificationCriteria WHERE active = 'Y'";
        $data = [];

        if (!empty($programme)) {
            $sql .= " AND (programme = :programme OR programme = '' OR programme IS NULL)";
            $data['programme'] = $programme;
        }

        $sql .= " ORDER BY sortOrder ASC, name ASC";

        return $this->db()->select($sql, $data)->fetchAll();
    }
}

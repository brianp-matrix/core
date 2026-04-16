<?php
/*
Admissions Pipeline — EligibilityCriteriaGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class EligibilityCriteriaGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineEligibilityCriteria';
    private static $primaryKey = 'admissionsPipelineEligibilityCriteriaID';
    private static $searchable = ['name', 'description'];

    /**
     * Paginated list of criteria, optionally filtered by programme.
     */
    public function queryCriteria(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineEligibilityCriteria AS c')
            ->cols([
                'c.admissionsPipelineEligibilityCriteriaID',
                'c.name',
                'c.description',
                'c.type',
                'c.passValue',
                'c.programme',
                'c.isRequired',
                'c.sortOrder',
                'c.active',
                'c.timestampCreated',
            ]);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('(c.programme IS NULL OR c.programme = :programme)')
                             ->bindValue('programme', $programme);
            },
            'active' => function ($query, $active) {
                return $query->where('c.active = :active')->bindValue('active', $active);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Active criteria for a given programme (including global criteria where programme IS NULL).
     */
    public function getActiveCriteriaForProgramme($programme)
    {
        $sql = "SELECT * FROM admissionsPipelineEligibilityCriteria
                WHERE active = 'Y'
                  AND (programme IS NULL OR programme = '' OR programme = :programme)
                ORDER BY sortOrder, name";

        return $this->db()->select($sql, ['programme' => $programme])->fetchAll();
    }

    /**
     * Count of active criteria for a programme.
     * Note: Gibbon's selectOne() returns the scalar value directly for single-column queries.
     */
    public function getActiveCriteriaCount($programme)
    {
        $sql = "SELECT COUNT(*) FROM admissionsPipelineEligibilityCriteria
                WHERE active = 'Y'
                  AND (programme IS NULL OR programme = '' OR programme = :programme)";

        return (int) $this->db()->selectOne($sql, ['programme' => $programme]);
    }
}

<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — LetterTemplateGateway
*/

namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class LetterTemplateGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineLetterTemplate';
    private static $primaryKey = 'admissionsPipelineLetterTemplateID';
    private static $searchable = ['name', 'type'];

    /**
     * Paginated list of all letter templates.
     */
    public function queryTemplates(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineLetterTemplate AS t')
            ->cols([
                't.admissionsPipelineLetterTemplateID',
                't.name',
                't.type',
                't.active',
                't.timestampCreated',
            ])
            ->orderBy(['t.type ASC', 't.name ASC']);

        $criteria->addFilterRules([
            'type' => function ($query, $type) {
                return $query->where('t.type = :type')->bindValue('type', $type);
            },
            'active' => function ($query, $active) {
                return $query->where('t.active = :active')->bindValue('active', $active);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Returns all active templates of a given type, for dropdowns.
     */
    public function getActiveTemplatesByType(string $type): array
    {
        return $this->db()->select(
            "SELECT admissionsPipelineLetterTemplateID, name, type
             FROM admissionsPipelineLetterTemplate
             WHERE active = 'Y' AND type = :type
             ORDER BY name ASC",
            ['type' => $type]
        )->fetchAll();
    }

    /**
     * Returns all active templates, for a full dropdown.
     */
    public function getActiveTemplates(): array
    {
        return $this->db()->select(
            "SELECT admissionsPipelineLetterTemplateID, name, type
             FROM admissionsPipelineLetterTemplate
             WHERE active = 'Y'
             ORDER BY type ASC, name ASC"
        )->fetchAll();
    }
}

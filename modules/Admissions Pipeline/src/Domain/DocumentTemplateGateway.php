<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class DocumentTemplateGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineDocumentTemplate';
    private static $primaryKey = 'admissionsPipelineDocumentTemplateID';
    private static $searchable = ['name', 'description'];

    /**
     * Paginated list of all templates for the admin management view.
     */
    public function queryTemplates(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineDocumentTemplate AS tpl')
            ->cols([
                'tpl.admissionsPipelineDocumentTemplateID',
                'tpl.name',
                'tpl.description',
                'tpl.isRequired',
                'tpl.scope',
                'tpl.scopeValue',
                'tpl.acceptedFileTypes',
                'tpl.maxFileSizeMB',
                'tpl.sortOrder',
                'tpl.active',
            ])
            ->orderBy(['tpl.scope ASC', 'tpl.scopeValue ASC', 'tpl.sortOrder ASC', 'tpl.name ASC']);

        $criteria->addFilterRules([
            'scope' => function ($query, $scope) {
                return $query->where('tpl.scope = :scope')->bindValue('scope', $scope);
            },
            'active' => function ($query, $active) {
                return $query->where('tpl.active = :active')->bindValue('active', $active);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    /**
     * Returns all active templates applicable to a given lead:
     * Global templates + Programme-scoped templates matching the lead's programme
     * + FormGroup-scoped templates matching the lead's form group (if converted).
     */
    public function getTemplatesForLead(array $lead): array
    {
        return $this->db()->select(
            "SELECT * FROM admissionsPipelineDocumentTemplate
             WHERE active = 'Y'
               AND (
                   scope = 'Global'
                   OR (scope = 'Programme' AND scopeValue = :programme)
                   OR (scope = 'FormGroup' AND scopeValue = :formGroup)
               )
             ORDER BY sortOrder ASC, name ASC",
            [
                'programme' => $lead['programmeInterest'] ?? '',
                'formGroup' => $lead['gibbonFormGroupID']  ?? '',
            ]
        )->fetchAll();
    }

    /**
     * Returns all distinct programme values already used in templates,
     * for use in the scope selector dropdown.
     */
    public function getExistingProgrammes(): array
    {
        return $this->db()->select(
            "SELECT DISTINCT scopeValue FROM admissionsPipelineDocumentTemplate
             WHERE scope = 'Programme' AND scopeValue IS NOT NULL ORDER BY scopeValue"
        )->fetchAll(\PDO::FETCH_COLUMN);
    }
}

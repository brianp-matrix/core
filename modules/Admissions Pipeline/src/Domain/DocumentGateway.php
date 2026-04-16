<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class DocumentGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'admissionsPipelineDocument';
    private static $primaryKey = 'admissionsPipelineDocumentID';

    public function getAllDocumentTypes($activeOnly = true)
    {
        $where = $activeOnly ? "WHERE active = 'Y'" : '';
        return $this->db()->select(
            "SELECT * FROM admissionsPipelineDocumentType $where ORDER BY sortOrder ASC, name ASC"
        )->fetchAll();
    }

    public function getDocumentTypeByID($id)
    {
        return $this->db()->selectOne(
            "SELECT * FROM admissionsPipelineDocumentType WHERE admissionsPipelineDocumentTypeID = :id",
            ['id' => $id]
        );
    }

    public function getDocumentTypesForLead($programme = null, $formGroupID = null)
    {
        $types = $this->getAllDocumentTypes(true);
        return array_filter($types, function ($type) use ($programme, $formGroupID) {
            if (!empty($type['programmeFilter']) && !empty($programme)) {
                $allowed = array_map('trim', explode(',', $type['programmeFilter']));
                if (!in_array($programme, $allowed)) return false;
            }
            if (!empty($type['formGroupFilter']) && !empty($formGroupID)) {
                $allowed = array_map('trim', explode(',', $type['formGroupFilter']));
                if (!in_array((string) $formGroupID, $allowed)) return false;
            }
            return true;
        });
    }

    public function insertDocumentType(array $data)
    {
        $cols    = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert(
            "INSERT INTO admissionsPipelineDocumentType ($cols) VALUES ($holders)",
            $data
        );
    }

    public function updateDocumentType($id, array $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['admissionsPipelineDocumentTypeID'] = $id;
        return $this->db()->update(
            "UPDATE admissionsPipelineDocumentType SET $sets WHERE admissionsPipelineDocumentTypeID = :admissionsPipelineDocumentTypeID",
            $data
        );
    }

    public function deleteDocumentType($id)
    {
        return $this->db()->delete(
            "DELETE FROM admissionsPipelineDocumentType WHERE admissionsPipelineDocumentTypeID = :id",
            ['id' => $id]
        );
    }

    public function getDocumentsForLead($leadID)
    {
        return $this->db()->select(
            "SELECT doc.*, dt.name AS typeName, dt.description AS typeDescription,
                    dt.required, dt.allowApplicantUpload, dt.acceptedFileTypes, dt.maxFileSizeMB,
                    CONCAT(up.preferredName, ' ', up.surname) AS uploadedByName,
                    CONCAT(rv.preferredName, ' ', rv.surname) AS reviewedByName
             FROM admissionsPipelineDocument AS doc
             JOIN admissionsPipelineDocumentType AS dt
                  ON dt.admissionsPipelineDocumentTypeID = doc.admissionsPipelineDocumentTypeID
             LEFT JOIN gibbonPerson AS up ON up.gibbonPersonID = doc.gibbonPersonIDUploaded
             LEFT JOIN gibbonPerson AS rv ON rv.gibbonPersonID = doc.gibbonPersonIDReviewed
             WHERE doc.admissionsPipelineLeadID = :leadID
             ORDER BY dt.sortOrder ASC, dt.name ASC",
            ['leadID' => $leadID]
        )->fetchAll();
    }

    public function getDocumentByID($documentID)
    {
        return $this->db()->selectOne(
            "SELECT doc.*, dt.name AS typeName, dt.acceptedFileTypes, dt.maxFileSizeMB, dt.allowApplicantUpload
             FROM admissionsPipelineDocument AS doc
             JOIN admissionsPipelineDocumentType AS dt
                  ON dt.admissionsPipelineDocumentTypeID = doc.admissionsPipelineDocumentTypeID
             WHERE doc.admissionsPipelineDocumentID = :id",
            ['id' => $documentID]
        );
    }

    public function getDocumentByLeadAndType($leadID, $typeID)
    {
        return $this->db()->selectOne(
            "SELECT * FROM admissionsPipelineDocument
             WHERE admissionsPipelineLeadID = :leadID
               AND admissionsPipelineDocumentTypeID = :typeID",
            ['leadID' => $leadID, 'typeID' => $typeID]
        );
    }

    public function ensureDocumentRows($leadID, array $documentTypes)
    {
        foreach ($documentTypes as $type) {
            $existing = $this->getDocumentByLeadAndType($leadID, $type['admissionsPipelineDocumentTypeID']);
            if (empty($existing)) {
                $this->insert([
                    'admissionsPipelineLeadID'         => $leadID,
                    'admissionsPipelineDocumentTypeID' => $type['admissionsPipelineDocumentTypeID'],
                    'status'                           => 'Not Submitted',
                    'timestampCreated'                 => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function updateDocumentStatus($documentID, $status, $reviewerPersonID, $notes = null, $rejectionReason = null)
    {
        $data = [
            'status'                 => $status,
            'gibbonPersonIDReviewed' => $reviewerPersonID,
            'timestampReviewed'      => date('Y-m-d H:i:s'),
        ];
        if ($notes !== null)           $data['staffNotes']      = $notes;
        if ($rejectionReason !== null) $data['rejectionReason'] = $rejectionReason;
        return $this->update($documentID, $data);
    }

    public function attachFile($documentID, $filename, $originalName, $fileSizeKB, $mimeType, $uploaderPersonID)
    {
        return $this->update($documentID, [
            'filename'               => $filename,
            'originalFilename'       => $originalName,
            'fileSizeKB'             => $fileSizeKB,
            'mimeType'               => $mimeType,
            'gibbonPersonIDUploaded'  => $uploaderPersonID,
            'status'               => 'Uploaded',
            'timestampUploaded'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function getDocumentByLeadAndTemplate($leadID, $templateID)
    {
        return $this->db()->selectOne(
            "SELECT * FROM admissionsPipelineDocument
             WHERE admissionsPipelineLeadID = :leadID
               AND admissionsPipelineDocumentTemplateID = :templateID",
            ['leadID' => $leadID, 'templateID' => $templateID]
        );
    }

    /**
     * Builds a checklist array by matching templates against existing document rows.
     * Returns one row per template with document status merged in.
     */
    public function getChecklistForLead(int $leadID, array $templates): array
    {
        $docs = $this->db()->select(
            "SELECT * FROM admissionsPipelineDocument WHERE admissionsPipelineLeadID = :leadID",
            ['leadID' => $leadID]
        )->fetchAll();

        $docsByTemplate = [];
        foreach ($docs as $d) {
            $docsByTemplate[$d['admissionsPipelineDocumentTemplateID']] = $d;
        }

        $checklist = [];
        foreach ($templates as $tpl) {
            $tplID = $tpl['admissionsPipelineDocumentTemplateID'];
            $doc   = $docsByTemplate[$tplID] ?? null;

            // Auto-create document row if it doesn't exist
            if (!$doc) {
                $this->insert([
                    'admissionsPipelineLeadID'             => $leadID,
                    'admissionsPipelineDocumentTemplateID' => $tplID,
                    'status'                               => 'Not Submitted',
                    'timestampCreated'                     => date('Y-m-d H:i:s'),
                ]);
                $doc = $this->getDocumentByLeadAndTemplate($leadID, $tplID);
            }

            $checklist[] = array_merge($doc ?: [], [
                'templateName'        => $tpl['name'],
                'templateDescription' => $tpl['description'] ?? '',
                'isRequired'          => $tpl['isRequired'],
                'acceptedFileTypes'   => $tpl['acceptedFileTypes'],
                'maxFileSizeMB'       => $tpl['maxFileSizeMB'],
            ]);
        }

        return $checklist;
    }

    public function getSummaryForLead($leadID)
    {
        return $this->db()->select(
            "SELECT status, COUNT(*) AS total
             FROM admissionsPipelineDocument
             WHERE admissionsPipelineLeadID = :leadID
             GROUP BY status",
            ['leadID' => $leadID]
        )->fetchAll();
    }

    public function getDocumentSummaryForLead($leadID)
    {
        return $this->db()->select(
            "SELECT status, COUNT(*) AS total
             FROM admissionsPipelineDocument
             WHERE admissionsPipelineLeadID = :leadID
             GROUP BY status",
            ['leadID' => $leadID]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function queryMissingDocuments(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineDocument AS doc')
            ->cols([
                'l.admissionsPipelineLeadID',
                'l.surname',
                'l.preferredName',
                'l.email',
                'l.programmeInterest',
                'l.status AS leadStatus',
                'tpl.name AS documentName',
                'tpl.isRequired',
                'doc.status AS docStatus',
            ])
            ->innerJoin('admissionsPipelineLead AS l',
                'l.admissionsPipelineLeadID = doc.admissionsPipelineLeadID')
            ->innerJoin('admissionsPipelineDocumentTemplate AS tpl',
                'tpl.admissionsPipelineDocumentTemplateID = doc.admissionsPipelineDocumentTemplateID')
            ->where('l.gibbonSchoolYearID = :yr')
            ->where("doc.status IN ('Not Submitted','Uploaded','Rejected')")
            ->where("l.status NOT IN ('Withdrawn')")
            ->bindValue('yr', $gibbonSchoolYearID);

        $criteria->addFilterRules([
            'programme' => function ($query, $programme) {
                return $query->where('l.programmeInterest = :programme')
                             ->bindValue('programme', $programme);
            },
            'required' => function ($query, $required) {
                return $query->where('tpl.isRequired = :required')
                             ->bindValue('required', $required);
            },
            'leadStatus' => function ($query, $leadStatus) {
                return $query->where('l.status = :leadStatus')
                             ->bindValue('leadStatus', $leadStatus);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    public function queryLeadsWithMissingDocs(QueryCriteria $criteria, $gibbonSchoolYearID)
    {
        $query = $this->newQuery()
            ->from('admissionsPipelineLead AS l')
            ->cols([
                'l.admissionsPipelineLeadID',
                'l.surname',
                'l.preferredName',
                'l.email',
                'l.programmeInterest',
                'l.status AS leadStatus',
                'COUNT(doc.admissionsPipelineDocumentID) AS totalDocs',
                "SUM(CASE WHEN doc.status IN ('Not Submitted','Uploaded','Rejected') AND dt.required = 'Y' THEN 1 ELSE 0 END) AS outstandingDocs",
                "SUM(CASE WHEN doc.status = 'Verified' THEN 1 ELSE 0 END) AS verifiedDocs",
            ])
            ->leftJoin('admissionsPipelineDocument AS doc',
                'doc.admissionsPipelineLeadID = l.admissionsPipelineLeadID')
            ->leftJoin('admissionsPipelineDocumentType AS dt',
                'dt.admissionsPipelineDocumentTypeID = doc.admissionsPipelineDocumentTypeID')
            ->where('l.gibbonSchoolYearID = :yr')
            ->where("l.status NOT IN ('Withdrawn')")
            ->bindValue('yr', $gibbonSchoolYearID)
            ->groupBy(['l.admissionsPipelineLeadID'])
            ->having('outstandingDocs > 0');

        return $this->runQuery($query, $criteria);
    }
}

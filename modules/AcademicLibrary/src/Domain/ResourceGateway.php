<?php
namespace Gibbon\Module\AcademicLibrary\Domain;

use Gibbon\Domain\Traits\TableAware;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\QueryableGateway;

class ResourceGateway extends QueryableGateway
{
    use TableAware;

    private static $tableName  = 'academicLibraryResource';
    private static $primaryKey = 'academicLibraryResourceID';
    private static $searchable = ['title', 'authors', 'journal', 'keywords', 'abstract', 'subjectArea'];

    public function queryResources(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('academicLibraryResource AS r')
            ->cols(['r.*'])
            ->where("r.active = 'Y'");

        $criteria->addFilterRules([
            'type' => function ($query, $type) {
                return $query->where('r.resourceType = :type')->bindValue('type', $type);
            },
            'subject' => function ($query, $subject) {
                return $query->where('r.subjectArea LIKE :subject')->bindValue('subject', '%' . $subject . '%');
            },
            'course' => function ($query, $course) {
                return $query->where('r.courseTag LIKE :course')->bindValue('course', '%' . $course . '%');
            },
            'year' => function ($query, $year) {
                return $query->where('r.year = :year')->bindValue('year', $year);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    public function queryAllResources(QueryCriteria $criteria)
    {
        $query = $this->newQuery()
            ->from('academicLibraryResource AS r')
            ->cols(['r.*']);

        $criteria->addFilterRules([
            'type' => function ($query, $type) {
                return $query->where('r.resourceType = :type')->bindValue('type', $type);
            },
            'active' => function ($query, $active) {
                return $query->where('r.active = :active')->bindValue('active', $active);
            },
        ]);

        return $this->runQuery($query, $criteria);
    }

    public function fullTextSearch($searchTerm, $limit = 20, $offset = 0)
    {
        return $this->db()->select(
            "SELECT r.*,
                    MATCH(title, authors, abstract, keywords, journal, subjectArea) AGAINST(:search IN BOOLEAN MODE) AS relevance
             FROM academicLibraryResource AS r
             WHERE r.active = 'Y'
               AND MATCH(title, authors, abstract, keywords, journal, subjectArea) AGAINST(:search IN BOOLEAN MODE)
             ORDER BY relevance DESC
             LIMIT :lim OFFSET :off",
            ['search' => $searchTerm, 'lim' => $limit, 'off' => $offset]
        )->fetchAll();
    }

    public function simpleSearch($searchTerm, $limit = 20, $offset = 0)
    {
        $like = '%' . $searchTerm . '%';
        return $this->db()->select(
            "SELECT r.*
             FROM academicLibraryResource AS r
             WHERE r.active = 'Y'
               AND (r.title LIKE :s OR r.authors LIKE :s OR r.journal LIKE :s
                    OR r.keywords LIKE :s OR r.abstract LIKE :s OR r.subjectArea LIKE :s OR r.courseTag LIKE :s)
             ORDER BY r.year DESC, r.title
             LIMIT :lim OFFSET :off",
            ['s' => $like, 'lim' => $limit, 'off' => $offset]
        )->fetchAll();
    }

    public function getResourceByID($id)
    {
        return $this->db()->selectOne(
            "SELECT * FROM academicLibraryResource WHERE academicLibraryResourceID = :id",
            ['id' => $id]
        );
    }

    public function getResourceByDOI($doi)
    {
        return $this->db()->selectOne(
            "SELECT * FROM academicLibraryResource WHERE doi = :doi",
            ['doi' => $doi]
        );
    }

    public function insertResource($data)
    {
        $cols = implode(', ', array_keys($data));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($data)));
        return $this->db()->insert("INSERT INTO academicLibraryResource ($cols) VALUES ($holders)", $data);
    }

    public function updateResource($id, $data)
    {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['id'] = $id;
        return $this->db()->statement("UPDATE academicLibraryResource SET $sets WHERE academicLibraryResourceID = :id", $data);
    }

    public function deleteResource($id)
    {
        return $this->db()->statement("DELETE FROM academicLibraryResource WHERE academicLibraryResourceID = :id", ['id' => $id]);
    }

    public function getResourceCounts()
    {
        return $this->db()->select(
            "SELECT resourceType, COUNT(*) AS total FROM academicLibraryResource WHERE active = 'Y' GROUP BY resourceType ORDER BY total DESC"
        )->fetchAll();
    }
}

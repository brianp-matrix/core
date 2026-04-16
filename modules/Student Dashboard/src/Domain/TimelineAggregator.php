<?php
/*
Student Dashboard module — TimelineAggregator
Merges activities from all source tables into a single chronological timeline.
*/

namespace Gibbon\Module\StudentDashboard\Domain;

use Gibbon\Contracts\Database\Connection;

class TimelineAggregator
{
    protected $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    /**
     * Get a unified, paginated timeline for a student.
     *
     * @param string $gibbonPersonID
     * @param string $gibbonSchoolYearID
     * @param array  $enabledSources  e.g. ['Notes','Behaviour','Attendance','Grades','Pipeline','Communications','Activities']
     * @param int    $page            1-based page number
     * @param int    $pageSize        items per page
     * @return array ['entries' => [...], 'hasMore' => bool]
     */
    public function getTimeline($gibbonPersonID, $gibbonSchoolYearID, $enabledSources = [], $page = 1, $pageSize = 20)
    {
        $entries = [];

        $params = [
            'gibbonPersonID'     => $gibbonPersonID,
            'gibbonSchoolYearID' => $gibbonSchoolYearID,
        ];

        // Fetch from each enabled source
        if (in_array('Activities', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchDashboardActivities($gibbonPersonID));
        }
        if (in_array('Notes', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchStudentNotes($gibbonPersonID));
        }
        if (in_array('Behaviour', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchBehaviour($gibbonPersonID, $gibbonSchoolYearID));
        }
        if (in_array('Attendance', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchAttendance($gibbonPersonID, $gibbonSchoolYearID));
        }
        if (in_array('Grades', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchGrades($gibbonPersonID, $gibbonSchoolYearID));
        }
        if (in_array('Pipeline', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchPipelineActivities($gibbonPersonID));
        }
        if (in_array('Communications', $enabledSources)) {
            $entries = array_merge($entries, $this->fetchCommunications($gibbonPersonID));
        }

        // Sort by pinned first, then timestamp descending
        usort($entries, function ($a, $b) {
            if (($a['pinned'] ?? false) !== ($b['pinned'] ?? false)) {
                return ($a['pinned'] ?? false) ? -1 : 1;
            }
            return strcmp($b['timestamp'], $a['timestamp']);
        });

        // Paginate
        $offset  = ($page - 1) * $pageSize;
        $paged   = array_slice($entries, $offset, $pageSize + 1);
        $hasMore = count($paged) > $pageSize;

        return [
            'entries' => array_slice($paged, 0, $pageSize),
            'hasMore' => $hasMore,
            'total'   => count($entries),
        ];
    }

    // ---- Source: Dashboard custom activities ----

    protected function fetchDashboardActivities($gibbonPersonID)
    {
        $rows = $this->db->select(
            "SELECT a.*, CONCAT(creator.preferredName, ' ', creator.surname) AS creatorName
             FROM studentDashboardActivity AS a
             LEFT JOIN gibbonPerson AS creator ON creator.gibbonPersonID = a.gibbonPersonIDCreator
             WHERE a.gibbonPersonID = :gibbonPersonID
             ORDER BY a.timestamp DESC LIMIT 100",
            ['gibbonPersonID' => $gibbonPersonID]
        )->fetchAll();

        return array_map(function ($row) {
            return [
                'source'    => 'Activities',
                'type'      => $row['type'],
                'icon'      => $this->getIcon($row['type']),
                'title'     => $row['title'],
                'detail'    => $row['detail'],
                'creator'   => $row['creatorName'] ?? '',
                'timestamp' => $row['timestamp'],
                'pinned'    => $row['isPinned'] === 'Y',
                'private'   => $row['isPrivate'] === 'Y',
                'sourceID'  => $row['studentDashboardActivityID'],
            ];
        }, $rows);
    }

    // ---- Source: Student notes ----

    protected function fetchStudentNotes($gibbonPersonID)
    {
        $rows = $this->db->select(
            "SELECT sn.gibbonStudentNoteID, sn.title, sn.note, sn.timestamp,
                    CONCAT(creator.preferredName, ' ', creator.surname) AS creatorName,
                    snc.name AS categoryName
             FROM gibbonStudentNote AS sn
             LEFT JOIN gibbonPerson AS creator ON creator.gibbonPersonID = sn.gibbonPersonIDCreator
             LEFT JOIN gibbonStudentNoteCategory AS snc ON snc.gibbonStudentNoteCategoryID = sn.gibbonStudentNoteCategoryID
             WHERE sn.gibbonPersonID = :gibbonPersonID
             ORDER BY sn.timestamp DESC LIMIT 100",
            ['gibbonPersonID' => $gibbonPersonID]
        )->fetchAll();

        return array_map(function ($row) {
            $title = $row['title'] ?: __('Student Note');
            if (!empty($row['categoryName'])) {
                $title .= ' [' . $row['categoryName'] . ']';
            }
            return [
                'source'    => 'Notes',
                'type'      => 'Student Note',
                'icon'      => '&#128221;',
                'title'     => $title,
                'detail'    => $row['note'],
                'creator'   => $row['creatorName'] ?? '',
                'timestamp' => $row['timestamp'],
                'pinned'    => false,
                'private'   => false,
                'sourceID'  => $row['gibbonStudentNoteID'],
            ];
        }, $rows);
    }

    // ---- Source: Behaviour ----

    protected function fetchBehaviour($gibbonPersonID, $gibbonSchoolYearID)
    {
        $rows = $this->db->select(
            "SELECT b.gibbonBehaviourID, b.type, b.descriptor, b.level, b.comment, b.date, b.timestamp,
                    CONCAT(creator.preferredName, ' ', creator.surname) AS creatorName
             FROM gibbonBehaviour AS b
             LEFT JOIN gibbonPerson AS creator ON creator.gibbonPersonID = b.gibbonPersonIDCreator
             WHERE b.gibbonPersonID = :gibbonPersonID
               AND b.gibbonSchoolYearID = :gibbonSchoolYearID
             ORDER BY b.timestamp DESC LIMIT 100",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();

        return array_map(function ($row) {
            $typeLabel = __($row['type']);
            $icon = ($row['type'] === 'Positive') ? '&#11088;' : (($row['type'] === 'Negative') ? '&#9888;' : '&#128065;');
            $title = $typeLabel;
            if (!empty($row['descriptor'])) {
                $title .= ': ' . $row['descriptor'];
            }
            if (!empty($row['level'])) {
                $title .= ' (' . $row['level'] . ')';
            }
            return [
                'source'    => 'Behaviour',
                'type'      => 'Behaviour ' . $row['type'],
                'icon'      => $icon,
                'title'     => $title,
                'detail'    => $row['comment'],
                'creator'   => $row['creatorName'] ?? '',
                'timestamp' => $row['timestamp'],
                'pinned'    => false,
                'private'   => false,
                'sourceID'  => $row['gibbonBehaviourID'],
            ];
        }, $rows);
    }

    // ---- Source: Attendance (absences and lates only) ----

    protected function fetchAttendance($gibbonPersonID, $gibbonSchoolYearID)
    {
        $rows = $this->db->select(
            "SELECT alp.gibbonAttendanceLogPersonID, alp.type, alp.reason, alp.comment,
                    alp.date, alp.context, alp.direction, alp.timestampTaken,
                    ac.name AS codeName, ac.scope,
                    CONCAT(taker.preferredName, ' ', taker.surname) AS takerName
             FROM gibbonAttendanceLogPerson AS alp
             LEFT JOIN gibbonAttendanceCode AS ac ON ac.gibbonAttendanceCodeID = alp.gibbonAttendanceCodeID
             LEFT JOIN gibbonPerson AS taker ON taker.gibbonPersonID = alp.gibbonPersonIDTaker
             JOIN gibbonSchoolYear AS sy ON sy.gibbonSchoolYearID = :gibbonSchoolYearID
             WHERE alp.gibbonPersonID = :gibbonPersonID
               AND alp.date BETWEEN sy.firstDay AND sy.lastDay
               AND alp.direction = 'Out'
             ORDER BY alp.date DESC, alp.timestampTaken DESC LIMIT 100",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();

        return array_map(function ($row) {
            $title = $row['codeName'] ?? $row['type'] ?? __('Absent');
            if (!empty($row['scope'])) {
                $title .= ' (' . $row['scope'] . ')';
            }
            if (!empty($row['context'])) {
                $title .= ' — ' . $row['context'];
            }
            $detail = '';
            if (!empty($row['reason'])) {
                $detail .= __('Reason:') . ' ' . $row['reason'];
            }
            if (!empty($row['comment'])) {
                $detail .= ($detail ? ' — ' : '') . $row['comment'];
            }
            $ts = $row['timestampTaken'] ?? ($row['date'] . ' 00:00:00');
            return [
                'source'    => 'Attendance',
                'type'      => 'Attendance',
                'icon'      => '&#128197;',
                'title'     => $title,
                'detail'    => $detail,
                'creator'   => $row['takerName'] ?? '',
                'timestamp' => $ts,
                'pinned'    => false,
                'private'   => false,
                'sourceID'  => $row['gibbonAttendanceLogPersonID'],
            ];
        }, $rows);
    }

    // ---- Source: Grades (markbook entries) ----

    protected function fetchGrades($gibbonPersonID, $gibbonSchoolYearID)
    {
        $rows = $this->db->select(
            "SELECT me.gibbonMarkbookEntryID, mc.name AS columnName, mc.type AS columnType,
                    mc.date AS columnDate, me.attainmentValue, me.attainmentValueRaw,
                    me.attainmentDescriptor, me.effortValue, me.effortDescriptor, me.comment,
                    mc.attainmentRawMax,
                    c.nameShort AS courseShort, cc.nameShort AS classShort,
                    CONCAT(editor.preferredName, ' ', editor.surname) AS editorName
             FROM gibbonMarkbookEntry AS me
             JOIN gibbonMarkbookColumn AS mc ON mc.gibbonMarkbookColumnID = me.gibbonMarkbookColumnID
             JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = mc.gibbonCourseClassID
             JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
             LEFT JOIN gibbonPerson AS editor ON editor.gibbonPersonID = me.gibbonPersonIDLastEdit
             WHERE me.gibbonPersonIDStudent = :gibbonPersonID
               AND c.gibbonSchoolYearID = :gibbonSchoolYearID
             ORDER BY mc.date DESC, mc.sequenceNumber DESC LIMIT 100",
            ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
        )->fetchAll();

        return array_map(function ($row) {
            $title = $row['courseShort'] . '.' . $row['classShort'] . ' — ' . $row['columnName'];
            if (!empty($row['columnType'])) {
                $title .= ' (' . $row['columnType'] . ')';
            }

            $parts = [];
            if (!empty($row['attainmentValue'])) {
                $grade = $row['attainmentValue'];
                if (!empty($row['attainmentValueRaw']) && !empty($row['attainmentRawMax'])) {
                    $grade .= ' (' . $row['attainmentValueRaw'] . '/' . $row['attainmentRawMax'] . ')';
                }
                $parts[] = __('Grade:') . ' ' . $grade;
            }
            if (!empty($row['effortValue'])) {
                $parts[] = __('Effort:') . ' ' . $row['effortValue'];
            }
            if (!empty($row['comment'])) {
                $parts[] = $row['comment'];
            }

            $ts = (!empty($row['columnDate'])) ? $row['columnDate'] . ' 12:00:00' : date('Y-m-d H:i:s');

            return [
                'source'    => 'Grades',
                'type'      => 'Grade',
                'icon'      => '&#127891;',
                'title'     => $title,
                'detail'    => implode(' | ', $parts),
                'creator'   => $row['editorName'] ?? '',
                'timestamp' => $ts,
                'pinned'    => false,
                'private'   => false,
                'sourceID'  => $row['gibbonMarkbookEntryID'],
            ];
        }, $rows);
    }

    // ---- Source: Pipeline activities ----

    protected function fetchPipelineActivities($gibbonPersonID)
    {
        // First find the linked lead (selectOne returns scalar for single-column queries)
        $leadID = $this->db->selectOne(
            "SELECT admissionsPipelineLeadID FROM admissionsPipelineLead WHERE gibbonPersonIDStudent = :gibbonPersonID",
            ['gibbonPersonID' => $gibbonPersonID]
        );

        if (empty($leadID)) {
            return [];
        }

        $rows = $this->db->select(
            "SELECT pa.*, CONCAT(creator.preferredName, ' ', creator.surname) AS creatorName
             FROM admissionsPipelineActivity AS pa
             LEFT JOIN gibbonPerson AS creator ON creator.gibbonPersonID = pa.gibbonPersonID
             WHERE pa.admissionsPipelineLeadID = :leadID
             ORDER BY pa.timestamp DESC LIMIT 100",
            ['leadID' => $leadID]
        )->fetchAll();

        return array_map(function ($row) {
            $typeIcons = [
                'Note'          => '&#128203;',
                'Email'         => '&#9993;',
                'Phone'         => '&#128222;',
                'Visit'         => '&#127979;',
                'Status Change' => '&#8594;',
                'Conversion'    => '&#9989;',
            ];
            $icon = $typeIcons[$row['type']] ?? '&#8226;';

            $title = __('Pipeline') . ': ' . $row['type'];
            $detail = $row['detail'] ?? '';
            if ($row['type'] === 'Status Change' && !empty($row['statusFrom'])) {
                $detail = $row['statusFrom'] . ' → ' . $row['statusTo'] . ($detail ? ' — ' . $detail : '');
            }

            return [
                'source'    => 'Pipeline',
                'type'      => 'Pipeline ' . $row['type'],
                'icon'      => $icon,
                'title'     => $title,
                'detail'    => $detail,
                'creator'   => $row['creatorName'] ?? '',
                'timestamp' => $row['timestamp'],
                'pinned'    => false,
                'private'   => false,
                'sourceID'  => $row['admissionsPipelineActivityID'],
            ];
        }, $rows);
    }

    // ---- Source: Communications ----

    protected function fetchCommunications($gibbonPersonID)
    {
        $rows = $this->db->select(
            "SELECT c.*, CONCAT(sender.preferredName, ' ', sender.surname) AS senderName
             FROM studentDashboardCommunication AS c
             LEFT JOIN gibbonPerson AS sender ON sender.gibbonPersonID = c.gibbonPersonIDSender
             WHERE c.gibbonPersonID = :gibbonPersonID
             ORDER BY c.timestamp DESC LIMIT 100",
            ['gibbonPersonID' => $gibbonPersonID]
        )->fetchAll();

        return array_map(function ($row) {
            $dirIcon = ($row['direction'] === 'Inbound') ? '&#128229;' : '&#128228;';
            $title = $row['direction'] . ' ' . $row['channel'];
            if (!empty($row['subject'])) {
                $title .= ': ' . $row['subject'];
            }
            return [
                'source'    => 'Communications',
                'type'      => $row['channel'],
                'icon'      => $dirIcon,
                'title'     => $title,
                'detail'    => $row['body'],
                'creator'   => $row['senderName'] ?? '',
                'timestamp' => $row['timestamp'],
                'pinned'    => false,
                'private'   => false,
                'sourceID'  => $row['studentDashboardCommunicationID'],
            ];
        }, $rows);
    }

    // ---- Icon helper ----

    protected function getIcon($type)
    {
        $icons = [
            'Note'           => '&#128203;',
            'Email Sent'     => '&#9993;',
            'Email Received' => '&#128233;',
            'Phone Call'     => '&#128222;',
            'Meeting'        => '&#128101;',
            'Document'       => '&#128196;',
            'Flag'           => '&#128681;',
            'Milestone'      => '&#127942;',
            'Other'          => '&#8226;',
        ];
        return $icons[$type] ?? '&#8226;';
    }
}

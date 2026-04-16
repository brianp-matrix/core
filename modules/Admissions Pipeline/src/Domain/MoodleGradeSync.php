<?php
namespace Gibbon\Module\AdmissionsPipeline\Domain;

/**
 * Handles communication with the Moodle REST API for grade synchronisation.
 */
class MoodleGradeSync
{
    protected $baseURL;
    protected $token;

    public function __construct(string $baseURL, string $token)
    {
        $this->baseURL = rtrim($baseURL, '/');
        $this->token   = $token;
    }

    /**
     * Call a Moodle webservice function.
     *
     * @param string $function  Moodle ws function name
     * @param array  $params    Additional query parameters
     * @return array            Decoded JSON response
     * @throws \RuntimeException on connection or API errors
     */
    public function call(string $function, array $params = []): array
    {
        $url = $this->baseURL . '/webservice/rest/server.php?' . http_build_query(array_merge([
            'wstoken'            => $this->token,
            'wsfunction'         => $function,
            'moodlewsrestformat' => 'json',
        ], $params));

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \RuntimeException('Moodle API connection failed: ' . $error);
        }

        if ($httpCode !== 200) {
            throw new \RuntimeException('Moodle API returned HTTP ' . $httpCode);
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Invalid JSON from Moodle API');
        }

        if (isset($data['exception'])) {
            throw new \RuntimeException('Moodle error: ' . ($data['message'] ?? $data['exception']));
        }

        return $data;
    }

    /**
     * Fetch grades from Moodle. Returns a normalised array of grade records.
     *
     * @param int|null $courseID  Optional Moodle course ID to limit results
     * @return array  Each element: [moodleGradeID, moodleUserID, subject, grade, gradeMax]
     */
    public function fetchGrades(?int $courseID = null): array
    {
        $params = [];
        if ($courseID) {
            $params['courseid'] = $courseID;
        }

        // gradereport_overview_get_course_grades returns grades per user per course
        $data = $this->call('gradereport_overview_get_course_grades', $params);

        $grades = [];
        foreach ($data['grades'] ?? [] as $item) {
            $grades[] = [
                'moodleGradeID' => ($item['courseid'] ?? '') . '_' . ($item['userid'] ?? ''),
                'moodleUserID'  => $item['userid'] ?? null,
                'subject'       => $item['courseidnumber'] ?? $item['courseid'] ?? '',
                'grade'         => $item['grade'] ?? '',
                'gradeMax'      => $item['rawgrade'] ?? null,
            ];
        }

        return $grades;
    }

    /**
     * Test the connection by fetching site info.
     *
     * @return array  Site info from Moodle
     */
    public function testConnection(): array
    {
        return $this->call('core_webservice_get_site_info');
    }
}

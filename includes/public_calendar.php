<?php
/**
 * Build the public calendar for one school only. A missing school never
 * queries tenant-owned events.
 */
function public_calendar_data(PDO $pdo, ?int $schoolId, string $typeFilter = ''): array
{
    $events = [];
    $totalCount = $holidayCount = $functionCount = $examCount = 0;
    if ($schoolId !== null && $schoolId > 0) {
        $stmt = $pdo->prepare("SELECT title, event_type, description, event_date, end_date, is_holiday
                               FROM school_events WHERE school_id = ? AND status <> 'Cancelled'
                               ORDER BY event_date ASC, id ASC");
        $stmt->execute([$schoolId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
            $totalCount++;
            $holiday = (int)$event['is_holiday'] === 1 || $event['event_type'] === 'Holiday';
            if ($holiday) $holidayCount++;
            if ($event['event_type'] === 'Function') $functionCount++;
            if ($event['event_type'] === 'Exam') $examCount++;
            if ($typeFilter === '' ||
                ($typeFilter === 'Holiday' && $holiday) ||
                ($typeFilter !== 'Holiday' && $event['event_type'] === $typeFilter)) {
                $events[] = $event;
            }
        }
    }
    return compact('events', 'totalCount', 'holidayCount', 'functionCount', 'examCount');
}

function public_calendar_filter_url(?array $school, string $type = ''): string
{
    $query = [];
    if ($school) $query['code'] = $school['school_code'];
    if ($type !== '') $query['type'] = $type;
    return 'public_events.php' . ($query ? '?' . http_build_query($query) : '');
}

<?php

/**
 * Escape output safely before displaying it
 * inside HTML.
 *
 * This helps protect against XSS attacks.
 */

function e($value)
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Redirect to another page.
 */

function redirect($url)
{
    header("Location: " . $url);
    exit;
}

/**
 * Create a flash message.
 *
 * Flash messages are temporary messages
 * that disappear after being displayed.
 */

function setFlashMessage($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Display the flash message.
 */

function displayFlashMessage()
{
    if (!isset($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];

    echo '
    <div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show">
        ' . e($flash['message']) . '

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert">
        </button>
    </div>
    ';

    unset($_SESSION['flash']);
}

/**
 * Get translated text for the current language
 * 
 * @param string $key The translation key
 * @param string|null $language The language (defaults to session language)
 * @return string The translated text or the key if not found
 */
function t($key)
{
    return $key;
}

/**
 * Generate an HTML calendar for a given month/year
 * with ticket count indicators
 * 
 * @param int $year The year
 * @param int $month The month (1-12)
 * @param array $ticketsByDate Array of dates with ticket counts
 * @return string HTML calendar
 */
function generateCalendar($year, $month, $ticketsByDate = [])
{
    $firstDay = mktime(0, 0, 0, $month, 1, $year);
    $lastDay = date('t', $firstDay);
    $startingDayOfWeek = date('w', $firstDay);
    
    $monthName = date('F', $firstDay);
    $today = date('Y-m-d');
    
    $html = '<div class="calendar-widget">';
    $html .= '<div class="calendar-header">';
    $html .= '<h5 class="fw-bold mb-0">' . e($monthName) . ' ' . $year . '</h5>';
    $html .= '</div>';
    
    // Day headers
    $html .= '<div class="calendar-grid">';
    $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    foreach ($dayNames as $dayName) {
        $html .= '<div class="calendar-day-header">' . $dayName . '</div>';
    }
    
    // Empty cells before first day
    for ($i = 0; $i < $startingDayOfWeek; $i++) {
        $html .= '<div class="calendar-day empty"></div>';
    }
    
    // Days of month
    for ($day = 1; $day <= $lastDay; $day++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $isToday = ($dateStr === $today) ? 'today' : '';
        $ticketCount = isset($ticketsByDate[$dateStr]) ? $ticketsByDate[$dateStr] : 0;
        $ticketClass = $ticketCount > 0 ? 'has-tickets' : '';
        
        $html .= '<div class="calendar-day ' . $isToday . ' ' . $ticketClass . '">';
        $html .= '<div class="calendar-day-number">' . $day . '</div>';
        if ($ticketCount > 0) {
            $html .= '<div class="calendar-day-badge">' . $ticketCount . '</div>';
        }
        $html .= '</div>';
    }
    
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

?>


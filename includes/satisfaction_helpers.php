<?php

/**
 * =========================================================
 * SATISFACTION RATING HELPERS
 * =========================================================
 * 
 * Functions for customer satisfaction tracking and reporting
 */

/**
 * Get satisfaction rating for a ticket
 */
function getSatisfactionRating(PDO $pdo, $ticketId)
{
    $stmt = $pdo->prepare("
        SELECT 
            id,
            ticket_id,
            rating,
            feedback,
            created_at
        FROM satisfaction_ratings
        WHERE ticket_id = ?
        LIMIT 1
    ");
    $stmt->execute([$ticketId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Submit satisfaction rating
 */
function submitSatisfactionRating(PDO $pdo, $ticketId, $rating, $feedback = null)
{
    if ($rating < 1 || $rating > 5) {
        return false;
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO satisfaction_ratings
        (ticket_id, rating, feedback)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            rating = VALUES(rating),
            feedback = VALUES(feedback),
            created_at = NOW()
    ");
    
    return $stmt->execute([$ticketId, $rating, $feedback]);
}

/**
 * Get satisfaction statistics
 */
function getSatisfactionStats(PDO $pdo, $startDate = null, $endDate = null)
{
    $stats = [
        'total_ratings' => 0,
        'average_rating' => 0,
        'by_rating' => [
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0
        ],
        'satisfaction_percentage' => 0, // 4-5 stars
        'dissatisfaction_percentage' => 0 // 1-2 stars
    ];
    
    try {
        $sql = "SELECT rating FROM satisfaction_ratings WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND created_at >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $sql .= " AND created_at <= ?";
            $params[] = $endDate;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($ratings)) {
            return $stats;
        }
        
        $stats['total_ratings'] = count($ratings);
        
        $sum = 0;
        $satisfied = 0;
        $dissatisfied = 0;
        
        foreach ($ratings as $row) {
            $rating = (int) $row['rating'];
            $stats['by_rating'][$rating]++;
            $sum += $rating;
            
            if ($rating >= 4) {
                $satisfied++;
            } elseif ($rating <= 2) {
                $dissatisfied++;
            }
        }
        
        $stats['average_rating'] = round($sum / count($ratings), 2);
        $stats['satisfaction_percentage'] = round(($satisfied / count($ratings)) * 100, 1);
        $stats['dissatisfaction_percentage'] = round(($dissatisfied / count($ratings)) * 100, 1);
        
    } catch (Exception $e) {
        error_log("Satisfaction Stats Error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Display satisfaction rating stars
 */
function displayRatingStars($rating = 0, $interactive = false, $ticketId = 0)
{
    $html = '<div class="rating-stars' . ($interactive ? ' interactive' : '') . '" data-ticket-id="' . $ticketId . '">';
    
    for ($i = 1; $i <= 5; $i++) {
        $filled = $i <= $rating ? 'filled' : '';
        $html .= '<span class="star ' . $filled . '" data-value="' . $i . '">★</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Display satisfaction rating form (for employee)
 */
function displaySatisfactionForm(PDO $pdo, $ticketId, $ticketStatus, $employeeId)
{
    // Only show for resolved/closed tickets
    if (!in_array($ticketStatus, ['resolved', 'closed'], true)) {
        return '';
    }
    
    // Get existing rating if any
    $existingRating = getSatisfactionRating($pdo, $ticketId);
    
    $html = '<div class="card dashboard-card mb-4" style="border-left: 4px solid #ffc107;">';
    $html .= '<div class="card-header bg-light">';
    $html .= '<h5 class="mb-0">😊 Rate Your Experience</h5>';
    $html .= '</div>';
    $html .= '<div class="card-body">';
    
    if ($existingRating) {
        $html .= '<p class="text-muted mb-3">You rated this ticket on ' . 
                 date('M d, Y H:i', strtotime($existingRating['created_at'])) . '</p>';
    }
    
    $html .= '<form id="satisfaction-form" method="POST" action="' . BASE_URL . 'submit_satisfaction.php">';
    $html .= '<input type="hidden" name="ticket_id" value="' . $ticketId . '">';
    
    $html .= '<div class="mb-3">';
    $html .= '<label class="form-label">How satisfied are you with the resolution?</label>';
    $html .= displayRatingStars($existingRating['rating'] ?? 0, true, $ticketId);
    $html .= '<input type="hidden" id="rating-value" name="rating" value="' . ($existingRating['rating'] ?? 0) . '">';
    $html .= '</div>';
    
    $html .= '<div class="mb-3">';
    $html .= '<label class="form-label">Additional Comments (Optional)</label>';
    $html .= '<textarea class="form-control" name="feedback" rows="3" placeholder="Share your feedback...">' . 
             e($existingRating['feedback'] ?? '') . '</textarea>';
    $html .= '</div>';
    
    $html .= '<button type="submit" class="btn btn-primary">Submit Feedback</button>';
    
    if ($existingRating) {
        $html .= ' <small class="text-muted">Update your rating</small>';
    }
    
    $html .= '</form>';
    $html .= '</div>';
    $html .= '</div>';
    
    // Add JavaScript for star rating
    $html .= '<script>
    document.querySelectorAll(".rating-stars.interactive .star").forEach(star => {
        star.addEventListener("click", function() {
            const value = this.dataset.value;
            document.getElementById("rating-value").value = value;
            
            document.querySelectorAll(".rating-stars.interactive .star").forEach(s => {
                s.classList.remove("filled");
                if (s.dataset.value <= value) {
                    s.classList.add("filled");
                }
            });
        });
        
        star.addEventListener("mouseover", function() {
            const value = this.dataset.value;
            document.querySelectorAll(".rating-stars.interactive .star").forEach(s => {
                s.classList.remove("filled");
                if (s.dataset.value <= value) {
                    s.classList.add("filled");
                }
            });
        });
    });
    
    document.querySelector(".rating-stars.interactive").addEventListener("mouseleave", function() {
        const currentValue = document.getElementById("rating-value").value;
        document.querySelectorAll(".rating-stars.interactive .star").forEach(s => {
            s.classList.remove("filled");
            if (s.dataset.value <= currentValue) {
                s.classList.add("filled");
            }
        });
    });
    </script>';
    
    return $html;
}

/**
 * Get satisfaction by technician
 */
function getSatisfactionByTechnician(PDO $pdo, $startDate = null, $endDate = null)
{
    $sql = "
        SELECT 
            u.id,
            u.name,
            COUNT(sr.id) as total_ratings,
            AVG(sr.rating) as average_rating,
            SUM(CASE WHEN sr.rating >= 4 THEN 1 ELSE 0 END) as satisfied_count,
            SUM(CASE WHEN sr.rating <= 2 THEN 1 ELSE 0 END) as dissatisfied_count
        FROM users u
        LEFT JOIN tickets t ON u.id = t.technician_id
        LEFT JOIN satisfaction_ratings sr ON t.id = sr.ticket_id
        WHERE u.role = 'technician' AND u.status = 'active'
    ";
    
    $params = [];
    
    if ($startDate) {
        $sql .= " AND sr.created_at >= ?";
        $params[] = $startDate;
    }
    
    if ($endDate) {
        $sql .= " AND sr.created_at <= ?";
        $params[] = $endDate;
    }
    
    $sql .= " GROUP BY u.id, u.name ORDER BY average_rating DESC, total_ratings DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get satisfaction trend over time
 */
function getSatisfactionTrend(PDO $pdo, $days = 30)
{
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            AVG(rating) as average_rating,
            COUNT(*) as count
        FROM satisfaction_ratings
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    
    $stmt->execute([$days]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

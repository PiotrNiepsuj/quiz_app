<?php
// Author: Paweł Mulak

function getAvgScore($connection, $userId): string
{
    $stmt = $connection->prepare("
        SELECT 
            IFNULL(
                ROUND(
                    SUM(
                        CASE 
                            WHEN users_answers.chosen_answer_number = quizzes_questions.correct_answer_number THEN 1
                            ELSE 0
                        END
                    ) / COUNT(*) * 100
                , 2)
            , 0) AS result
        FROM users_answers
        JOIN quizzes_questions 
            ON users_answers.quiz_id = quizzes_questions.quiz_id 
           AND users_answers.question_number = quizzes_questions.question_number
        WHERE users_answers.user_id = ?
    ");

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if ($row['result'] == 0) {
            return "zrób swój pierwszy quiz";
        }
        return $row['result'] . "%";
    }

    return "zrób swój pierwszy quiz";
}
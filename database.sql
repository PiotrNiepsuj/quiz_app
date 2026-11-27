-- Author: Ignacy Aleksander Setlak

CREATE DATABASE IF NOT EXISTS quiz_db
    CHARACTER SET = utf8mb4
    COLLATE = utf8mb4_general_ci;

USE quiz_db;

CREATE TABLE IF NOT EXISTS roles
(
    role_id   TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    role_name VARCHAR(30)      NOT NULL UNIQUE
);

INSERT INTO roles (role_id, role_name)
VALUES (1, 'free'),
       (2, 'pro'),
       (3, 'admin'),
       (4, 'teacher')
ON DUPLICATE KEY UPDATE role_name = VALUES(role_name);

CREATE TABLE IF NOT EXISTS users
(
    user_id                       INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    username                      VARCHAR(50)                 NOT NULL UNIQUE,
    email                         VARCHAR(100)                NOT NULL UNIQUE,
    password_hash                 VARCHAR(255)                NOT NULL,
    created_at                    DATETIME                             DEFAULT (UTC_TIMESTAMP),
    verification_token_used_at    DATETIME                    NULL     DEFAULT NULL,
    verification_token            VARCHAR(64)                 NOT NULL,
    verification_token_expires_at DATETIME                    NOT NULL,
    user_role_id                  TINYINT UNSIGNED            NOT NULL DEFAULT 1,
    streak                        INT UNSIGNED                         DEFAULT 0,
    last_streak_day               DATETIME                             DEFAULT NULL,
    avatar_path                   VARCHAR(255)                         DEFAULT NULL,
    is_banned                     TINYINT(1)                  NOT NULL DEFAULT 0,
    CONSTRAINT fk_users_role FOREIGN KEY (user_role_id)
        REFERENCES roles (role_id)
);

CREATE TABLE IF NOT EXISTS password_reset
(
    user_id                         INT UNSIGNED NOT NULL PRIMARY KEY,
    password_reset_token            VARCHAR(255) NOT NULL,
    password_reset_token_expires_at DATETIME     NOT NULL,
    CONSTRAINT fk_pw_reset_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS categories
(
    category_id          INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    category_name        VARCHAR(50)                 NOT NULL UNIQUE,
    category_description VARCHAR(100)                NOT NULL,
    image_path           VARCHAR(255) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS quizzes
(
    quiz_id          INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    quiz_name        VARCHAR(100)                NOT NULL,
    quiz_description VARCHAR(255)                         DEFAULT NULL,
    creator_id       INT UNSIGNED,
    category_id      INT UNSIGNED                NOT NULL,
    users_solved     INT UNSIGNED                         DEFAULT 0,
    is_banned        TINYINT(1)                  NOT NULL DEFAULT 0,
    code             INT                         NULL     DEFAULT NULL,
    CONSTRAINT fk_quiz_creator FOREIGN KEY (creator_id)
        REFERENCES users (user_id) ON DELETE SET NULL,
    CONSTRAINT fk_quiz_category FOREIGN KEY (category_id)
        REFERENCES categories (category_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS quizzes_questions
(
    quiz_id               INT UNSIGNED NOT NULL,
    question_number       INT UNSIGNED NOT NULL,
    question_content      VARCHAR(255) NOT NULL,
    correct_answer_number INT UNSIGNED NOT NULL,
    PRIMARY KEY (quiz_id, question_number),
    CONSTRAINT fk_question_quiz FOREIGN KEY (quiz_id)
        REFERENCES quizzes (quiz_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS quizzes_answers
(
    quiz_id         INT UNSIGNED NOT NULL,
    question_number INT UNSIGNED NOT NULL,
    answer_number   INT UNSIGNED NOT NULL,
    answer_content  VARCHAR(255) NOT NULL,
    PRIMARY KEY (quiz_id, question_number, answer_number),
    CONSTRAINT fk_answer_quiz FOREIGN KEY (quiz_id, question_number)
        REFERENCES quizzes_questions (quiz_id, question_number) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS users_answers
(
    user_id              INT UNSIGNED NOT NULL,
    quiz_id              INT UNSIGNED NOT NULL,
    attempt_number       INT UNSIGNED NOT NULL DEFAULT 1,
    question_number      INT UNSIGNED NOT NULL,
    chosen_answer_number INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, attempt_number, quiz_id, question_number),
    CONSTRAINT fk_user_answer FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_user_answer_quiz FOREIGN KEY (quiz_id, question_number)
        REFERENCES quizzes_questions (quiz_id, question_number) ON DELETE CASCADE,
    CONSTRAINT fk_user_answer_choice FOREIGN KEY (quiz_id, question_number, chosen_answer_number)
        REFERENCES quizzes_answers (quiz_id, question_number, answer_number) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS flashcard_decks
(
    flashcard_deck_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    flashcard_name    VARCHAR(100)                NOT NULL,
    creator_id        INT UNSIGNED                NULL     DEFAULT NULL,
    category_id       INT UNSIGNED                NOT NULL,
    users_trained     INT UNSIGNED                         DEFAULT 0,
    users_saved       INT UNSIGNED                         DEFAULT 0,
    is_banned         TINYINT(1)                  NOT NULL DEFAULT 0,
    CONSTRAINT fk_flashcard_deck_creator FOREIGN KEY (creator_id)
        REFERENCES users (user_id) ON DELETE SET NULL,
    CONSTRAINT fk_flashcard_deck_category FOREIGN KEY (category_id)
        REFERENCES categories (category_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS flashcard_decks_saved
(
    flashcard_deck_id INT UNSIGNED NOT NULL,
    user_id           INT UNSIGNED NOT NULL,
    PRIMARY KEY (flashcard_deck_id, user_id),
    CONSTRAINT fk_fds_deck FOREIGN KEY (flashcard_deck_id)
        REFERENCES flashcard_decks (flashcard_deck_id) ON DELETE CASCADE,
    CONSTRAINT fk_fds_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS flashcards
(
    flashcard_deck_id INT UNSIGNED NOT NULL,
    flashcard_number  INT UNSIGNED NOT NULL,
    flashcard_front   VARCHAR(255) NOT NULL,
    flashcard_back    VARCHAR(255) NOT NULL,
    PRIMARY KEY (flashcard_deck_id, flashcard_number),
    CONSTRAINT fk_flashcard_deck FOREIGN KEY (flashcard_deck_id)
        REFERENCES flashcard_decks (flashcard_deck_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS known_flashcards
(
    user_id           INT UNSIGNED NOT NULL,
    flashcard_deck_id INT UNSIGNED NOT NULL,
    score             INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, flashcard_deck_id),
    CONSTRAINT fk_known_flashcard_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_kf_card FOREIGN KEY (flashcard_deck_id)
        REFERENCES flashcards (flashcard_deck_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS badges
(
    badge_id   INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    badge_name VARCHAR(100)                NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS users_badges
(
    user_id       INT UNSIGNED NOT NULL,
    badge_id      INT UNSIGNED NOT NULL,
    received_date DATE         NOT NULL,
    PRIMARY KEY (user_id, badge_id),
    CONSTRAINT fk_user_badge_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_user_badge_badge FOREIGN KEY (badge_id)
        REFERENCES badges (badge_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS students_assigned_to_teachers
(
    student_id                    INT UNSIGNED NOT NULL,
    teacher_id                    INT UNSIGNED NOT NULL,
    is_accepted                   TINYINT(1)   NOT NULL DEFAULT 0,
    verification_token_hash       CHAR(64)     NULL,
    verification_token_expires_at DATETIME     NULL,
    verified_at                   DATETIME     NULL,
    PRIMARY KEY (student_id, teacher_id),
    CONSTRAINT fk_students_assigned_to_teachers_student FOREIGN KEY (student_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_students_assigned_to_teachers_teacher FOREIGN KEY (teacher_id)
        REFERENCES users (user_id) ON DELETE CASCADE
);

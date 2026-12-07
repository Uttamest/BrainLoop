-- BrainLoop local MySQL 8+ installation and sample content.
-- Demo login: demo@brainloop.local / BrainLoop123!
-- Re-importing keeps existing passwords, decks, cards, and review history.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';
CREATE DATABASE IF NOT EXISTS `brainloop` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `brainloop`;

-- users: one row per account (name, unique email, password hash).
-- Decks, card progress, review history and Learn sessions link back to it through user_id.
CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(80) NOT NULL,
 email VARCHAR(254) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- decks: flashcard decks (title, description, subject, color).
-- Each deck belongs to one user (user_id) and is deleted together with that user.
CREATE TABLE IF NOT EXISTS decks (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(120) NOT NULL,
 description TEXT NOT NULL DEFAULT (''),
 subject VARCHAR(80) NOT NULL DEFAULT '',
 color CHAR(7) NOT NULL DEFAULT '#6C5CE7',
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 KEY idx_decks_owner (user_id, updated_at),
 CONSTRAINT fk_decks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- flashcards: the cards (question, answer, optional explanation).
-- Each card belongs to one deck (deck_id) and is deleted together with that deck.
CREATE TABLE IF NOT EXISTS flashcards (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 deck_id BIGINT UNSIGNED NOT NULL,
 question TEXT NOT NULL,
 answer TEXT NOT NULL,
 explanation TEXT NOT NULL DEFAULT (''),
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 KEY idx_cards_deck (deck_id),
 CONSTRAINT fk_cards_deck FOREIGN KEY (deck_id) REFERENCES decks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- card_progress: the spaced-review schedule of a card (state, due date, interval, ease factor, counters).
-- Exactly one row per card (unique flashcard_id), also linked to the owner (user_id).
-- The row is deleted when its card or its user is deleted.
CREATE TABLE IF NOT EXISTS card_progress (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 flashcard_id BIGINT UNSIGNED NOT NULL,
 review_state VARCHAR(16) NOT NULL DEFAULT 'new',
 due_at DATETIME NOT NULL,
 interval_days DOUBLE NOT NULL DEFAULT 0,
 ease_factor DECIMAL(4,2) NOT NULL DEFAULT 2.5,
 repetition_count INT UNSIGNED NOT NULL DEFAULT 0,
 total_reviews BIGINT UNSIGNED NOT NULL DEFAULT 0,
 last_rating VARCHAR(8) DEFAULT NULL,
 last_reviewed_at DATETIME DEFAULT NULL,
 UNIQUE KEY uq_progress_card (flashcard_id),
 KEY idx_progress_due (user_id, due_at),
 CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_progress_card FOREIGN KEY (flashcard_id) REFERENCES flashcards(id) ON DELETE CASCADE,
 CONSTRAINT chk_progress_state CHECK (review_state IN ('new','relearning','review')),
 CONSTRAINT chk_progress_interval CHECK (interval_days >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- review_history: one row for every rating (again, hard, good or easy), linked to the user and the card.
-- is_practice marks practice reviews. submission_key is unique, so a repeated form submission is stored only once.
CREATE TABLE IF NOT EXISTS review_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 flashcard_id BIGINT UNSIGNED NOT NULL,
 rating VARCHAR(8) NOT NULL,
 interval_before DOUBLE NOT NULL,
 interval_after DOUBLE NOT NULL,
 reviewed_at DATETIME NOT NULL,
 is_practice TINYINT UNSIGNED NOT NULL DEFAULT 0,
 submission_key VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 UNIQUE KEY uq_review_submission (submission_key),
 KEY idx_history_owner_date (user_id, reviewed_at),
 KEY idx_history_card (flashcard_id),
 CONSTRAINT fk_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_history_card FOREIGN KEY (flashcard_id) REFERENCES flashcards(id) ON DELETE CASCADE,
 CONSTRAINT chk_history_rating CHECK (rating IN ('again','hard','good','easy')),
 CONSTRAINT chk_history_practice CHECK (is_practice IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- login_attempts: failed sign-in attempts used to slow down password guessing.
-- identifier is a hash (not the email or IP address itself) and attempted_at is the attempt time.
-- This table has no links to other tables.
CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 identifier CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 attempted_at BIGINT UNSIGNED NOT NULL,
 KEY idx_attempt_identifier (identifier, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- learn_sessions: one Learn or quick-review session with its status and totals (attempts, learned, retries).
-- Linked to its user (deleted with the user) and to the chosen deck (deck_id becomes NULL if the deck is deleted).
-- revision is a counter that stops an old copy of the session from overwriting a newer one.
CREATE TABLE IF NOT EXISTS learn_sessions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 deck_id BIGINT UNSIGNED DEFAULT NULL,
 scope VARCHAR(4) NOT NULL DEFAULT 'all',
 mode VARCHAR(8) NOT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'active',
 total_cards INT UNSIGNED NOT NULL,
 learned_count INT UNSIGNED NOT NULL DEFAULT 0,
 reviewed_count INT UNSIGNED NOT NULL DEFAULT 0,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 correct_attempts INT UNSIGNED NOT NULL DEFAULT 0,
 retries INT UNSIGNED NOT NULL DEFAULT 0,
 unavailable_count INT UNSIGNED NOT NULL DEFAULT 0,
 revision INT UNSIGNED NOT NULL DEFAULT 0,
 started_at DATETIME NOT NULL,
 finished_at DATETIME DEFAULT NULL,
 KEY idx_learn_owner_date (user_id, started_at),
 CONSTRAINT fk_learn_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_learn_deck FOREIGN KEY (deck_id) REFERENCES decks(id) ON DELETE SET NULL,
 CONSTRAINT chk_learn_mode CHECK (mode IN ('learn','quick')),
 CONSTRAINT chk_learn_scope CHECK (scope IN ('all','deck')),
 CONSTRAINT chk_learn_status CHECK (status IN ('active','completed','partial')),
 CONSTRAINT chk_learn_counts CHECK (learned_count <= total_cards AND reviewed_count <= total_cards AND unavailable_count <= total_cards AND correct_attempts <= attempts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- learn_session_items: the selected cards of a Learn session in queue order, with per-card counters.
-- Linked to its session (deleted with it) and to the card (flashcard_id becomes NULL if the card is deleted,
-- while original_card_id keeps the selected card number).
CREATE TABLE IF NOT EXISTS learn_session_items (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 session_id BIGINT UNSIGNED NOT NULL,
 original_card_id BIGINT UNSIGNED NOT NULL,
 flashcard_id BIGINT UNSIGNED DEFAULT NULL,
 position INT UNSIGNED NOT NULL,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 correct_count INT UNSIGNED NOT NULL DEFAULT 0,
 written_correct INT UNSIGNED NOT NULL DEFAULT 0,
 retries INT UNSIGNED NOT NULL DEFAULT 0,
 learned TINYINT UNSIGNED NOT NULL DEFAULT 0,
 unavailable TINYINT UNSIGNED NOT NULL DEFAULT 0,
 last_correct TINYINT UNSIGNED DEFAULT NULL,
 UNIQUE KEY uq_learn_item_card (session_id, original_card_id),
 UNIQUE KEY uq_learn_item_position (session_id, position),
 KEY idx_learn_item_card (flashcard_id),
 CONSTRAINT fk_learn_item_session FOREIGN KEY (session_id) REFERENCES learn_sessions(id) ON DELETE CASCADE,
 CONSTRAINT fk_learn_item_card FOREIGN KEY (flashcard_id) REFERENCES flashcards(id) ON DELETE SET NULL,
 CONSTRAINT chk_learn_item_counts CHECK (correct_count <= attempts AND written_correct <= correct_count),
 CONSTRAINT chk_learn_item_flags CHECK (learned IN (0,1) AND unavailable IN (0,1) AND (last_correct IS NULL OR last_correct IN (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
SET @brainloop_now = UTC_TIMESTAMP();
INSERT INTO users(full_name,email,password_hash,created_at,updated_at)
SELECT 'Demo Learner','demo@brainloop.local','$2y$10$7ersgto0masl0iryU1/VeOhoAwNh5IH8NZVsDK2UG.M.3JoFqO.XO',@brainloop_now,@brainloop_now
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email='demo@brainloop.local');
SET @brainloop_demo_user = (SELECT id FROM users WHERE email='demo@brainloop.local' LIMIT 1);

SET @brainloop_new_1 = NOT EXISTS (SELECT 1 FROM decks WHERE user_id=@brainloop_demo_user AND title='Korean Basics');
INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) SELECT @brainloop_demo_user,'Korean Basics','Sample deck: everyday Korean words and polite expressions. Edit or delete these cards whenever you like.','Korean','#6C5CE7',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
SET @brainloop_deck_1 = (SELECT id FROM decks WHERE user_id=@brainloop_demo_user AND title='Korean Basics' ORDER BY id LIMIT 1);
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 안녕하세요 mean?','Hello.','A common polite Korean greeting.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'How do you say “thank you” politely in Korean?','감사합니다.','Use this polite expression to show thanks.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 네 mean?','Yes.','네 is a polite affirmative response.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 아니요 mean?','No.','아니요 is a polite negative response.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 학교 mean?','School.','학교 refers to a school.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 책 mean?','Book.','책 is the Korean word for book.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 물 mean?','Water.','물 is the Korean word for water.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 친구 mean?','Friend.','친구 is the Korean word for friend.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 사과 mean when naming a fruit?','Apple.','Context matters: 사과 can also mean an apology.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_1,'What does 공부하다 mean?','To study.','The dictionary form 공부하다 means to study.',@brainloop_now,@brainloop_now WHERE @brainloop_new_1=1;
INSERT INTO card_progress(user_id,flashcard_id,due_at) SELECT @brainloop_demo_user,f.id,@brainloop_now FROM flashcards f WHERE f.deck_id=@brainloop_deck_1 AND @brainloop_new_1=1 AND NOT EXISTS (SELECT 1 FROM card_progress p WHERE p.flashcard_id=f.id);

SET @brainloop_new_2 = NOT EXISTS (SELECT 1 FROM decks WHERE user_id=@brainloop_demo_user AND title='General Knowledge');
INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) SELECT @brainloop_demo_user,'General Knowledge','Sample deck: clear questions about everyday science, time, and the world around us.','General Knowledge','#24B8A6',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
SET @brainloop_deck_2 = (SELECT id FROM decks WHERE user_id=@brainloop_demo_user AND title='General Knowledge' ORDER BY id LIMIT 1);
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'Which planet is commonly called the Red Planet?','Mars.','Iron-rich dust gives much of its surface a reddish appearance.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'What is the largest ocean on Earth?','The Pacific Ocean.','The Pacific is the largest ocean by surface area.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'In the common seven-continent model, how many continents are there?','Seven.','Different geographic traditions use different continent models.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'What is the chemical formula of water?','H₂O.','A water molecule contains two hydrogen atoms and one oxygen atom.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'What is Earth’s natural satellite called?','The Moon.','The Moon orbits Earth.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'How many minutes are in one hour?','60 minutes.','An hour is divided into sixty minutes.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'Which instrument measures temperature?','A thermometer.','Temperature can be expressed in Celsius, Fahrenheit, or kelvin.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'In which direction does the Sun generally rise?','East.','The exact sunrise point changes with location and season.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'What is the largest living mammal?','The blue whale.','The blue whale is the largest living animal.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_2,'Which gas do plants take in for photosynthesis?','Carbon dioxide (CO₂).','During oxygenic photosynthesis, light energy helps turn carbon dioxide and water into organic compounds.',@brainloop_now,@brainloop_now WHERE @brainloop_new_2=1;
INSERT INTO card_progress(user_id,flashcard_id,due_at) SELECT @brainloop_demo_user,f.id,@brainloop_now FROM flashcards f WHERE f.deck_id=@brainloop_deck_2 AND @brainloop_new_2=1 AND NOT EXISTS (SELECT 1 FROM card_progress p WHERE p.flashcard_id=f.id);

SET @brainloop_new_3 = NOT EXISTS (SELECT 1 FROM decks WHERE user_id=@brainloop_demo_user AND title='Computer Basics');
INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) SELECT @brainloop_demo_user,'Computer Basics','Sample deck: essential computer and web vocabulary, one useful idea at a time.','Computing','#5685CF',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
SET @brainloop_deck_3 = (SELECT id FROM decks WHERE user_id=@brainloop_demo_user AND title='Computer Basics' ORDER BY id LIMIT 1);
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What does CPU stand for?','Central Processing Unit.','The CPU executes program instructions.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What does RAM stand for?','Random Access Memory.','RAM commonly holds data and instructions currently in use.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What is computer hardware?','The physical components of a computer system.','A keyboard, processor, and screen are examples of hardware.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What is computer software?','Programs and instructions that a computer can execute.','Applications and operating systems are examples of software.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'Is a keyboard an input device or an output device?','An input device.','A keyboard sends the user’s input to a computer.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'Is a monitor primarily an input device or an output device?','An output device.','A monitor displays information from a computer.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What does an operating system do?','It manages hardware resources and provides services for applications.','It coordinates tasks such as memory use, files, and processes.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What is a web browser used for?','Accessing and displaying web pages.','A browser interprets web content such as HTML and CSS.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What does HTML stand for?','HyperText Markup Language.','HTML describes the structure and meaning of web content.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT @brainloop_deck_3,'What is the main purpose of CSS?','To control the visual presentation of web content.','CSS describes layout, colors, typography, and responsive styling.',@brainloop_now,@brainloop_now WHERE @brainloop_new_3=1;
INSERT INTO card_progress(user_id,flashcard_id,due_at) SELECT @brainloop_demo_user,f.id,@brainloop_now FROM flashcards f WHERE f.deck_id=@brainloop_deck_3 AND @brainloop_new_3=1 AND NOT EXISTS (SELECT 1 FROM card_progress p WHERE p.flashcard_id=f.id);
COMMIT;
-- Sample cards start new and due immediately. Review history is unchanged.

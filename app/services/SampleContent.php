<?php
declare(strict_types=1);

namespace App\Services;

/** The single source for the optional local demo decks and the phpMyAdmin import. */
final class SampleContent
{
    /** Returns the three sample decks. Each card is [question, answer, explanation]. */
    public static function decks(): array
    {
        // DemoSeeder skips a sample deck when the user already has a deck with the same title.
        return [
            [
                'title' => 'Korean Basics',
                'subject' => 'Korean',
                'color' => '#6C5CE7',
                'description' => 'Sample deck: everyday Korean words and polite expressions. Edit or delete these cards whenever you like.',
                'cards' => [
                    [
                        'What does 안녕하세요 mean?',
                        'Hello.',
                        'A common polite Korean greeting.'
                    ],
                    [
                        'How do you say “thank you” politely in Korean?',
                        '감사합니다.',
                        'Use this polite expression to show thanks.'
                    ],
                    [
                        'What does 네 mean?',
                        'Yes.',
                        '네 is a polite affirmative response.'
                    ],
                    [
                        'What does 아니요 mean?',
                        'No.',
                        '아니요 is a polite negative response.'
                    ],
                    [
                        'What does 학교 mean?',
                        'School.',
                        '학교 refers to a school.'
                    ],
                    [
                        'What does 책 mean?',
                        'Book.',
                        '책 is the Korean word for book.'
                    ],
                    [
                        'What does 물 mean?',
                        'Water.',
                        '물 is the Korean word for water.'
                    ],
                    [
                        'What does 친구 mean?',
                        'Friend.',
                        '친구 is the Korean word for friend.'
                    ],
                    [
                        'What does 사과 mean when naming a fruit?',
                        'Apple.',
                        'Context matters: 사과 can also mean an apology.'
                    ],
                    [
                        'What does 공부하다 mean?',
                        'To study.',
                        'The dictionary form 공부하다 means to study.'
                    ],
                ],
            ],
            [
                'title' => 'General Knowledge',
                'subject' => 'General Knowledge',
                'color' => '#24B8A6',
                'description' => 'Sample deck: clear questions about everyday science, time, and the world around us.',
                'cards' => [
                    [
                        'Which planet is commonly called the Red Planet?',
                        'Mars.',
                        'Iron-rich dust gives much of its surface a reddish appearance.'
                    ],
                    [
                        'What is the largest ocean on Earth?',
                        'The Pacific Ocean.',
                        'The Pacific is the largest ocean by surface area.'
                    ],
                    [
                        'In the common seven-continent model, how many continents are there?',
                        'Seven.',
                        'Different geographic traditions use different continent models.'
                    ],
                    [
                        'What is the chemical formula of water?',
                        'H₂O.',
                        'A water molecule contains two hydrogen atoms and one oxygen atom.'
                    ],
                    [
                        'What is Earth’s natural satellite called?',
                        'The Moon.',
                        'The Moon orbits Earth.'
                    ],
                    [
                        'How many minutes are in one hour?',
                        '60 minutes.',
                        'An hour is divided into sixty minutes.'
                    ],
                    [
                        'Which instrument measures temperature?',
                        'A thermometer.',
                        'Temperature can be expressed in Celsius, Fahrenheit, or kelvin.'
                    ],
                    [
                        'In which direction does the Sun generally rise?',
                        'East.',
                        'The exact sunrise point changes with location and season.'
                    ],
                    [
                        'What is the largest living mammal?',
                        'The blue whale.',
                        'The blue whale is the largest living animal.'
                    ],
                    [
                        'Which gas do plants take in for photosynthesis?',
                        'Carbon dioxide (CO₂).',
                        'During oxygenic photosynthesis, light energy helps turn carbon dioxide and water into organic compounds.'
                    ],
                ],
            ],
            [
                'title' => 'Computer Basics',
                'subject' => 'Computing',
                'color' => '#5685CF',
                'description' => 'Sample deck: essential computer and web vocabulary, one useful idea at a time.',
                'cards' => [
                    [
                        'What does CPU stand for?',
                        'Central Processing Unit.',
                        'The CPU executes program instructions.'
                    ],
                    [
                        'What does RAM stand for?',
                        'Random Access Memory.',
                        'RAM commonly holds data and instructions currently in use.'
                    ],
                    [
                        'What is computer hardware?',
                        'The physical components of a computer system.',
                        'A keyboard, processor, and screen are examples of hardware.'
                    ],
                    [
                        'What is computer software?',
                        'Programs and instructions that a computer can execute.',
                        'Applications and operating systems are examples of software.'
                    ],
                    [
                        'Is a keyboard an input device or an output device?',
                        'An input device.',
                        'A keyboard sends the user’s input to a computer.'
                    ],
                    [
                        'Is a monitor primarily an input device or an output device?',
                        'An output device.',
                        'A monitor displays information from a computer.'
                    ],
                    [
                        'What does an operating system do?',
                        'It manages hardware resources and provides services for applications.',
                        'It coordinates tasks such as memory use, files, and processes.'
                    ],
                    [
                        'What is a web browser used for?',
                        'Accessing and displaying web pages.',
                        'A browser interprets web content such as HTML and CSS.'
                    ],
                    [
                        'What does HTML stand for?',
                        'HyperText Markup Language.',
                        'HTML describes the structure and meaning of web content.'
                    ],
                    [
                        'What is the main purpose of CSS?',
                        'To control the visual presentation of web content.',
                        'CSS describes layout, colors, typography, and responsive styling.'
                    ],
                ],
            ],
        ];
    }
}

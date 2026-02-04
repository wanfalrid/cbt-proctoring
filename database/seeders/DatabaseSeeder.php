<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the database with sample data for testing.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Supervisor (use firstOrCreate to avoid duplicates)
        $supervisor = User::firstOrCreate(
            ['email' => 'supervisor@example.com'],
            [
                'name' => 'Dr. Ahmad Supervisor',
                'password' => Hash::make('password'),
                'role' => 'supervisor',
                'email_verified_at' => now(),
            ]
        );

        // Create Students
        $students = collect([
            ['name' => 'Alice Student', 'email' => 'alice@example.com'],
            ['name' => 'Bob Student', 'email' => 'bob@example.com'],
            ['name' => 'Charlie Student', 'email' => 'charlie@example.com'],
            ['name' => 'Diana Student', 'email' => 'diana@example.com'],
            ['name' => 'Eve Student', 'email' => 'eve@example.com'],
        ])->map(fn($data) => User::firstOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'password' => Hash::make('password'),
                'role' => 'student',
                'email_verified_at' => now(),
            ]
        ));

        // Create Sample Exam: Computer Science Fundamentals
        $exam1 = Exam::firstOrCreate(
            ['title' => 'Computer Science Fundamentals', 'created_by' => $supervisor->id],
            [
                'description' => 'This exam covers basic computer science concepts including algorithms, data structures, and programming fundamentals.',
                'duration_minutes' => 30,
                'passing_score' => 60,
                'is_active' => true,
                'available_from' => now(),
                'available_until' => now()->addMonth(),
            ]
        );

        $csQuestions = [
            [
                'text' => 'Which of the following is NOT a primitive data type in most programming languages?',
                'options' => ['Integer', 'String', 'Array', 'Boolean'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What is the time complexity of binary search algorithm?',
                'options' => ['O(n)', 'O(log n)', 'O(n²)', 'O(1)'],
                'correct_option' => 1,
            ],
            [
                'text' => 'Which data structure uses FIFO (First In First Out) principle?',
                'options' => ['Stack', 'Queue', 'Tree', 'Graph'],
                'correct_option' => 1,
            ],
            [
                'text' => 'What does CPU stand for?',
                'options' => ['Central Processing Unit', 'Computer Personal Unit', 'Central Peripheral Unit', 'Computer Processing Unit'],
                'correct_option' => 0,
            ],
            [
                'text' => 'Which sorting algorithm has the best average-case time complexity?',
                'options' => ['Bubble Sort', 'Selection Sort', 'Quick Sort', 'Insertion Sort'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What is the purpose of a compiler?',
                'options' => ['Execute programs directly', 'Convert source code to machine code', 'Debug programs', 'Manage memory'],
                'correct_option' => 1,
            ],
            [
                'text' => 'Which of the following is an example of a high-level programming language?',
                'options' => ['Assembly', 'Machine Code', 'Python', 'Binary'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What is recursion in programming?',
                'options' => ['A loop that never ends', 'A function calling itself', 'A type of variable', 'A sorting method'],
                'correct_option' => 1,
            ],
            [
                'text' => 'Which protocol is used to transfer web pages over the internet?',
                'options' => ['FTP', 'SMTP', 'HTTP', 'TCP'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What is the decimal equivalent of the binary number 1010?',
                'options' => ['8', '10', '12', '14'],
                'correct_option' => 1,
            ],
        ];

        foreach ($csQuestions as $index => $q) {
            Question::firstOrCreate(
                ['exam_id' => $exam1->id, 'order' => $index + 1],
                [
                    'question_text' => $q['text'],
                    'options' => $q['options'],
                    'correct_option' => $q['correct_option'],
                    'points' => 10,
                ]
            );
        }

        // Create Sample Exam: Database Management Systems
        $exam2 = Exam::firstOrCreate(
            ['title' => 'Database Management Systems', 'created_by' => $supervisor->id],
            [
                'description' => 'Test your knowledge on DBMS concepts including SQL, normalization, and database design.',
                'duration_minutes' => 25,
                'passing_score' => 70,
                'is_active' => true,
                'available_from' => now(),
                'available_until' => now()->addMonth(),
            ]
        );

        $dbQuestions = [
            [
                'text' => 'Which SQL command is used to retrieve data from a database?',
                'options' => ['UPDATE', 'INSERT', 'SELECT', 'DELETE'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What does ACID stand for in database transactions?',
                'options' => [
                    'Atomicity, Consistency, Isolation, Durability',
                    'Addition, Consistency, Integrity, Durability',
                    'Atomicity, Completeness, Isolation, Data',
                    'Automation, Consistency, Isolation, Durability'
                ],
                'correct_option' => 0,
            ],
            [
                'text' => 'Which normal form eliminates transitive dependency?',
                'options' => ['1NF', '2NF', '3NF', 'BCNF'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What type of relationship is represented when one record in table A can be associated with many records in table B?',
                'options' => ['One-to-One', 'One-to-Many', 'Many-to-Many', 'Self-referencing'],
                'correct_option' => 1,
            ],
            [
                'text' => 'Which keyword is used to join tables in SQL?',
                'options' => ['MERGE', 'COMBINE', 'JOIN', 'LINK'],
                'correct_option' => 2,
            ],
            [
                'text' => 'What is a primary key?',
                'options' => [
                    'A key used for encryption',
                    'A unique identifier for each record',
                    'The first column in a table',
                    'A foreign reference to another table'
                ],
                'correct_option' => 1,
            ],
            [
                'text' => 'Which SQL clause is used to filter groups?',
                'options' => ['WHERE', 'HAVING', 'ORDER BY', 'GROUP BY'],
                'correct_option' => 1,
            ],
            [
                'text' => 'What is the purpose of an index in a database?',
                'options' => [
                    'To store backup data',
                    'To speed up data retrieval',
                    'To compress the database',
                    'To encrypt sensitive data'
                ],
                'correct_option' => 1,
            ],
        ];

        foreach ($dbQuestions as $index => $q) {
            Question::firstOrCreate(
                ['exam_id' => $exam2->id, 'order' => $index + 1],
                [
                    'question_text' => $q['text'],
                    'options' => $q['options'],
                    'correct_option' => $q['correct_option'],
                    'points' => 12.5,
                ]
            );
        }

        // Create an inactive exam (draft)
        $exam3 = Exam::firstOrCreate(
            ['title' => 'Network Security (Draft)', 'created_by' => $supervisor->id],
            [
                'description' => 'Upcoming exam on network security principles and practices.',
                'duration_minutes' => 45,
                'passing_score' => 65,
                'is_active' => false,
                'available_from' => now()->addWeek(),
                'available_until' => now()->addWeeks(2),
            ]
        );

        $this->command->info('Database seeded successfully!');
        $this->command->info('');
        $this->command->info('=== Login Credentials ===');
        $this->command->info('');
        $this->command->info('Supervisor:');
        $this->command->info('  Email: supervisor@example.com');
        $this->command->info('  Password: password');
        $this->command->info('');
        $this->command->info('Students:');
        $this->command->info('  Email: alice@example.com (or bob, charlie, diana, eve)');
        $this->command->info('  Password: password');
        $this->command->info('');
        $this->command->info('=== Sample Exams Created ===');
        $this->command->info("1. {$exam1->title} ({$exam1->questions()->count()} questions, {$exam1->duration_minutes} mins)");
        $this->command->info("2. {$exam2->title} ({$exam2->questions()->count()} questions, {$exam2->duration_minutes} mins)");
        $this->command->info("3. {$exam3->title} (Draft - inactive)");
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BookCategory;
use App\Models\LibrarySubject;
use App\Models\Book;
use App\Models\LibraryMember;
use App\Models\BookIssue;
use Carbon\Carbon;

class LibrarySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Book Categories (Matches Screen 4)
        $categoriesData = [
            ['name' => 'Health', 'description' => 'Health, fitness, and medical books'],
            ['name' => 'Social Science', 'description' => 'History, geography, and social studies'],
            ['name' => 'Science', 'description' => 'Physics, chemistry, biology, and scientific literature'],
            ['name' => 'Literature', 'description' => 'Fiction, poetry, and classical literature'],
            ['name' => 'Technology', 'description' => 'Computer science and modern technology'],
        ];

        $categoryMap = [];
        foreach ($categoriesData as $cat) {
            $record = BookCategory::firstOrCreate(['name' => $cat['name']], $cat);
            $categoryMap[$cat['name']] = $record->id;
        }

        // 2. Library Subjects (Matches Screen 1)
        $subjectsData = [
            ['name' => 'Physics', 'category_id' => $categoryMap['Science'] ?? null, 'subject_code' => '3273246'],
            ['name' => 'Chemistry', 'category_id' => $categoryMap['Science'] ?? null, 'subject_code' => '3273247'],
            ['name' => 'Social Science', 'category_id' => $categoryMap['Social Science'] ?? null, 'subject_code' => '3273248'],
            ['name' => 'Human Anatomy', 'category_id' => $categoryMap['Health'] ?? null, 'subject_code' => '3273249'],
            ['name' => 'English Literature', 'category_id' => $categoryMap['Literature'] ?? null, 'subject_code' => '3273250'],
        ];

        $subjectMap = [];
        foreach ($subjectsData as $sub) {
            $record = LibrarySubject::firstOrCreate(['name' => $sub['name']], $sub);
            $subjectMap[$sub['name']] = $record->id;
        }

        // 3. Books (Matches Screens 6 & 7)
        $booksData = [
            [
                'title'              => 'Ikigai: The Japanese Secret to a Long and Happy Life',
                'category_id'        => $categoryMap['Health'] ?? null,
                'subject_id'         => $subjectMap['Social Science'] ?? null,
                'book_no'            => '3232323',
                'isbn_no'            => '2232',
                'publisher_name'     => 'Penguin Books',
                'author_name'        => 'Hector Garcia and Francesc Miralles',
                'rack_number'        => '32',
                'quantity'           => 5,
                'available_quantity' => 4,
                'book_price'         => 300.00,
                'description'        => 'The Japanese secret to finding purpose, joy, and long life.',
                'cover_photo'        => null,
            ],
            [
                'title'              => 'Concepts of Physics (Vol 1)',
                'category_id'        => $categoryMap['Science'] ?? null,
                'subject_id'         => $subjectMap['Physics'] ?? null,
                'book_no'            => '3232324',
                'isbn_no'            => '2233',
                'publisher_name'     => 'Bharati Bhawan',
                'author_name'        => 'H.C. Verma',
                'rack_number'        => '12',
                'quantity'           => 10,
                'available_quantity' => 9,
                'book_price'         => 450.00,
                'description'        => 'Comprehensive fundamental physics textbook for higher secondary students.',
                'cover_photo'        => null,
            ],
            [
                'title'              => 'A Brief History of Time',
                'category_id'        => $categoryMap['Science'] ?? null,
                'subject_id'         => $subjectMap['Physics'] ?? null,
                'book_no'            => '3232325',
                'isbn_no'            => '2234',
                'publisher_name'     => 'Bantam Books',
                'author_name'        => 'Stephen Hawking',
                'rack_number'        => '14',
                'quantity'           => 6,
                'available_quantity' => 6,
                'book_price'         => 500.00,
                'description'        => 'Landmark volume in science writing about cosmology and space-time.',
                'cover_photo'        => null,
            ],
        ];

        $bookMap = [];
        foreach ($booksData as $book) {
            $record = Book::firstOrCreate(['book_no' => $book['book_no']], $book);
            $bookMap[$book['title']] = $record;
        }

        // 4. Library Members (Matches Screens 3 & 5)
        $membersData = [
            [
                'member_type' => 'Admin',
                'member_id'   => '3243432',
                'name'        => 'Jhon Martin',
                'email'       => 'jhon@gmail.com',
                'phone'       => '87878383838',
                'status'      => true,
            ],
            [
                'member_type' => 'Teacher',
                'member_id'   => '232323',
                'name'        => 'Sarah Connor',
                'email'       => 'sarah@school.com',
                'phone'       => '9876543210',
                'status'      => true,
            ],
            [
                'member_type' => 'Student',
                'member_id'   => 'STU101',
                'name'        => 'John Smith',
                'email'       => 'student1@school.com',
                'phone'       => '9123456789',
                'status'      => true,
            ],
            [
                'member_type' => 'Student',
                'member_id'   => 'STU102',
                'name'        => 'Emma Watson',
                'email'       => 'emma@school.com',
                'phone'       => '9123456790',
                'status'      => true,
            ],
        ];

        $memberMap = [];
        foreach ($membersData as $member) {
            $record = LibraryMember::firstOrCreate(['member_id' => $member['member_id']], $member);
            $memberMap[$member['name']] = $record;
        }

        // 5. Book Issues (Matches Screen 2: All Issued Book)
        $ikigaiBook = $bookMap['Ikigai: The Japanese Secret to a Long and Happy Life'] ?? Book::first();
        $jhonMember = $memberMap['Jhon Martin'] ?? LibraryMember::first();

        if ($ikigaiBook && $jhonMember) {
            BookIssue::firstOrCreate(
                [
                    'library_member_id' => $jhonMember->id,
                    'book_id'           => $ikigaiBook->id,
                ],
                [
                    'issue_date'  => Carbon::parse('2025-11-03')->toDateString(),
                    'due_date'    => Carbon::parse('2025-11-15')->toDateString(),
                    'status'      => 'issued',
                    'note'        => 'Reading assignment',
                ]
            );
        }
    }
}
